<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SalesService;
use App\Support\Accounts;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Bukti integritas akuntansi untuk sidang:
 * - setiap jurnal seimbang, neraca saldo & neraca seimbang,
 * - saldo akun Persediaan di buku besar = nilai stok di kartu stok,
 * - HPP moving average & konversi satuan dihitung benar.
 */
class AccountingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function service(string $class)
    {
        return app($class);
    }

    private function bal(string $code): float
    {
        return Account::where('code', $code)->first()->balance();
    }

    public function test_demo_scenario_keeps_books_balanced(): void
    {
        $this->assertFalse(Schema::hasTable('cash_transactions'), 'Tabel cash_transactions harus sudah dihapus sesuai ERD 19 tabel.');
        $this->seed(DemoSeeder::class);

        foreach (Journal::with('lines')->get() as $j) {
            $this->assertEqualsWithDelta($j->totalDebit(), $j->totalCredit(), 0.001, "Jurnal {$j->journal_number} tidak seimbang");
        }

        $reports = $this->service(ReportService::class);
        $tb = $reports->trialBalance(today()->toDateString());
        $this->assertTrue($tb['balanced'], 'Neraca saldo tidak seimbang');

        $bs = $reports->balanceSheet(today()->toDateString());
        $this->assertTrue($bs['balanced'], 'Neraca (Aset = Liabilitas + Ekuitas) tidak seimbang');

        $stockValue = Product::all()->sum(fn ($p) => $p->stockValue());
        $this->assertEqualsWithDelta($stockValue, $this->bal(Accounts::PERSEDIAAN), 1.0, 'Persediaan buku besar != kartu stok');

        foreach (Product::all() as $p) {
            $last = StockMovement::where('product_id', $p->id)->latest('id')->first();
            if ($last) {
                $this->assertEqualsWithDelta((float) $p->current_stock, (float) $last->balance_qty, 0.0001);
            }
        }
    }

    public function test_moving_average_and_unit_conversion(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner);
        $u = Unit::pluck('id', 'code');

        $product = $this->service(ProductService::class)->create([
            'sku' => 'T-1', 'name' => 'Kabel Uji', 'base_unit_id' => $u['M'], 'base_selling_price' => 7000,
            'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 50, 'selling_price' => 320000]],
            'opening_qty' => 100, 'opening_cost' => 5000,
        ]);

        $roll = $product->units()->where('unit_id', $u['ROLL'])->first();
        $purchases = $this->service(PurchaseService::class);
        $po = $purchases->createOrder([
            'supplier_id' => Supplier::first()->id, 'order_date' => today()->toDateString(),
            'items' => [['product_unit_id' => $roll->id, 'qty_ordered' => 2, 'unit_price' => 300000]],
        ]);
        $item = $po->items()->first();

        // 2 roll x 50 m = 100 m @ Rp 6.000/m -> otomatis membuat 2 baris batch rol terpisah (plus 2 dari saldo awal 100m).
        $purchases->receive($po, today()->toDateString(), [$item->id => ['qty_received' => 2, 'qty_rejected' => 0]]);

        $product->refresh();
        $this->assertEqualsWithDelta(200, (float) $product->current_stock, 0.0001);
        $this->assertEquals(4, $product->batches()->count(), '2 rol saldo awal + 2 rol dari PO harus menjadi 4 batch rol terpisah');
        $this->assertEquals(2, $product->batches()->whereNotNull('goods_receipt_id')->count(), 'Inbound 2 Rol harus men-generate 2 baris SKU/Batch terpisah');
        // ((100 x 5000) + (100 x 6000)) / 200 = 5500
        $this->assertEqualsWithDelta(5500, (float) $product->current_hpp, 0.0001);
        $this->assertEquals('completed', $po->fresh()->status);
        $this->assertEqualsWithDelta(600000, $this->bal(Accounts::UTANG_USAHA), 0.01);

        // Jual 1 roll (50 m): fisik memotong rol tertua (saldo awal), biaya memakai Moving Average (50 x 5.500 = 275.000)
        $oldestBatch = $product->batches()->orderBy('received_date')->orderBy('id')->first();
        $this->actingAs(User::where('role', 'cashier')->first());
        $sale = $this->service(SalesService::class)->checkout([['product_unit_id' => $roll->id, 'qty' => 1]], 'cash', 400000);

        $this->assertEqualsWithDelta(320000, $sale->total(), 0.01);
        $this->assertEqualsWithDelta(80000, $sale->change(), 0.01);
        $this->assertEquals(0, $oldestBatch->fresh()->remaining_qty);
        $this->assertEquals('exhausted', $oldestBatch->fresh()->status);
        $this->assertEqualsWithDelta(150, (float) $product->fresh()->current_stock, 0.0001);
        $this->assertEqualsWithDelta(5500, (float) $sale->items()->first()->hpp_at_sale, 0.0001);
        $this->assertEqualsWithDelta(275000, $this->bal(Accounts::HPP), 0.01);
        // Sisa 150m tetap memakai Moving Average Rp 5.500/m -> nilai persediaan = 150 x 5.500 = 825.000
        $this->assertEqualsWithDelta(5500, (float) $product->fresh()->current_hpp, 0.0001);
        $this->assertEqualsWithDelta(825000, $this->bal(Accounts::PERSEDIAAN), 0.01);
        $this->assertEqualsWithDelta(825000, $product->fresh()->stockValue(), 0.01);
        $this->assertEqualsWithDelta(320000, $this->bal(Accounts::PENJUALAN), 0.01);
        $this->assertEqualsWithDelta(320000, $this->bal(Accounts::KAS), 0.01);
    }

    public function test_cannot_oversell_and_rejected_goods_do_not_enter_stock(): void
    {
        $this->actingAs(User::where('role', 'owner')->first());
        $u = Unit::pluck('id', 'code');

        $product = $this->service(ProductService::class)->create([
            'sku' => 'T-2', 'name' => 'Lampu Uji', 'base_unit_id' => $u['PCS'], 'base_selling_price' => 20000,
        ]);
        $pcs = $product->units()->first();

        $purchases = $this->service(PurchaseService::class);
        $po = $purchases->createOrder([
            'supplier_id' => Supplier::first()->id, 'order_date' => today()->toDateString(),
            'items' => [['product_unit_id' => $pcs->id, 'qty_ordered' => 10, 'unit_price' => 15000]],
        ]);
        $item = $po->items()->first();
        $purchases->receive($po, today()->toDateString(), [$item->id => ['qty_received' => 10, 'qty_rejected' => 3]]);

        $this->assertEqualsWithDelta(7, (float) $product->fresh()->current_stock, 0.0001);
        $this->assertEqualsWithDelta(105000, $this->bal(Accounts::UTANG_USAHA), 0.01);
        $this->assertEquals('partial', $po->fresh()->status, 'Barang ditolak masih menjadi sisa pesanan');

        // Tidak boleh menerima melebihi sisa pesanan (3).
        try {
            $purchases->receive($po, today()->toDateString(), [$item->id => ['qty_received' => 4, 'qty_rejected' => 0]]);
            $this->fail('Seharusnya ditolak karena melebihi sisa pesanan');
        } catch (ValidationException) {
        }

        $this->expectException(ValidationException::class);
        $this->service(SalesService::class)->checkout([['product_unit_id' => $pcs->id, 'qty' => 8]], 'cash', 1000000);
    }

    public function test_journals_are_immutable(): void
    {
        $this->seed(DemoSeeder::class);
        $this->expectException(\LogicException::class);
        Journal::first()->update(['description' => 'diubah']);
    }

    public function test_cashier_is_redirected_to_pos_and_blocked_from_reports(): void
    {
        $response = $this->post('/login', ['email' => 'kasir@toko.com', 'password' => 'password']);
        $response->assertRedirect(route('pos.index'));

        $this->get(route('reports.journals'))->assertRedirect(route('pos.index'));
    }

    public function test_owner_pages_render(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('role', 'owner')->first());
        $po = PurchaseOrder::first();
        $product = Product::first();
        $sale = \App\Models\Sale::first();

        foreach ([
            route('dashboard'), route('products.index'), route('products.create'), route('products.show', $product),
            route('products.edit', $product), route('units.index'), route('suppliers.index'), route('suppliers.create'),
            route('purchase-orders.index'), route('purchase-orders.create'), route('purchase-orders.show', $po),
            route('purchase-orders.return.form', $po), route('sales.index'), route('sales.show', $sale),
            route('accounts.index'), route('opening-balances.index'), route('journals.create'),
            route('reports.journals'), route('reports.ledger'), route('reports.trial-balance'),
            route('reports.income-statement'), route('reports.balance-sheet'), route('reports.payables'),
            route('audit-logs.index'), route('users.index'), route('users.create'),
            route('pos.index'), route('pos.receipt', $sale), route('profile.edit'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_write_off_batch_updates_stock_card_and_keeps_books_balanced(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner);
        $u = Unit::pluck('id', 'code');

        $product = $this->service(ProductService::class)->create([
            'sku' => 'KBL-WO-1',
            'name' => 'Kabel Uji Write-off',
            'base_unit_id' => $u['M'],
            'base_selling_price' => 7000,
            'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 50, 'selling_price' => 320000]],
            'opening_qty' => 100,
            'opening_cost' => 5000,
        ]);

        $batches = $product->batches()->orderBy('id')->get();
        $this->assertCount(2, $batches);
        $batch = $batches->first();

        // 1. Write-off parsial 20m -> status batch tetap 'active'
        $movement = $this->service(ProductService::class)->writeOffBatch($batch, 20, 'Kabel terkelupas sebagian');
        $this->assertEquals('write_off', $movement->type);
        $batch->refresh();
        $this->assertEquals(30, $batch->remaining_qty);
        $this->assertEquals('active', $batch->status);
        $this->assertNotNull($batch->written_off_at);
        $this->assertEquals($owner->id, $batch->written_off_by);

        // 2. Write-off melebihi sisa (31m > 30m) harus ditolak
        try {
            $this->service(ProductService::class)->writeOffBatch($batch, 31, 'Melebihi sisa');
            $this->fail('Write-off melebihi sisa batch harus ditolak.');
        } catch (ValidationException) {
        }

        // 3. Write-off sisa 30m -> status batch berubah menjadi 'written_off'
        $this->service(ProductService::class)->writeOffBatch($batch, 30, 'Kabel rusak total');
        $batch->refresh();
        $this->assertEquals(0, $batch->remaining_qty);
        $this->assertEquals('written_off', $batch->status);

        $product->refresh();
        $this->assertEqualsWithDelta(50, (float) $product->current_stock, 0.0001);
        $this->assertEqualsWithDelta(250000, $this->bal(Accounts::BEBAN_WRITEOFF), 0.01);
        $this->assertEqualsWithDelta(250000, $this->bal(Accounts::PERSEDIAAN), 0.01);

        $stockValue = Product::all()->sum(fn ($p) => $p->stockValue());
        $this->assertEqualsWithDelta($stockValue, $this->bal(Accounts::PERSEDIAAN), 1.0);

        $reports = $this->service(ReportService::class);
        $this->assertTrue($reports->trialBalance(today()->toDateString())['balanced']);
        $this->assertTrue($reports->balanceSheet(today()->toDateString())['balanced']);
    }

    public function test_roll_purchase_return_syncs_batches_and_rejects_insufficient_intact_rolls(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner);
        $u = Unit::pluck('id', 'code');

        $product = $this->service(ProductService::class)->create([
            'sku' => 'KBL-RET-1',
            'name' => 'Kabel Uji Retur',
            'base_unit_id' => $u['M'],
            'base_selling_price' => 8000,
            'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 50, 'selling_price' => 360000]],
        ]);
        $rollUnit = $product->units()->where('unit_id', $u['ROLL'])->first();
        $meterUnit = $product->units()->where('unit_id', $u['M'])->first();

        $purchases = $this->service(PurchaseService::class);
        $po = $purchases->createOrder([
            'supplier_id' => Supplier::first()->id,
            'order_date' => today()->toDateString(),
            'items' => [['product_unit_id' => $rollUnit->id, 'qty_ordered' => 2, 'unit_price' => 250000]],
        ]);
        $item = $po->items()->first();
        $purchases->receive($po, today()->toDateString(), [$item->id => ['qty_received' => 2, 'qty_rejected' => 0]]);

        // Retur 1 roll -> 1 batch menjadi exhausted dan tercatat di stock_movements.product_batch_id
        $purchases->returnGoods($po, today()->toDateString(), [$item->id => 1], 'Salah tipe kabel');

        $batches = ProductBatch::where('product_id', $product->id)->orderBy('id')->get();
        $this->assertCount(2, $batches);
        $this->assertEquals(50, $batches[0]->remaining_qty);
        $this->assertEquals('active', $batches[0]->status);
        $this->assertEquals(0, $batches[1]->remaining_qty);
        $this->assertEquals('exhausted', $batches[1]->status);

        $retMovement = StockMovement::where('product_id', $product->id)->where('type', 'purchase_return')->first();
        $this->assertNotNull($retMovement);
        $this->assertEquals($batches[1]->id, $retMovement->product_batch_id);

        // Potong 10m di POS dari roll tersisa (sisa menjadi 40m < 50m)
        $this->actingAs(User::where('role', 'cashier')->first());
        $this->service(SalesService::class)->checkout([
            ['product_unit_id' => $meterUnit->id, 'product_batch_id' => $batches[0]->id, 'qty' => 10],
        ], 'cash', 100000);

        // Retur 1 roll utuh harus ditolak karena tidak ada rol utuh tersisa
        $this->actingAs($owner);
        $this->expectException(ValidationException::class);
        $purchases->returnGoods($po, today()->toDateString(), [$item->id => 1], 'Coba retur rol terpotong');
    }

    public function test_sale_void_restores_exhausted_batch_to_active(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner);
        $u = Unit::pluck('id', 'code');

        $product = $this->service(ProductService::class)->create([
            'sku' => 'KBL-VOID-1',
            'name' => 'Kabel Uji Void',
            'base_unit_id' => $u['M'],
            'base_selling_price' => 8000,
            'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 50, 'selling_price' => 360000]],
            'opening_qty' => 50,
            'opening_cost' => 5000,
        ]);
        $rollUnit = $product->units()->where('unit_id', $u['ROLL'])->first();
        $batch = $product->batches()->first();

        $this->actingAs(User::where('role', 'cashier')->first());
        $sale = $this->service(SalesService::class)->checkout(
            [['product_unit_id' => $rollUnit->id, 'product_batch_id' => $batch->id, 'qty' => 1]],
            'transfer',
            0,
            'TRF-2026-001',
        );

        $batch->refresh();
        $this->assertEquals(0, $batch->remaining_qty);
        $this->assertEquals('exhausted', $batch->status);
        $this->assertEquals('TRF-2026-001', $sale->payment_reference);

        $this->actingAs($owner);
        $this->service(SalesService::class)->void($sale, 'Pembatalan tes');

        $batch->refresh();
        $this->assertEquals(50, $batch->remaining_qty);
        $this->assertEquals('active', $batch->status);
    }

    public function test_manual_journal_enforces_balance_and_updates_reports(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner);

        $kas = Account::where('code', Accounts::KAS)->first();
        $modal = Account::where('code', Accounts::MODAL)->first();

        // 1. Jurnal tidak seimbang ditolak
        $this->post(route('journals.store'), [
            'journal_date' => today()->toDateString(),
            'description' => 'Jurnal tidak seimbang',
            'lines' => [
                ['account_id' => $kas->id, 'debit' => 100000, 'credit' => 0],
                ['account_id' => $modal->id, 'debit' => 0, 'credit' => 50000],
            ],
        ])->assertSessionHasErrors('lines');
        $this->assertEquals(0, Journal::where('source_type', 'manual')->count());

        // 2. Jurnal seimbang tersimpan & memperbarui laporan
        $this->post(route('journals.store'), [
            'journal_date' => today()->toDateString(),
            'description' => 'Setoran modal via jurnal manual',
            'lines' => [
                ['account_id' => $kas->id, 'debit' => 150000, 'credit' => 0, 'memo' => 'Kas masuk'],
                ['account_id' => $modal->id, 'debit' => 0, 'credit' => 150000, 'memo' => 'Modal'],
            ],
        ])->assertRedirect(route('reports.journals'));

        $journal = Journal::where('source_type', 'manual')->first();
        $this->assertNotNull($journal);
        $this->assertNull($journal->source_id);
        $this->assertNull($journal->source);
        $this->assertEqualsWithDelta(150000, $this->bal(Accounts::KAS), 0.01);

        $reports = $this->service(ReportService::class);
        $this->assertTrue($reports->trialBalance(today()->toDateString())['balanced']);
        $this->assertTrue($reports->balanceSheet(today()->toDateString())['balanced']);
    }

    public function test_coa_crud_and_system_account_protection(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner);

        // 1. Tambah akun baru dan nonaktifkan akun non-sistem
        $this->post(route('accounts.store'), [
            'code' => '6-1200',
            'name' => 'Beban Promosi Toko',
            'type' => 'expense',
            'normal_balance' => 'debit',
            'is_cash' => 0,
        ])->assertSessionHasNoErrors();

        $custom = Account::where('code', '6-1200')->first();
        $this->assertNotNull($custom);
        $this->assertTrue($custom->is_active);

        $this->put(route('accounts.update', $custom), [
            'code' => '6-1200',
            'name' => 'Beban Pemasaran',
            'type' => 'expense',
            'normal_balance' => 'debit',
            'is_cash' => 0,
            'is_active' => 0,
        ])->assertSessionHasNoErrors();

        $custom->refresh();
        $this->assertEquals('Beban Pemasaran', $custom->name);
        $this->assertFalse($custom->is_active);

        // 2. Menonaktifkan akun sistem (1-1100) harus ditolak
        $kas = Account::where('code', Accounts::KAS)->first();
        $this->put(route('accounts.update', $kas), [
            'name' => 'Kas Utama',
            'is_active' => 0,
        ])->assertSessionHasErrors('account');
        $this->assertTrue($kas->fresh()->is_active);
    }

    public function test_reports_csv_export_and_payables_page_work(): void
    {
        $this->seed(DemoSeeder::class);
        $owner = User::where('role', 'owner')->first();
        $admin = User::where('role', 'admin')->first();
        $cashier = User::where('role', 'cashier')->first();

        // RBAC check untuk Kasir & Admin pada fitur baru Owner
        foreach ([$cashier, $admin] as $restrictedUser) {
            $this->actingAs($restrictedUser);
            foreach ([route('accounts.index'), route('journals.create'), route('reports.payables')] as $url) {
                $this->get($url)->assertRedirect($restrictedUser->homeRoute());
            }
        }

        // Owner akses halaman baru & CSV export
        $this->actingAs($owner);
        foreach ([route('accounts.index'), route('journals.create'), route('reports.payables')] as $url) {
            $this->get($url)->assertOk();
        }

        foreach ([
            route('reports.journals', ['export' => 'csv']),
            route('reports.ledger', ['export' => 'csv']),
            route('reports.trial-balance', ['export' => 'csv']),
            route('reports.income-statement', ['export' => 'csv']),
            route('reports.balance-sheet', ['export' => 'csv']),
            route('reports.payables', ['export' => 'csv']),
        ] as $csvUrl) {
            $response = $this->get($csvUrl);
            $response->assertOk();
            $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        }
    }

    public function test_explicit_batch_selection_on_purchase_return_validates_intact_rolls(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner);
        $u = Unit::pluck('id', 'code');

        $product = $this->service(ProductService::class)->create([
            'sku' => 'KBL-EXPLICIT-RET',
            'name' => 'Kabel Uji Retur Batch Eksplisit',
            'base_unit_id' => $u['M'],
            'base_selling_price' => 9000,
            'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 50, 'selling_price' => 400000]],
        ]);
        $rollUnit = $product->units()->where('unit_id', $u['ROLL'])->first();
        $meterUnit = $product->units()->where('unit_id', $u['M'])->first();

        $purchases = $this->service(PurchaseService::class);
        $po = $purchases->createOrder([
            'supplier_id' => Supplier::first()->id,
            'order_date' => today()->toDateString(),
            'items' => [['product_unit_id' => $rollUnit->id, 'qty_ordered' => 3, 'unit_price' => 250000]],
        ]);
        $item = $po->items()->first();
        $purchases->receive($po, today()->toDateString(), [$item->id => ['qty_received' => 3, 'qty_rejected' => 0]]);

        $batches = ProductBatch::where('product_id', $product->id)->orderBy('id')->get();
        $this->assertCount(3, $batches);
        [$b1, $b2, $b3] = [$batches[0], $batches[1], $batches[2]];

        // 1. Retur batch #2 secara eksplisit (bukan batch terakhir #3)
        $purchases->returnGoods(
            $po,
            today()->toDateString(),
            [$item->id => 1],
            'Retur batch spesifik #2',
            [$item->id => [$b2->id]],
        );

        $this->assertEquals(50, $b1->fresh()->remaining_qty);
        $this->assertEquals('active', $b1->fresh()->status);
        $this->assertEquals(0, $b2->fresh()->remaining_qty);
        $this->assertEquals('exhausted', $b2->fresh()->status);
        $this->assertEquals(50, $b3->fresh()->remaining_qty);
        $this->assertEquals('active', $b3->fresh()->status);

        $retMovement = StockMovement::where('product_id', $product->id)
            ->where('type', 'purchase_return')
            ->latest('id')
            ->first();
        $this->assertNotNull($retMovement);
        $this->assertEquals($b2->id, $retMovement->product_batch_id);

        // 2. Potong 10m dari batch #1 via POS (sisa 40m < 50m, sementara batch #3 masih utuh 50m)
        $this->actingAs(User::where('role', 'cashier')->first());
        $this->service(SalesService::class)->checkout([
            ['product_unit_id' => $meterUnit->id, 'product_batch_id' => $b1->id, 'qty' => 10],
        ], 'cash', 100000);
        $this->assertEquals(40, $b1->fresh()->remaining_qty);

        // 3. Memilih batch #1 yang sudah terpotong secara eksplisit harus ditolak dengan ValidationException
        $this->actingAs($owner);
        try {
            $purchases->returnGoods(
                $po,
                today()->toDateString(),
                [$item->id => 1],
                'Coba retur batch terpotong',
                [$item->id => [$b1->id]],
            );
            $this->fail('Retur eksplisit atas batch yang sudah terpotong harus ditolak.');
        } catch (ValidationException) {
        }

        // 4. Pastikan pembukuan & persediaan tetap seimbang
        $reports = $this->service(ReportService::class);
        $this->assertTrue($reports->trialBalance(today()->toDateString())['balanced']);
        $this->assertTrue($reports->balanceSheet(today()->toDateString())['balanced']);
        $stockValue = Product::all()->sum(fn ($p) => $p->stockValue());
        $this->assertEqualsWithDelta($stockValue, $this->bal(Accounts::PERSEDIAAN), 1.0);
    }
}
