<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Journal;
use App\Models\OpeningBalanceItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseReturn;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\OpeningBalanceService;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SalesService;
use App\Support\Accounts;
use Database\Seeders\FullYear2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProcurementAndOpeningBalanceTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function bal(string $code): float
    {
        return Account::where('code', $code)->firstOrFail()->balance();
    }

    public function test_convert_on_receive_unified_batches_default_purchase_uom_and_po_pricing_autofill(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);
        $u = Unit::pluck('id', 'code');

        $product = app(ProductService::class)->create([
            'sku' => 'LMP-2TIER-01',
            'name' => 'Lampu LED 2-Tier Test',
            'base_unit_id' => $u['PCS'],
            'min_stock' => 12,
            'base_selling_price' => 20000,
            'units' => [[
                'unit_id' => $u['DUS'],
                'conversion_factor' => 24,
                'selling_price' => 450000,
                'is_default_purchase' => true,
            ]],
        ]);

        $dus = $product->units()->where('unit_id', $u['DUS'])->firstOrFail();
        $pcs = $product->units()->where('unit_id', $u['PCS'])->firstOrFail();
        $this->assertTrue($dus->is_default_purchase);
        $this->assertFalse($pcs->is_default_purchase);
        $this->assertEquals($dus->id, $product->defaultPurchaseUnit()->id);

        $purchases = app(PurchaseService::class);
        $po = $purchases->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => '2026-10-05',
            'items' => [[
                'product_unit_id' => $dus->id,
                'qty_ordered' => 2,
                'unit_price' => 288000, // Rp 12.000 / Pcs
            ]],
        ]);
        $poItem = $po->items()->firstOrFail();
        $this->assertEqualsWithDelta(24, (float) $poItem->conversion_factor, 0.0001);

        // Convert-on-Receive: 2 Dus datang, 0 ditolak -> 1 batch non-kabel 48 Pcs @ Rp 12.000
        $gr = $purchases->receive($po, '2026-10-06', [
            $poItem->id => ['qty_received' => 2, 'qty_rejected' => 0],
        ]);

        $batch = ProductBatch::where('product_id', $product->id)->first();
        $this->assertNotNull($batch);
        $this->assertEquals('goods_receipt', $batch->source_type);
        $this->assertEquals($gr->id, $batch->goods_receipt_id);
        $this->assertEquals(48, $batch->initial_qty);
        $this->assertEquals(48, $batch->remaining_qty);
        $this->assertEquals(0, $batch->quarantined_qty);
        $this->assertEquals(48, $batch->available_qty);
        $this->assertEqualsWithDelta(12000, (float) $batch->unit_cost, 0.0001);

        $product->refresh();
        $this->assertEqualsWithDelta(48, (float) $product->current_stock, 0.0001);
        $this->assertEqualsWithDelta(12000, (float) $product->current_hpp, 0.0001);
        $this->assertEqualsWithDelta(576000, $this->bal(Accounts::PERSEDIAAN), 0.01);

        // Endpoint JSON PO pricing auto-fill: Dus = 288.000, Pcs proporsional = 12.000, last_hpp = 12.000
        $res = $this->getJson(route('purchase-orders.product-pricing', $product))->assertOk();
        $res->assertJsonPath('default_purchase_unit_id', $dus->id);
        $this->assertEqualsWithDelta(12000, (float) $res->json('last_hpp'), 0.01);
        $this->assertEqualsWithDelta(12000, (float) $res->json('average_hpp'), 0.01);

        $unitsPayload = collect($res->json('units'))->keyBy('id');
        $this->assertEqualsWithDelta(288000, (float) $unitsPayload[$dus->id]['last_purchase_price'], 0.01);
        $this->assertEqualsWithDelta(12000, (float) $unitsPayload[$pcs->id]['last_purchase_price'], 0.01);
    }

    public function test_purchase_return_three_methods_quarantine_confirmation_and_financial_conversion(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);
        $u = Unit::pluck('id', 'code');
        $bank = Account::where('code', Accounts::BANK)->firstOrFail();

        $product = app(ProductService::class)->create([
            'sku' => 'SKL-RET3-01',
            'name' => 'Saklar Uji 3 Metode Retur',
            'base_unit_id' => $u['PCS'],
            'base_selling_price' => 20000,
            'units' => [[
                'unit_id' => $u['BOX'],
                'conversion_factor' => 10,
                'selling_price' => 185000,
                'is_default_purchase' => true,
            ]],
        ]);
        $box = $product->units()->where('unit_id', $u['BOX'])->firstOrFail();
        $pcs = $product->units()->where('unit_id', $u['PCS'])->firstOrFail();

        $purchases = app(PurchaseService::class);
        $po = $purchases->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => '2026-10-10',
            'items' => [[
                'product_unit_id' => $box->id,
                'qty_ordered' => 5,
                'unit_price' => 100000, // Rp 10.000 / Pcs -> total 500.000
            ]],
        ]);
        $poItem = $po->items()->firstOrFail();
        $gr = $purchases->receive($po, '2026-10-11', [
            $poItem->id => ['qty_received' => 5, 'qty_rejected' => 0],
        ]);
        $batch = ProductBatch::where('product_id', $product->id)->firstOrFail();

        // 1. debt_cut: retur 5 Pcs (Rp 50.000) -> utang PO 500.000 -> 450.000, stok 50 -> 45
        $retDebt = $purchases->returnGoods(
            $po, '2026-10-12', [$poItem->id => 5], 'Cacat, potong utang', [], 'debt_cut', null, $gr->id, [$poItem->id => $pcs->id]
        );
        $this->assertEquals('debt_cut', $retDebt->settlement_type);
        $this->assertEquals('completed', $retDebt->status);
        $this->assertEquals(45, $batch->fresh()->remaining_qty);
        $this->assertEqualsWithDelta(450000, $po->fresh()->load(\App\Models\PurchaseOrder::SUMMARY_RELATIONS)->outstandingAmount(), 0.01);
        $this->assertEqualsWithDelta(450000, $this->bal(Accounts::UTANG_USAHA), 0.01);
        $this->assertEqualsWithDelta(450000, $this->bal(Accounts::PERSEDIAAN), 0.01);

        // 2. refund: retur 1 Box = 10 Pcs (Rp 100.000) ke Bank -> Bank +100.000, Persediaan 350.000, utang PO tetap 450.000!
        $retRefund = $purchases->returnGoods(
            $po, '2026-10-13', [$poItem->id => 1], 'Refund ke bank', [], 'refund', $bank->id, $gr->id, [$poItem->id => $box->id]
        );
        $this->assertEquals('refund', $retRefund->settlement_type);
        $this->assertEquals('completed', $retRefund->status);
        $this->assertEquals($bank->id, $retRefund->refund_account_id);
        $this->assertEquals(35, $batch->fresh()->remaining_qty);
        $this->assertEqualsWithDelta(100000, $this->bal(Accounts::BANK), 0.01);
        $this->assertEqualsWithDelta(350000, $this->bal(Accounts::PERSEDIAAN), 0.01);
        $this->assertEqualsWithDelta(450000, $po->fresh()->load(\App\Models\PurchaseOrder::SUMMARY_RELATIONS)->outstandingAmount(), 0.01);

        // 3. replacement (Tukar Barang 1:1): retur 6 Pcs -> 0 jurnal baru, remaining tetap 35, quarantined = 6, available = 29
        $journalCountBefore = Journal::count();
        $retRep1 = $purchases->returnGoods(
            $po, '2026-10-14', [$poItem->id => 6], 'Tukar 1:1', [], 'replacement', null, $gr->id, [$poItem->id => $pcs->id]
        );
        $this->assertEquals('replacement', $retRep1->settlement_type);
        $this->assertEquals('pending_replacement', $retRep1->status);
        $this->assertEquals($journalCountBefore, Journal::count(), 'Retur replacement tidak boleh membuat jurnal');
        $batch->refresh();
        $this->assertEquals(35, $batch->remaining_qty);
        $this->assertEquals(6, $batch->quarantined_qty);
        $this->assertEquals(29, $batch->available_qty);

        // 3a. Konfirmasi Pengganti Diterima -> quarantined turun ke 0, status completed, tetap 0 jurnal baru
        $purchases->confirmReplacement($retRep1, '2026-10-16');
        $this->assertEquals('completed', $retRep1->fresh()->status);
        $this->assertNotNull($retRep1->fresh()->resolved_at);
        $this->assertEquals($journalCountBefore, Journal::count());
        $batch->refresh();
        $this->assertEquals(35, $batch->remaining_qty);
        $this->assertEquals(0, $batch->quarantined_qty);
        $this->assertEquals(35, $batch->available_qty);

        // 3b. Retur replacement kedua (5 Pcs) lalu konversi ke debt_cut (Rp 50.000)
        $retRep2 = $purchases->returnGoods(
            $po, '2026-10-17', [$poItem->id => 5], 'Tukar 1:1 batal, potong utang', [], 'replacement', null, $gr->id, [$poItem->id => $pcs->id]
        );
        $this->assertEquals(5, $batch->fresh()->quarantined_qty);

        $purchases->convertReplacementToFinancial($retRep2, 'debt_cut', null, '2026-10-18');
        $retRep2->refresh();
        $this->assertEquals('debt_cut', $retRep2->settlement_type);
        $this->assertEquals('completed', $retRep2->status);
        $batch->refresh();
        $this->assertEquals(0, $batch->quarantined_qty);
        $this->assertEquals(30, $batch->remaining_qty);
        $this->assertEqualsWithDelta(400000, $this->bal(Accounts::UTANG_USAHA), 0.01);
        $this->assertEqualsWithDelta(300000, $this->bal(Accounts::PERSEDIAAN), 0.01);

        // 3c. Retur replacement ketiga (4 Pcs) lalu konversi ke refund Bank (Rp 40.000)
        $retRep3 = $purchases->returnGoods(
            $po, '2026-10-19', [$poItem->id => 4], 'Tukar 1:1 batal, refund', [], 'replacement', null, $gr->id, [$poItem->id => $pcs->id]
        );
        $purchases->convertReplacementToFinancial($retRep3, 'refund', $bank->id, '2026-10-20');
        $this->assertEquals('refund', $retRep3->fresh()->settlement_type);
        $this->assertEquals(26, $batch->fresh()->remaining_qty);
        $this->assertEquals(0, $batch->fresh()->quarantined_qty);
        $this->assertEqualsWithDelta(140000, $this->bal(Accounts::BANK), 0.01);
        $this->assertEqualsWithDelta(260000, $this->bal(Accounts::PERSEDIAAN), 0.01);
        $this->assertTrue(app(ReportService::class)->balanceSheet('2026-10-31', 'monthly')['balanced']);
    }

    public function test_non_cable_auto_fifo_write_off_and_quarantine_protection_in_pos_and_write_off(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);
        $u = Unit::pluck('id', 'code');

        $product = app(ProductService::class)->create([
            'sku' => 'MCB-FIFO-WO',
            'name' => 'MCB Uji Auto-FIFO Write-off',
            'base_unit_id' => $u['PCS'],
            'base_selling_price' => 60000,
        ]);
        $pcs = $product->units()->firstOrFail();
        $purchases = app(PurchaseService::class);

        // Batch 1 (lebih tua): 10 Pcs @ Rp 30.000 (2026-10-01)
        $po1 = $purchases->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => '2026-10-01',
            'items' => [['product_unit_id' => $pcs->id, 'qty_ordered' => 10, 'unit_price' => 30000]],
        ]);
        $gr1 = $purchases->receive($po1, '2026-10-01', [$po1->items()->first()->id => ['qty_received' => 10, 'qty_rejected' => 0]]);

        // Batch 2 (lebih baru): 10 Pcs @ Rp 40.000 (2026-10-10)
        $po2 = $purchases->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => '2026-10-10',
            'items' => [['product_unit_id' => $pcs->id, 'qty_ordered' => 10, 'unit_price' => 40000]],
        ]);
        $purchases->receive($po2, '2026-10-10', [$po2->items()->first()->id => ['qty_received' => 10, 'qty_rejected' => 0]]);

        [$b1, $b2] = ProductBatch::where('product_id', $product->id)->orderBy('received_date')->orderBy('id')->get();

        // Karantina 4 Pcs dari Batch 1 lewat retur replacement -> b1 available = 6, b2 available = 10, total available = 16
        $purchases->returnGoods($po1, '2026-10-11', [$po1->items()->first()->id => 4], 'Karantina tukar', [], 'replacement', null, $gr1->id);
        $this->assertEquals(6, $b1->fresh()->available_qty);
        $this->assertEquals(16, $product->fresh()->availableStock());

        // Proteksi POS: mencoba jual 17 Pcs (> 16 available, walau current_stock = 20) HARUS DITOLAK
        try {
            app(SalesService::class)->checkout([['product_unit_id' => $pcs->id, 'qty' => 17]], 'cash', 2000000);
            $this->fail('POS tidak boleh menjual stok yang sedang dikarantina.');
        } catch (ValidationException) {
        }

        // Proteksi Write-Off: mencoba write-off 17 Pcs HARUS DITOLAK
        try {
            app(ProductService::class)->writeOffProductFifo($product, 17, 'Melebihi available', '2026-10-12');
            $this->fail('Write-off tidak boleh melebihi total available_qty.');
        } catch (ValidationException) {
        }

        // Write-Off 9 Pcs: fisik memotong 6 Pcs dari Batch 1 (melewati 4 karantina!) + 3 Pcs dari Batch 2
        // Biaya Moving Average: ((10 * 30.000) + (10 * 40.000)) / 20 = 35.000 -> Beban Write-Off = 9 * 35.000 = 315.000
        $movements = app(ProductService::class)->writeOffProductFifo($product, 9, 'Rusak terkena banjir gudang', '2026-10-12');
        $this->assertCount(2, $movements);

        $b1->refresh();
        $b2->refresh();
        $this->assertEquals(4, $b1->remaining_qty, 'Sisa 4 karantina di Batch 1 tidak boleh terpotong');
        $this->assertEquals(4, $b1->quarantined_qty);
        $this->assertEquals('active', $b1->status);
        $this->assertEquals(7, $b2->remaining_qty);
        $this->assertEquals(7, $b2->available_qty);

        $this->assertEqualsWithDelta(315000, $this->bal(Accounts::BEBAN_WRITEOFF), 0.01);
        $this->assertEqualsWithDelta(385000, $this->bal(Accounts::PERSEDIAAN), 0.01); // 11 * 35.000 = 385.000
        $this->assertEqualsWithDelta(35000, (float) $product->fresh()->current_hpp, 0.0001);
        $this->assertEqualsWithDelta(385000, $product->fresh()->stockValue(), 0.01);
        $this->assertEquals('Rusak terkena banjir gudang', $movements->first()->notes);
        $woJournal = Journal::where('source_type', Product::class)->where('source_id', $product->id)->latest('id')->firstOrFail();
        $this->assertStringStartsWith('Write-off stok ', $woJournal->description);
        $this->assertStringNotContainsString('Write-off FIFO', $woJournal->description);
    }

    public function test_non_cable_pos_auto_fifo_crossing_batches_and_exact_batch_void_restoration(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);
        $u = Unit::pluck('id', 'code');

        $product = app(ProductService::class)->create([
            'sku' => 'LMP-FIFO-POS',
            'name' => 'Lampu Auto-FIFO POS',
            'base_unit_id' => $u['PCS'],
            'base_selling_price' => 50000,
        ]);
        $pcs = $product->units()->firstOrFail();
        $purchases = app(PurchaseService::class);

        $po1 = $purchases->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => '2026-10-01',
            'items' => [['product_unit_id' => $pcs->id, 'qty_ordered' => 5, 'unit_price' => 20000]],
        ]);
        $purchases->receive($po1, '2026-10-01', [$po1->items()->first()->id => ['qty_received' => 5, 'qty_rejected' => 0]]);

        $po2 = $purchases->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => '2026-10-05',
            'items' => [['product_unit_id' => $pcs->id, 'qty_ordered' => 5, 'unit_price' => 30000]],
        ]);
        $purchases->receive($po2, '2026-10-05', [$po2->items()->first()->id => ['qty_received' => 5, 'qty_rejected' => 0]]);

        [$b1, $b2] = ProductBatch::where('product_id', $product->id)->orderBy('received_date')->orderBy('id')->get();

        // Jual 8 Pcs -> Fisik Auto-FIFO: 5 Pcs dari b1 + 3 Pcs dari b2; Biaya Moving Average: ((5*20.000)+(5*30.000))/10 = 25.000 -> HPP = 8 * 25.000 = 200.000
        $sale = app(SalesService::class)->checkout([['product_unit_id' => $pcs->id, 'qty' => 8]], 'cash', 500000);
        $saleItem = $sale->items()->firstOrFail();
        $this->assertNull($saleItem->product_batch_id, 'Penjualan lintas beberapa batch menyimpan product_batch_id = null');
        $this->assertEqualsWithDelta(25000, (float) $saleItem->hpp_at_sale, 0.001);
        $this->assertEqualsWithDelta(200000, $this->bal(Accounts::HPP), 0.01);
        $this->assertEqualsWithDelta(50000, $this->bal(Accounts::PERSEDIAAN), 0.01);
        $this->assertEqualsWithDelta(50000, $product->fresh()->stockValue(), 0.01);
        $this->assertEquals(0, $b1->fresh()->remaining_qty);
        $this->assertEquals('exhausted', $b1->fresh()->status);
        $this->assertEquals(2, $b2->fresh()->remaining_qty);

        $saleMovements = StockMovement::where('source_type', $sale->getMorphClass())
            ->where('source_id', $sale->id)
            ->where('type', 'sale')
            ->get();
        $this->assertCount(2, $saleMovements);
        foreach ($saleMovements as $sm) {
            $this->assertEqualsWithDelta(25000, (float) $sm->unit_cost, 0.001);
        }

        // Void penjualan -> harus memulihkan 5 ke b1 (status kembali active!) dan 3 ke b2, serta memulihkan HPP & Persediaan
        app(SalesService::class)->void($sale, 'Batal tes lintas batch');
        $this->assertEquals(5, $b1->fresh()->remaining_qty);
        $this->assertEquals('active', $b1->fresh()->status);
        $this->assertEquals(5, $b2->fresh()->remaining_qty);
        $this->assertEqualsWithDelta(0, $this->bal(Accounts::HPP), 0.01);
        $this->assertEqualsWithDelta(25000, (float) $product->fresh()->current_hpp, 0.001);
        $this->assertEqualsWithDelta(250000, $this->bal(Accounts::PERSEDIAAN), 0.01);
        $this->assertEqualsWithDelta(250000, $product->fresh()->stockValue(), 0.01);
    }

    public function test_opening_balance_draft_lock_immutability_and_settlement_workflow(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);

        $u = Unit::pluck('id', 'code');
        $kas = Account::where('code', Accounts::KAS)->firstOrFail();
        $bank = Account::where('code', Accounts::BANK)->firstOrFail();
        $supplier = Supplier::firstOrFail();

        $product = app(ProductService::class)->create([
            'sku' => 'OB-PROD-01',
            'name' => 'Produk Saldo Awal',
            'base_unit_id' => $u['PCS'],
            'base_selling_price' => 30000,
        ]);

        $obService = app(OpeningBalanceService::class);
        $this->assertFalse($obService->isLocked());

        $payload = [
            'assets' => [
                ['account_id' => $kas->id, 'amount' => 10_000_000],
                ['account_id' => $bank->id, 'amount' => 20_000_000],
            ],
            'inventories' => [
                ['product_id' => $product->id, 'qty' => 20, 'unit_cost' => 15000], // 300.000
            ],
            'payables' => [
                ['supplier_id' => $supplier->id, 'reference_number' => 'AP-OLD-01', 'due_date' => '2026-10-15', 'amount' => 4_000_000],
            ],
            'receivables' => [
                ['counterparty_name' => 'Toko Rekanan', 'reference_number' => 'AR-OLD-01', 'due_date' => '2026-10-20', 'amount' => 2_500_000],
            ],
        ];

        // 1. Simpan Draft -> 0 batch, 0 jurnal, status = draft
        $obService->saveDraft('2026-09-30', $payload);
        $this->assertEquals(5, OpeningBalanceItem::where('status', 'draft')->count());
        $this->assertEquals(0, ProductBatch::count());
        $this->assertEquals(0, Journal::count());
        $this->assertFalse($obService->isLocked());

        // 2. Finalisasi & Kunci -> 1 jurnal OB, 1 batch opening_balance, Modal = (30M + 300k + 2.5M) - 4M = 28.8M
        $journal = $obService->lockOpeningBalance('2026-09-30');
        $this->assertTrue(str_starts_with($journal->journal_number, 'OB-202609-'));
        $this->assertTrue($obService->isLocked());
        $this->assertEquals(0, OpeningBalanceItem::where('status', 'draft')->count());
        $this->assertEquals(5, OpeningBalanceItem::where('status', 'locked')->count());

        $batch = ProductBatch::where('product_id', $product->id)->firstOrFail();
        $this->assertEquals('opening_balance', $batch->source_type);
        $this->assertEquals(20, $batch->remaining_qty);

        $this->assertEqualsWithDelta(10_000_000, $this->bal(Accounts::KAS), 0.01);
        $this->assertEqualsWithDelta(20_000_000, $this->bal(Accounts::BANK), 0.01);
        $this->assertEqualsWithDelta(300_000, $this->bal(Accounts::PERSEDIAAN), 0.01);
        $this->assertEqualsWithDelta(2_500_000, $this->bal(Accounts::PIUTANG_USAHA), 0.01);
        $this->assertEqualsWithDelta(4_000_000, $this->bal(Accounts::UTANG_USAHA), 0.01);
        $this->assertEqualsWithDelta(28_800_000, $this->bal(Accounts::MODAL), 0.01);

        // 3. Pasca-lock tidak boleh simpan draft atau lock ulang
        try {
            $obService->saveDraft('2026-09-30', $payload);
            $this->fail('Draft tidak boleh disimpan setelah saldo awal dikunci.');
        } catch (ValidationException) {
        }

        // 4. Pelunasan Utang Awal (cicil 1.5M) & Penerimaan Piutang Awal (lunas 2.5M)
        $payableItem = OpeningBalanceItem::where('item_type', 'payable')->firstOrFail();
        $receivableItem = OpeningBalanceItem::where('item_type', 'receivable')->firstOrFail();

        $obService->settleItem($payableItem, '2026-10-05', $bank->id, 1_500_000, 'Cicilan utang awal');
        $this->assertEqualsWithDelta(2_500_000, $payableItem->fresh()->remainingAmount(), 0.01);
        $this->assertEqualsWithDelta(2_500_000, $this->bal(Accounts::UTANG_USAHA), 0.01);
        $this->assertEqualsWithDelta(18_500_000, $this->bal(Accounts::BANK), 0.01);

        $obService->settleItem($receivableItem, '2026-10-08', $bank->id, 2_500_000, 'Pelunasan piutang awal');
        $this->assertTrue($receivableItem->fresh()->isSettled());
        $this->assertEqualsWithDelta(0, $this->bal(Accounts::PIUTANG_USAHA), 0.01);
        $this->assertEqualsWithDelta(21_000_000, $this->bal(Accounts::BANK), 0.01);

        $this->assertTrue(app(ReportService::class)->balanceSheet('2026-10-31', 'monthly')['balanced']);
    }

    public function test_template_general_journals_save_template_type_and_validate_accounts(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);

        $kas = Account::where('code', Accounts::KAS)->firstOrFail();
        $bank = Account::where('code', Accounts::BANK)->firstOrFail();
        $modal = Account::where('code', Accounts::MODAL)->firstOrFail();
        $prive = Account::where('code', Accounts::PRIVE)->firstOrFail();
        $beban = Account::where('code', Accounts::BEBAN_OPERASIONAL)->firstOrFail();

        // 1. Setor Modal (capital)
        $this->post(route('journals.store'), [
            'template_type' => 'capital',
            'journal_date' => '2026-10-01',
            'description' => 'Setoran modal tambahan',
            'amount' => 5_000_000,
            'cash_account_id' => $kas->id,
            'equity_account_id' => $modal->id,
        ])->assertRedirect(route('reports.journals'));

        // 2. Transfer Kas -> Bank (transfer) gagal jika akun sama
        $this->post(route('journals.store'), [
            'template_type' => 'transfer',
            'journal_date' => '2026-10-02',
            'description' => 'Transfer tidak valid',
            'amount' => 1_000_000,
            'from_account_id' => $kas->id,
            'to_account_id' => $kas->id,
        ])->assertSessionHasErrors('to_account_id');

        // Transfer valid
        $this->post(route('journals.store'), [
            'template_type' => 'transfer',
            'journal_date' => '2026-10-02',
            'description' => 'Setor kas ke bank',
            'amount' => 2_000_000,
            'from_account_id' => $kas->id,
            'to_account_id' => $bank->id,
        ])->assertRedirect(route('reports.journals'));

        // 3. Beban Operasional (expense)
        $this->post(route('journals.store'), [
            'template_type' => 'expense',
            'journal_date' => '2026-10-03',
            'description' => 'Bayar listrik',
            'amount' => 450_000,
            'expense_account_id' => $beban->id,
            'cash_account_id' => $kas->id,
        ])->assertRedirect(route('reports.journals'));

        // 4. Prive (drawing)
        $this->post(route('journals.store'), [
            'template_type' => 'drawing',
            'journal_date' => '2026-10-04',
            'description' => 'Pengambilan pemilik',
            'amount' => 500_000,
            'equity_account_id' => $prive->id,
            'cash_account_id' => $bank->id,
        ])->assertRedirect(route('reports.journals'));

        $this->assertEquals(1, Journal::where('template_type', 'capital')->count());
        $this->assertEquals(1, Journal::where('template_type', 'transfer')->count());
        $this->assertEquals(1, Journal::where('template_type', 'expense')->count());
        $this->assertEquals(1, Journal::where('template_type', 'drawing')->count());

        $this->assertEqualsWithDelta(2_550_000, $this->bal(Accounts::KAS), 0.01);
        $this->assertEqualsWithDelta(1_500_000, $this->bal(Accounts::BANK), 0.01);
        $this->assertEqualsWithDelta(450_000, $this->bal(Accounts::BEBAN_OPERASIONAL), 0.01);
        $this->assertEqualsWithDelta(500_000, $this->bal(Accounts::PRIVE), 0.01);
    }

    public function test_flexible_reports_balance_sheet_equilibrium_across_monthly_yearly_custom_and_pdf_export(): void
    {
        Storage::fake('public');
        $this->seed(FullYear2026Seeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);

        $reports = app(ReportService::class);

        // Verifikasi keseimbangan Neraca di mode Bulanan (Nov & Des 2026) & Tahunan (2026)
        $bsNov = $reports->balanceSheet('2026-11-30', 'monthly');
        $bsDec = $reports->balanceSheet('2026-12-31', 'monthly');
        $bsYear = $reports->balanceSheet('2026-12-31', 'yearly');

        foreach ([$bsNov, $bsDec, $bsYear] as $bs) {
            $this->assertTrue($bs['balanced']);
            $this->assertEqualsWithDelta($bs['total_assets'], $bs['total_liabilities'] + $bs['total_equity'], 0.001);
        }

        // Pada Desember (mode bulanan), YTD s.d. bulan lalu = 0 (Nov 30 adalah OB tanpa P&L), dan Laba Bulan Berjalan = Laba Rugi Desember
        $isDec = $reports->incomeStatement('2026-12-01', '2026-12-31');
        $this->assertEqualsWithDelta(0.0, $bsDec['ytd_prior_earnings'], 0.01);
        $this->assertEqualsWithDelta($isDec['net_income'], $bsDec['current_month_earnings'], 0.01);

        // Pada Tahunan 2026, ytd_earnings = total Laba Rugi Jan–Des 2026
        $isYear = $reports->incomeStatement('2026-01-01', '2026-12-31');
        $this->assertEqualsWithDelta($isYear['net_income'], $bsYear['ytd_earnings'], 0.01);

        // Uji tampilan web & Export PDF untuk Bulanan, Tahunan, dan Kustom
        $kas = Account::where('code', Accounts::KAS)->firstOrFail();

        $this->get(route('reports.balance-sheet', ['period_mode' => 'monthly', 'month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Laba Rugi Tahun Berjalan')
            ->assertSee('Laba Rugi Bulan Berjalan');

        $this->get(route('reports.balance-sheet', ['period_mode' => 'yearly', 'year' => 2026]))
            ->assertOk()
            ->assertSee('Laba Rugi Tahun Berjalan');

        $this->get(route('reports.ledger', ['period_mode' => 'monthly', 'month' => 12, 'year' => 2026, 'account_id' => $kas->id]))
            ->assertOk()
            ->assertSee('SALDO AWAL PERIODE');

        foreach ([
            route('reports.ledger', ['period_mode' => 'monthly', 'month' => 12, 'year' => 2026, 'account_id' => $kas->id, 'export' => 'pdf']),
            route('reports.income-statement', ['period_mode' => 'monthly', 'month' => 12, 'year' => 2026, 'export' => 'pdf']),
            route('reports.balance-sheet', ['period_mode' => 'monthly', 'month' => 12, 'year' => 2026, 'export' => 'pdf']),
            route('reports.balance-sheet', ['period_mode' => 'yearly', 'year' => 2026, 'export' => 'pdf']),
            route('reports.balance-sheet', ['period_mode' => 'custom', 'start_date' => '2026-12-01', 'end_date' => '2026-12-13', 'export' => 'pdf']),
        ] as $pdfUrl) {
            $res = $this->get($pdfUrl);
            $res->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $res->headers->get('Content-Type'));
            $this->assertTrue(str_starts_with($res->getContent(), '%PDF-'), "Export PDF {$pdfUrl} harus menghasilkan file PDF valid.");
        }
    }
}

