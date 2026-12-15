<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SalesService;
use App\Support\Accounts;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FullYear2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengujian terpadu untuk 10 Revisi Post-Bimbingan ERP Berkat Jaya (R1–R10):
 *  - R1: Audit Trail (audit_logs + updated_by + eksklusi password + halaman Owner-only)
 *  - R2: Bukti pembayaran TF/QRIS zero-bottleneck + filter Belum Ada Bukti + supplier proof + audit log
 *  - R3: Pencarian teks & filter supplier pada Buku Utang (PO + Saldo Awal)
 *  - R5: Seluruh label FIFO dihapus dari UI modul Persediaan (Produk & Stok, Detail Batch, Kartu Stok)
 *  - R6: Halaman POS tidak mengirim atau menampilkan nominal omzet hari ini
 *  - R8/R9/R10: Cutoff 30 Nov 2026, transaksi 1–13 Des 2026, total footer arsip persediaan awal,
 *               UI Piutang Awal tersembunyi, COA 1-1400 Piutang Usaha = Rp 0, Neraca & sub-ledger selisih Rp 0.
 */
class PostBimbinganRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_r1_audit_trail_records_updated_by_diffs_strips_secrets_and_restricts_page_to_owner(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $cashier = User::where('role', 'cashier')->firstOrFail();

        // Hanya Owner yang boleh mengakses /audit-logs
        $this->actingAs($admin)->get(route('audit-logs.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($cashier)->get(route('audit-logs.index'))->assertRedirect(route('pos.index'));

        // Admin mengubah data supplier -> updated_by & audit_logs tercatat
        $this->actingAs($admin);
        $supplier = Supplier::where('code', 'SUP-001')->firstOrFail();
        $oldPhone = $supplier->phone;

        $this->put(route('suppliers.update', $supplier), [
            'code' => $supplier->code,
            'name' => $supplier->name,
            'phone' => '021-9998877',
            'address' => $supplier->address,
            'is_active' => 1,
        ])->assertRedirect(route('suppliers.index'));

        $supplier->refresh();
        $this->assertEquals($admin->id, $supplier->updated_by);

        $supLog = AuditLog::where('auditable_type', Supplier::class)
            ->where('auditable_id', $supplier->id)
            ->where('action', 'updated')
            ->latest('id')
            ->first();
        $this->assertNotNull($supLog);
        $this->assertEquals($admin->id, $supLog->user_id);
        $this->assertEquals($oldPhone, $supLog->old_values['phone'] ?? null);
        $this->assertEquals('021-9998877', $supLog->new_values['phone'] ?? null);

        // Owner mengubah password user -> field sensitif (password) TIDAK boleh tercatat di old_values/new_values
        $this->actingAs($owner);
        $this->put(route('users.update', $cashier), [
            'name' => 'Kasir Utama',
            'email' => $cashier->email,
            'role' => 'cashier',
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
            'is_active' => 1,
        ])->assertRedirect(route('users.index'));

        $cashier->refresh();
        $this->assertEquals($owner->id, $cashier->updated_by);

        $userLog = AuditLog::where('auditable_type', User::class)
            ->where('auditable_id', $cashier->id)
            ->where('action', 'updated')
            ->latest('id')
            ->first();
        $this->assertNotNull($userLog);
        $this->assertArrayNotHasKey('password', $userLog->old_values ?? []);
        $this->assertArrayNotHasKey('password', $userLog->new_values ?? []);
        $this->assertEquals('Kasir Utama', $userLog->new_values['name'] ?? null);

        // Halaman Log Aktivitas Owner merender OK & mendukung filter modul/aksi/user
        $this->get(route('audit-logs.index', [
            'user_id' => $admin->id,
            'module' => Supplier::class,
            'action' => 'updated',
        ]))
            ->assertOk()
            ->assertSee('Log Aktivitas')
            ->assertSee($admin->name)
            ->assertSee('Supplier');
    }

    public function test_r2_sales_payment_proof_upload_zero_bottleneck_filter_and_supplier_proof_audit(): void
    {
        Storage::fake('public');

        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $cashier = User::where('role', 'cashier')->firstOrFail();
        $u = Unit::pluck('id', 'code');

        $this->actingAs($owner);
        $product = app(ProductService::class)->create([
            'sku' => 'PR-R2-01',
            'name' => 'Lampu Uji Bukti Bayar',
            'base_unit_id' => $u['PCS'],
            'base_selling_price' => 50_000,
            'opening_qty' => 20,
            'opening_cost' => 30_000,
        ]);
        $pcsUnit = $product->baseProductUnit();

        // 1. Checkout POS Transfer & Cash berjalan zero-bottleneck TANPA wajib upload bukti
        $this->actingAs($cashier);
        $salesSvc = app(SalesService::class);
        $tfSale = $salesSvc->checkout([['product_unit_id' => $pcsUnit->id, 'qty' => 2]], 'transfer', 0, 'TRF-TEST-01');
        $qrisSale = $salesSvc->checkout([['product_unit_id' => $pcsUnit->id, 'qty' => 1]], 'qris', 0, 'QRIS-TEST-01');
        $cashSale = $salesSvc->checkout([['product_unit_id' => $pcsUnit->id, 'qty' => 1]], 'cash', 100_000);

        $this->assertNull($tfSale->payment_proof);
        $this->assertNull($qrisSale->payment_proof);

        // 2. Filter cepat "Belum Ada Bukti (TF/QRIS)" menampilkan 2 transaksi (TF & QRIS), tidak menampilkan Tunai
        $this->actingAs($admin);
        $this->get(route('sales.index', ['proof_status' => 'missing']))
            ->assertOk()
            ->assertSee($tfSale->invoice_number)
            ->assertSee($qrisSale->invoice_number)
            ->assertDontSee($cashSale->invoice_number)
            ->assertSee('Belum Ada Bukti');

        // 3. Upload bukti pada transaksi Tunai harus ditolak
        $this->post(route('sales.upload-proof', $cashSale), [
            'proof' => UploadedFile::fake()->image('tunai.png'),
        ])->assertSessionHasErrors('proof');

        // 4. Upload bukti pada transaksi Transfer berhasil, tersimpan di payment-proofs/sales & tercatat di audit_logs
        $file = UploadedFile::fake()->image('bukti-tf-pos.png', 300, 200);
        $this->post(route('sales.upload-proof', $tfSale), [
            'proof' => $file,
        ])->assertRedirect();

        $tfSale->refresh();
        $this->assertNotNull($tfSale->payment_proof);
        $this->assertStringStartsWith('payment-proofs/sales/', $tfSale->payment_proof);
        $this->assertEquals($admin->id, $tfSale->payment_proof_uploaded_by);
        $this->assertNotNull($tfSale->payment_proof_uploaded_at);
        Storage::disk('public')->assertExists($tfSale->payment_proof);

        $this->assertTrue(
            AuditLog::where('action', 'upload_proof')
                ->where('auditable_type', Sale::class)
                ->where('auditable_id', $tfSale->id)
                ->where('user_id', $admin->id)
                ->exists()
        );

        // Setelah upload, tfSale tidak muncul lagi di filter missing (hanya qrisSale), namun muncul di filter uploaded
        $this->get(route('sales.index', ['proof_status' => 'missing']))
            ->assertOk()
            ->assertViewHas('sales', fn ($s) => $s->pluck('id')->all() === [$qrisSale->id]);

        $this->get(route('sales.index', ['proof_status' => 'uploaded']))
            ->assertOk()
            ->assertViewHas('sales', fn ($s) => $s->pluck('id')->all() === [$tfSale->id])
            ->assertSee('Ada Bukti');

        // Detail penjualan menampilkan Bukti Pembayaran
        $this->get(route('sales.show', $tfSale))
            ->assertOk()
            ->assertSee('Bukti Pembayaran')
            ->assertSee('Ada Bukti');

        // 5. Bukti pembayaran supplier tersimpan di payment-proofs/suppliers & tercatat di audit_logs
        $this->actingAs($owner);
        $bank = Account::where('code', Accounts::BANK)->firstOrFail();
        // Modal kas/bank agar saldo cukup
        app(\App\Services\JournalService::class)->postTemplate('capital', today()->toDateString(), 'Modal awal uji', 5_000_000, $bank, Account::where('code', Accounts::MODAL)->firstOrFail());

        $po = app(PurchaseService::class)->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => today()->toDateString(),
            'items' => [['product_unit_id' => $pcsUnit->id, 'qty_ordered' => 5, 'unit_price' => 30_000]],
        ]);
        app(PurchaseService::class)->receive($po, today()->toDateString(), [
            $po->items()->first()->id => ['qty_received' => 5, 'qty_rejected' => 0],
        ]);

        $this->from(route('purchase-orders.show', $po))
            ->post(route('purchase-orders.pay', $po), [
                'payment_date' => today()->toDateString(),
                'account_id' => $bank->id,
                'amount' => 150_000,
                'notes' => 'Bayar dengan bukti transfer',
                'proof' => UploadedFile::fake()->image('bukti-supplier.png', 300, 200),
            ])->assertRedirect(route('purchase-orders.show', $po));

        $payment = $po->fresh()->payments()->firstOrFail();
        $this->assertStringStartsWith('payment-proofs/suppliers/', (string) $payment->proof_path);
        Storage::disk('public')->assertExists($payment->proof_path);
        $this->assertTrue(
            AuditLog::where('action', 'upload_proof')
                ->where('auditable_id', $payment->id)
                ->exists()
        );
    }

    public function test_r3_payables_search_and_supplier_filter_covers_both_po_and_opening_balance(): void
    {
        Storage::fake('public');
        $this->seed(FullYear2026Seeder::class);

        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);

        $supSinar = Supplier::where('code', 'SUP-001')->firstOrFail();
        $supKabel = Supplier::where('code', 'SUP-002')->firstOrFail();

        // Tanpa filter: kedua supplier (PO + Utang Awal) tampil
        $this->get(route('reports.payables'))
            ->assertOk()
            ->assertSee($supSinar->name)
            ->assertSee($supKabel->name)
            ->assertSee('INV-OLD-2026-101')
            ->assertSee('INV-OLD-2026-108');

        // Filter dropdown supplier_id = SUP-001 -> hanya SUP-001 (baik PO #4 maupun Utang Awal INV-OLD-2026-101)
        $resSup = $this->get(route('reports.payables', ['supplier_id' => $supSinar->id]));
        $resSup->assertOk()
            ->assertSee('INV-OLD-2026-101')
            ->assertDontSee('INV-OLD-2026-108');

        // Total terfilter harus lebih kecil dari total keseluruhan
        $this->assertLessThan(
            $resSup->viewData('unfilteredOutstanding'),
            $resSup->viewData('totalOutstanding')
        );

        // Pencarian teks nomor nota lama Utang Awal (INV-OLD-2026-108)
        $this->get(route('reports.payables', ['q' => 'INV-OLD-2026-108']))
            ->assertOk()
            ->assertSee('INV-OLD-2026-108')
            ->assertDontSee('INV-OLD-2026-101');

        // Pencarian teks nama supplier (Kabel Nusantara)
        $this->get(route('reports.payables', ['q' => 'Kabel Nusantara']))
            ->assertOk()
            ->assertSee('INV-OLD-2026-108')
            ->assertDontSee('INV-OLD-2026-101');
    }

    public function test_r5_inventory_views_remove_all_fifo_labels(): void
    {
        Storage::fake('public');
        $this->seed(FullYear2026Seeder::class);

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $nonCable = Product::where('sku', 'LMP-LED-12W')->firstOrFail();
        $cable = Product::where('sku', 'KBL-NYM-2X15')->firstOrFail();

        // Daftar produk memakai tombol & modal "Detail Batch" + kolom "Harga Beli Batch" tanpa label FIFO / Unit Cost
        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Detail Batch (')
            ->assertSee('Harga Beli Batch')
            ->assertDontSee('Unit Cost')
            ->assertDontSee('FIFO');

        // Detail produk non-kabel memakai "Detail Batch" & "Harga Beli Batch" tanpa label FIFO
        $this->get(route('products.show', $nonCable))
            ->assertOk()
            ->assertSee('Detail Batch')
            ->assertSee('Harga Beli Batch')
            ->assertDontSee('Unit Cost')
            ->assertDontSee('FIFO');

        // Detail produk kabel memakai "Detail Batch · Daftar Rol Fisik" & "Harga Beli Batch" tanpa label FIFO
        $this->get(route('products.show', $cable))
            ->assertOk()
            ->assertSee('Detail Batch · Daftar Rol Fisik')
            ->assertSee('Harga Beli Batch')
            ->assertDontSee('Unit Cost')
            ->assertDontSee('FIFO');
    }

    public function test_r6_pos_page_hides_daily_revenue_total_from_view_and_html(): void
    {
        Storage::fake('public');
        $this->seed(FullYear2026Seeder::class);

        $cashier = User::where('role', 'cashier')->firstOrFail();
        $this->actingAs($cashier);

        $res = $this->get(route('pos.index'));
        $res->assertOk()
            ->assertSee('Transaksi Hari Ini')
            ->assertViewHas('todayCount')
            ->assertViewMissing('todayTotal')
            ->assertDontSee('Hari ini ·');
    }

    public function test_r8_r9_r10_opening_balance_footer_hides_receivable_ui_and_piutang_coa_is_zero_with_balanced_books(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->actingAs($owner);

        // Mode Draft (sebelum seed transaksi): tab Piutang Awal disembunyikan & footer Total Persediaan Awal tersedia
        $this->get(route('opening-balances.index'))
            ->assertOk()
            ->assertSee('Total Keseluruhan Nilai Persediaan Awal')
            ->assertSee('3. Utang Usaha Awal')
            ->assertDontSee('Tambah Piutang Awal')
            ->assertDontSee('Piutang Usaha Awal (Tagihan ke Pelanggan)');

        // Seed skenario demo baru (cutoff 30 Nov 2026, transaksi 1–13 Des 2026)
        Storage::fake('public');
        $this->seed(FullYear2026Seeder::class);
        $this->actingAs($owner);

        // Mode Arsip Terkunci: tampil footer total persediaan awal, tidak ada tabel/KPI Piutang Awal
        $this->get(route('opening-balances.index'))
            ->assertOk()
            ->assertSee('Total Keseluruhan Nilai Persediaan Awal')
            ->assertSee('OB-202611-0001')
            ->assertDontSee('Daftar Piutang Usaha Awal');

        // R10: COA 1-1400 Piutang Usaha tetap ada di tabel accounts, namun saldo = Rp 0 di Neraca, Buku Besar & Neraca Saldo
        $piutang = Account::where('code', Accounts::PIUTANG_USAHA)->firstOrFail();
        $this->assertEqualsWithDelta(0.0, $piutang->balance(), 0.001);

        $reports = app(ReportService::class);
        $resLedger = $this->get(route('reports.ledger', [
            'period_mode' => 'monthly',
            'month' => 12,
            'year' => 2026,
            'account_id' => $piutang->id,
        ]))->assertOk();
        $this->assertEqualsWithDelta(0.0, (float) $resLedger->viewData('opening'), 0.001);
        $this->assertEqualsWithDelta(0.0, (float) $resLedger->viewData('closing'), 0.001);

        $tb = $reports->trialBalance('2026-12-31');
        $this->assertTrue($tb['balanced']);
        $tbPiutang = $tb['rows']->first(fn ($r) => $r->account->code === Accounts::PIUTANG_USAHA);
        $this->assertNull($tbPiutang, 'Akun Piutang Usaha bersaldo 0 tidak boleh punya saldo di Neraca Saldo');

        $bs = $reports->balanceSheet('2026-12-31', 'monthly');
        $this->assertTrue($bs['balanced']);
        $this->assertEqualsWithDelta($bs['total_assets'], $bs['total_liabilities'] + $bs['total_equity'], 0.001);

        // Rekonsiliasi Persediaan (1-1300 vs total stockValue() Moving Average) & sinkronisasi stok fisik batch
        $invLedger = Account::where('code', Accounts::PERSEDIAAN)->firstOrFail()->balance();
        $stockValueTotal = round(Product::all()->sum(fn (Product $p) => $p->stockValue()), 2);
        $this->assertEqualsWithDelta($invLedger, $stockValueTotal, 0.001);

        $totalProductStock = (int) round((float) Product::sum('current_stock'));
        $totalActiveBatchQty = (int) ProductBatch::where('status', 'active')
            ->where('remaining_qty', '>', 0)
            ->sum('remaining_qty');
        $this->assertEquals($totalProductStock, $totalActiveBatchQty);

        $apLedger = Account::where('code', Accounts::UTANG_USAHA)->firstOrFail()->balance();
        $poOpen = PurchaseOrder::with(PurchaseOrder::SUMMARY_RELATIONS)
            ->where('status', '!=', 'cancelled')
            ->get()
            ->sum(fn (PurchaseOrder $po) => max(0, $po->outstandingAmount()));
        $obOpen = \App\Models\OpeningBalanceItem::where('status', 'locked')
            ->where('item_type', 'payable')
            ->get()
            ->sum(fn ($i) => $i->remainingAmount());
        $this->assertEqualsWithDelta($apLedger, $poOpen + $obOpen, 0.001);
    }

    public function test_buy_higher_price_then_sell_one_unit_cuts_oldest_batch_physically_and_posts_moving_average_cogs(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $cashier = User::where('role', 'cashier')->firstOrFail();
        $this->actingAs($owner);

        $u = Unit::pluck('id', 'code');
        $product = app(ProductService::class)->create([
            'sku' => 'AVG-SIM-01',
            'name' => 'Stop Kontak Simulasi Moving Average',
            'base_unit_id' => $u['PCS'],
            'base_selling_price' => 30_000,
        ]);
        $pcs = $product->baseProductUnit();
        $purchases = app(PurchaseService::class);

        // Beli batch 1: 10 pcs @ Rp 10.000
        $po1 = $purchases->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => '2026-12-01',
            'items' => [['product_unit_id' => $pcs->id, 'qty_ordered' => 10, 'unit_price' => 10_000]],
        ]);
        $purchases->receive($po1, '2026-12-01', [$po1->items()->first()->id => ['qty_received' => 10, 'qty_rejected' => 0]]);

        // Beli batch 2 dengan harga baru lebih tinggi: 10 pcs @ Rp 16.000 -> Moving Average baru = Rp 13.000
        $po2 = $purchases->createOrder([
            'supplier_id' => Supplier::firstOrFail()->id,
            'order_date' => '2026-12-05',
            'items' => [['product_unit_id' => $pcs->id, 'qty_ordered' => 10, 'unit_price' => 16_000]],
        ]);
        $purchases->receive($po2, '2026-12-05', [$po2->items()->first()->id => ['qty_received' => 10, 'qty_rejected' => 0]]);

        [$batchOldest, $batchNewest] = ProductBatch::where('product_id', $product->id)
            ->orderBy('received_date')
            ->orderBy('id')
            ->get();

        $this->assertEqualsWithDelta(13_000, (float) $product->fresh()->current_hpp, 0.0001);

        // Jual 1 unit di POS -> fisik wajib memotong batch tertua, namun HPP & Persediaan memakai Moving Average baru (Rp 13.000)
        $this->actingAs($cashier);
        $sale = app(SalesService::class)->checkout([['product_unit_id' => $pcs->id, 'qty' => 1]], 'cash', 50_000);

        $this->assertEquals(9, $batchOldest->fresh()->remaining_qty, 'Stok fisik wajib memotong batch tertua');
        $this->assertEquals(10, $batchNewest->fresh()->remaining_qty, 'Batch baru tidak boleh terpotong lebih dulu');
        $this->assertEqualsWithDelta(13_000, (float) $sale->items()->firstOrFail()->hpp_at_sale, 0.0001);
        $this->assertEqualsWithDelta(13_000, Account::where('code', Accounts::HPP)->firstOrFail()->balance(), 0.001);
        $this->assertEqualsWithDelta(247_000, Account::where('code', Accounts::PERSEDIAAN)->firstOrFail()->balance(), 0.001);
        $this->assertEqualsWithDelta(247_000, $product->fresh()->stockValue(), 0.001);
        $this->assertTrue(app(ReportService::class)->balanceSheet('2026-12-31', 'monthly')['balanced']);
    }
}
