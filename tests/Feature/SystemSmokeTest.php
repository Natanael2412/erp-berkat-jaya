<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Support\Accounts;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FullYear2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_pos_checkout_with_payment_reference_renders_in_receipt_invoice_and_detail(): void
    {
        $this->seed(DemoSeeder::class);

        $cashier = User::where('role', 'cashier')->firstOrFail();
        $owner = User::where('role', 'owner')->firstOrFail();
        $product = Product::where('sku', 'LMP-LED-12W')->firstOrFail();
        $baseUnit = $product->units()->where('unit_id', $product->base_unit_id)->firstOrFail();

        $this->actingAs($cashier);
        $this->postJson(route('pos.checkout'), [
            'payment_method' => 'transfer',
            'payment_reference' => 'TRF-20261206-01',
            'amount_paid' => 0,
            'cart' => [
                ['product_unit_id' => $baseUnit->id, 'qty' => 2],
            ],
        ])->assertOk();

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertEquals('TRF-20261206-01', $sale->payment_reference);

        $this->get(route('pos.receipt', $sale))
            ->assertOk()
            ->assertSee('TRF-20261206-01')
            ->assertSee('Kasir')
            ->assertSee(config('store.name'))
            ->assertSee(config('store.phone'))
            ->assertDontSee('Jl. Raya Elektronik No. 123')
            ->assertDontSee('(021) 555-0198');

        $this->actingAs($owner);
        $this->get(route('sales.invoice', $sale))
            ->assertOk()
            ->assertSee('TRF-20261206-01')
            ->assertSee(config('store.name'))
            ->assertSee(config('store.phone'))
            ->assertDontSee('Jl. Raya Elektronik No. 123')
            ->assertDontSee('(021) 555-0198');

        $this->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('TRF-20261206-01')
            ->assertSee('Kasir');
    }

    public function test_supplier_payment_proof_upload_renders_link_and_cleans_up_on_validation_failure(): void
    {
        $this->seed(DemoSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);

        Storage::fake('public');

        $po = PurchaseOrder::with(PurchaseOrder::SUMMARY_RELATIONS)
            ->get()
            ->first(fn (PurchaseOrder $order) => $order->outstandingAmount() > 0);
        $this->assertNotNull($po);

        $bank = Account::where('code', Accounts::BANK)->firstOrFail();

        // 1. Gagal validasi (nominal melebihi sisa utang): file bukti tidak boleh tertinggal
        $this->post(route('purchase-orders.pay', $po), [
            'payment_date' => today()->toDateString(),
            'amount' => $po->outstandingAmount() + 500000,
            'account_id' => $bank->id,
            'proof' => UploadedFile::fake()->image('gagal-tf.jpg'),
            'notes' => 'Harus ditolak',
        ])->assertSessionHasErrors('amount');

        $this->assertCount(0, Storage::disk('public')->allFiles('payment-proofs'));

        // 2. Pembayaran valid dengan bukti gambar
        $this->post(route('purchase-orders.pay', $po), [
            'payment_date' => today()->toDateString(),
            'amount' => min(100000, $po->outstandingAmount()),
            'account_id' => $bank->id,
            'proof' => UploadedFile::fake()->image('bukti-tf.jpg'),
            'notes' => 'Transfer cicilan valid',
        ])->assertRedirect();

        $payment = SupplierPayment::latest('id')->firstOrFail();
        $this->assertNotNull($payment->proof_path);
        Storage::disk('public')->assertExists($payment->proof_path);

        $this->get(route('purchase-orders.show', $po))
            ->assertOk()
            ->assertSee('Lihat Bukti')
            ->assertSee($payment->proof_path);
    }

    public function test_roll_return_form_write_off_endpoint_and_stock_card_date_filter(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $u = Unit::pluck('id', 'code');

        $this->actingAs($owner);
        $product = app(ProductService::class)->create([
            'sku' => 'KBL-SMOKE-01',
            'name' => 'Kabel Smoke Test',
            'base_unit_id' => $u['M'],
            'base_selling_price' => 8000,
            'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 50, 'selling_price' => 360000]],
        ]);
        $rollUnit = $product->units()->where('unit_id', $u['ROLL'])->firstOrFail();

        $purchases = app(PurchaseService::class);
        $orderDate = today()->subDays(6)->toDateString();
        $receiveDate = today()->subDays(5)->toDateString();

        $po = $purchases->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => $orderDate,
            'items' => [['product_unit_id' => $rollUnit->id, 'qty_ordered' => 2, 'unit_price' => 250000]],
        ]);
        $poItem = $po->items()->firstOrFail();
        $gr = $purchases->receive($po, $receiveDate, [
            $poItem->id => ['qty_received' => 2, 'qty_rejected' => 0],
        ]);

        $batches = ProductBatch::where('product_id', $product->id)->orderBy('id')->get();
        $this->assertCount(2, $batches);

        $this->actingAs($admin);

        // 1. Halaman retur pembelian menampilkan batch_sku dan gr_number PO tersebut
        $returnForm = $this->get(route('purchase-orders.return.form', $po))->assertOk();
        $returnForm->assertSee($gr->gr_number);
        foreach ($batches as $batch) {
            $returnForm->assertSee($batch->batch_sku);
        }

        // 2. Endpoint POST write-off batch berjalan & status menjadi written_off
        $targetBatch = $batches->first();
        $this->post(route('products.batches.write-off', [$product, $targetBatch]), [
            'qty' => 50,
            'write_off_date' => today()->toDateString(),
            'reason' => 'Isolasi kabel rusak parah',
        ])->assertRedirect(route('products.show', $product));

        $this->assertEquals('written_off', $targetBatch->fresh()->status);
        $this->assertTrue(
            StockMovement::where('product_id', $product->id)->where('type', 'write_off')->exists()
        );

        // 3. Tanpa filter: muncul mutasi Pembelian (5 hari lalu) dan Write-off Batch (hari ini)
        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Write-off')
            ->assertSee('Isolasi kabel rusak parah')
            ->assertSee('Write-off Batch')
            ->assertSee('Pembelian');

        // 4. Filter tanggal hari ini saja: hanya Write-off Batch, tidak ada mutasi Pembelian 5 hari lalu
        $this->get(route('products.show', [
            'product' => $product,
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Write-off Batch')
            ->assertDontSee('<span class="badge badge-green">Pembelian</span>', false)
            ->assertViewHas('movements', fn ($m) => $m->total() === 1 && $m->first()->type === 'write_off');
    }

    public function test_coa_manual_journal_access_and_all_six_csv_exports_have_bom_and_rows(): void
    {
        $this->seed(DemoSeeder::class);

        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $cashier = User::where('role', 'cashier')->firstOrFail();

        foreach ([$admin, $cashier] as $restricted) {
            $this->actingAs($restricted);
            $this->get(route('accounts.index'))->assertRedirect($restricted->homeRoute());
            $this->get(route('journals.create'))->assertRedirect($restricted->homeRoute());
        }

        $this->actingAs($owner);
        $this->get(route('accounts.index'))->assertOk();
        $this->get(route('journals.create'))->assertOk();

        $csvUrls = [
            route('reports.journals', ['export' => 'csv']),
            route('reports.ledger', ['export' => 'csv']),
            route('reports.trial-balance', ['export' => 'csv']),
            route('reports.income-statement', ['export' => 'csv']),
            route('reports.balance-sheet', ['export' => 'csv']),
            route('reports.payables', ['export' => 'csv']),
        ];

        foreach ($csvUrls as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

            $content = $response->streamedContent();
            $this->assertTrue(str_starts_with($content, "\xEF\xBB\xBF"), "CSV {$url} harus diawali UTF-8 BOM.");

            $lines = array_values(array_filter(
                preg_split('/\r\n|\r|\n/', trim($content)),
                fn ($line) => $line !== '',
            ));
            $this->assertGreaterThan(1, count($lines), "CSV {$url} harus berisi header dan minimal 1 baris data.");
        }
    }

    public function test_full_year_2026_seeder_maintains_complete_accounting_and_batch_integrity(): void
    {
        Storage::fake('public');
        $this->seed(FullYear2026Seeder::class);

        $asOfMax = '2026-12-19';
        $endOfMax = '2026-12-19 23:59:59';

        // 1. Seluruh jurnal seimbang & berada pada rentang 30 Nov – 19 Des 2026
        $journals = Journal::with('lines')->get();
        $this->assertGreaterThan(0, $journals->count());
        foreach ($journals as $j) {
            $this->assertEqualsWithDelta($j->totalDebit(), $j->totalCredit(), 0.001, "Jurnal {$j->journal_number} tidak seimbang");
            $this->assertGreaterThanOrEqual('2026-11-30', $j->journal_date->toDateString(), "Jurnal {$j->journal_number} sebelum cutoff");
            $this->assertLessThanOrEqual($asOfMax, $j->journal_date->toDateString(), "Jurnal {$j->journal_number} melewati 19 Des 2026");
        }
        $this->assertEquals(0, Sale::where('sale_date', '>', $endOfMax)->count());
        $this->assertEquals(0, PurchaseOrder::where('order_date', '>', $asOfMax)->count());
        $this->assertEquals(0, StockMovement::where('movement_date', '>', $endOfMax)->count());

        $latestSale = Sale::orderByDesc('sale_date')->firstOrFail();
        $this->assertEquals('2026-12-19', $latestSale->sale_date->toDateString());
        $this->assertTrue($latestSale->sale_date->lte(now()), 'Timestamp transaksi 19 Des 2026 tidak boleh melebihi waktu saat ini');

        // 2. Neraca Saldo & Neraca seimbang per 19 Des 2026
        $reports = app(ReportService::class);
        $this->assertTrue($reports->trialBalance($asOfMax)['balanced'], 'Neraca Saldo tidak seimbang');
        $this->assertTrue($reports->balanceSheet($asOfMax)['balanced'], 'Neraca tidak seimbang');

        // 3. Persediaan buku besar (1-1300) == SUM(stockValue() Moving Average) & kuantitas fisik == total batch aktif
        $stockValue = round(Product::all()->sum(fn (Product $p) => $p->stockValue()), 2);
        $invLedger = Account::where('code', Accounts::PERSEDIAAN)->firstOrFail()->balance();
        $this->assertEqualsWithDelta($stockValue, $invLedger, 0.001, 'Nilai kartu stok (Moving Average) != saldo akun 1-1300');
        foreach (Product::all() as $product) {
            $activeBatchQty = (int) $product->activeBatches()->sum('remaining_qty');
            $this->assertEquals((int) round((float) $product->current_stock), $activeBatchQty, "Stok fisik {$product->sku} tidak sinkron dengan batch aktif");
        }

        // 4. Total sisa utang PO terbuka + sisa Utang Saldo Awal == saldo akun 2-1100 (Utang Usaha)
        $openPayables = PurchaseOrder::with(PurchaseOrder::SUMMARY_RELATIONS)
            ->where('status', '!=', 'cancelled')
            ->get()
            ->sum(fn (PurchaseOrder $po) => max(0, $po->outstandingAmount()));
        $obPayables = \App\Models\OpeningBalanceItem::where('status', 'locked')
            ->where('item_type', 'payable')
            ->get()
            ->sum(fn ($ob) => $ob->remainingAmount());
        $payableLedger = Account::where('code', Accounts::UTANG_USAHA)->firstOrFail()->balance();
        $this->assertGreaterThan(0, $openPayables + $obPayables);
        $this->assertEqualsWithDelta($openPayables + $obPayables, $payableLedger, 0.01, 'Total sisa utang PO + Utang Awal != saldo akun 2-1100');

        // 5. R10: COA 1-1400 Piutang Usaha tetap ada namun saldo WAJIB Rp 0
        $piutangAccount = Account::where('code', Accounts::PIUTANG_USAHA)->firstOrFail();
        $this->assertEqualsWithDelta(0.0, $piutangAccount->balance(), 0.001, 'Saldo 1-1400 Piutang Usaha harus Rp 0');
        $this->assertEquals(0, \App\Models\OpeningBalanceItem::where('item_type', 'receivable')->count());

        // 6. Verifikasi kepadatan data 1–19 Des 2026 (36 SKU, 6 supplier, OB-202611-0001, 80 sales, 3 void, 12 PO, 10 GR, 5 retur, 3 write-off, 9 template, bukti dummy, audit_logs)
        $this->assertTrue(Journal::where('journal_number', 'OB-202611-0001')->exists());
        $this->assertEquals(36, Product::count());
        $this->assertGreaterThanOrEqual(75, Sale::count());
        $this->assertLessThanOrEqual(85, Sale::count());
        $this->assertEquals(3, Sale::where('status', 'void')->count());
        $this->assertEquals(12, PurchaseOrder::count());
        $this->assertEquals(10, \App\Models\GoodsReceipt::count());
        $this->assertEquals(5, \App\Models\PurchaseReturn::count());
        $this->assertEquals(1, \App\Models\PurchaseReturn::where('status', 'pending_replacement')->count());
        $this->assertEquals(9, Journal::whereNotNull('template_type')->count());
        $this->assertGreaterThanOrEqual(1, ProductBatch::where('status', 'written_off')->count());
        $this->assertGreaterThanOrEqual(1, ProductBatch::where('quarantined_qty', '>', 0)->count());
        $this->assertGreaterThanOrEqual(3, StockMovement::where('type', 'write_off')->count());
        $this->assertGreaterThan(0, Account::where('code', Accounts::BEBAN_WRITEOFF)->firstOrFail()->balance());
        $this->assertGreaterThanOrEqual(4, Product::whereColumn('current_stock', '<=', 'min_stock')->count());

        // 5–6 transaksi TF/QRIS tanggal 16–19 Des sengaja tanpa bukti; lainnya punya file PNG valid di disk public
        $missingProofSales = Sale::where('status', 'completed')
            ->whereIn('payment_method', ['transfer', 'qris'])
            ->whereNull('payment_proof')
            ->get();
        $this->assertGreaterThanOrEqual(5, $missingProofSales->count());
        $this->assertLessThanOrEqual(6, $missingProofSales->count());
        foreach ($missingProofSales as $ms) {
            $this->assertGreaterThanOrEqual('2026-12-16', $ms->sale_date->toDateString());
            $this->assertLessThanOrEqual('2026-12-19', $ms->sale_date->toDateString());
        }

        $uploadedSaleProofs = Sale::whereNotNull('payment_proof')->pluck('payment_proof');
        $this->assertGreaterThanOrEqual(20, $uploadedSaleProofs->count());
        foreach ($uploadedSaleProofs as $path) {
            Storage::disk('public')->assertExists($path);
        }

        $this->assertGreaterThanOrEqual(40, \App\Models\AuditLog::count());

        // 7. Keseimbangan Neraca pada mode Bulanan (Nov & Des 2026) & Tahunan (2026)
        foreach (['2026-11-30', '2026-12-31'] as $asOfDate) {
            $bsM = $reports->balanceSheet($asOfDate, 'monthly');
            $this->assertTrue($bsM['balanced'], "Neraca bulanan {$asOfDate} tidak seimbang");
            $this->assertEqualsWithDelta($bsM['total_assets'], $bsM['total_liabilities'] + $bsM['total_equity'], 0.001);
        }
        $bsY = $reports->balanceSheet('2026-12-31', 'yearly');
        $this->assertTrue($bsY['balanced'], 'Neraca tahunan 2026 tidak seimbang');
        $this->assertEqualsWithDelta($bsY['total_assets'], $bsY['total_liabilities'] + $bsY['total_equity'], 0.001);

        // 8. Idempotent bila dijalankan dua kali
        $countBefore = Product::count();
        $this->seed(FullYear2026Seeder::class);
        $this->assertEquals($countBefore, Product::count());
    }
}
