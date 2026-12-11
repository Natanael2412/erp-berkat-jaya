<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\OpeningBalanceItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Unit;
use App\Models\User;
use App\Services\JournalService;
use App\Services\OpeningBalanceService;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\SalesService;
use App\Support\Accounts;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder skenario demo padat & realistis pasca-revisi bimbingan (R8 & R10):
 *  - Cutoff Saldo Awal: 30 November 2026 (OB-202611-0001, status locked):
 *      * Kas & Bank, 6 produk Persediaan Awal (batch awal), 2 nota Utang Usaha Awal.
 *      * Tanpa Piutang Awal (COA 1-1400 Piutang Usaha = Rp 0).
 *  - Operasional padat 1 – 13 Desember 2026:
 *      * 4 PO & 4 GR (2-Tier UoM Convert-on-Receive dengan variasi harga beli)
 *      * 4 Retur Pembelian: debt_cut, refund, replacement selesai, dan 1 pending_replacement aktif (karantina)
 *      * 4 Pembayaran Supplier (lunas & parsial + bukti PNG dummy) + 2 cicilan Utang Saldo Awal
 *      * 3 Write-Off Stok: 2 non-kabel Auto-FIFO & 1 kabel rol fisik (written_off)
 *      * 28 Transaksi POS (cash, transfer, qris, satuan dasar & grosir, lintas batch) termasuk 2 Void
 *      * Bukti transfer/QRIS PNG dummy untuk mayoritas TF/QRIS + 3 transaksi TF/QRIS tgl 13 Des sengaja tanpa bukti
 *      * 5 Jurnal Umum bertemplate (expense, transfer, drawing)
 *      * Audit logs realistis lintas aktor (owner, admin, cashier)
 */
class FullYear2026Seeder extends Seeder
{
    public function run(
        ProductService $products,
        OpeningBalanceService $openingBalances,
        PurchaseService $purchases,
        SalesService $sales,
        JournalService $journal,
    ): void {
        if (Product::exists()) {
            $this->command?->warn('Produk sudah ada, FullYear2026Seeder dilewati.');

            return;
        }

        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $cashier = User::where('role', 'cashier')->firstOrFail();

        $u = Unit::pluck('id', 'code');
        $kasAcc = Account::where('code', Accounts::KAS)->firstOrFail();
        $bankAcc = Account::where('code', Accounts::BANK)->firstOrFail();
        $expenseAcc = Account::where('code', Accounts::BEBAN_OPERASIONAL)->firstOrFail();
        $priveAcc = Account::where('code', Accounts::PRIVE)->firstOrFail();

        $supSinar = Supplier::where('code', 'SUP-001')->firstOrFail();
        $supKabel = Supplier::where('code', 'SUP-002')->firstOrFail();
        $supPhilips = Supplier::firstOrCreate(['code' => 'SUP-003'], [
            'name' => 'PT Philips Lighting Indonesia',
            'phone' => '021-8899003',
            'address' => 'Pulogadung, Jakarta Timur',
        ]);
        $supBroco = Supplier::firstOrCreate(['code' => 'SUP-004'], [
            'name' => 'PT Broco & Schneider Distributor',
            'phone' => '021-6623344',
            'address' => 'Mangga Dua, Jakarta Barat',
        ]);

        try {
            // =========================================================================
            // 1. MASTER PRODUK (8 Produk Listrik, 2-Tier UoM dengan is_default_purchase)
            // =========================================================================
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00'));

            $kblNym215 = $products->create([
                'sku' => 'KBL-NYM-2X15',
                'name' => 'Kabel NYM 2x1.5mm Eterna',
                'base_unit_id' => $u['M'],
                'min_stock' => 50,
                'base_selling_price' => 7500,
                'units' => [[
                    'unit_id' => $u['ROLL'],
                    'conversion_factor' => 50,
                    'selling_price' => 350000,
                    'is_default_purchase' => true,
                ]],
            ]);

            $kblNym325 = $products->create([
                'sku' => 'KBL-NYM-3X25',
                'name' => 'Kabel NYM 3x2.5mm Supreme',
                'base_unit_id' => $u['M'],
                'min_stock' => 50,
                'base_selling_price' => 11500,
                'units' => [[
                    'unit_id' => $u['ROLL'],
                    'conversion_factor' => 50,
                    'selling_price' => 550000,
                    'is_default_purchase' => true,
                ]],
            ]);

            $lmp12w = $products->create([
                'sku' => 'LMP-LED-12W',
                'name' => 'Lampu LED Philips 12W Putih',
                'base_unit_id' => $u['PCS'],
                'min_stock' => 24,
                'base_selling_price' => 42000,
                'units' => [[
                    'unit_id' => $u['DUS'],
                    'conversion_factor' => 24,
                    'selling_price' => 960000,
                    'is_default_purchase' => true,
                ]],
            ]);

            $lmp18w = $products->create([
                'sku' => 'LMP-LED-18W',
                'name' => 'Lampu LED Hannochs 18W',
                'base_unit_id' => $u['PCS'],
                'min_stock' => 12,
                'base_selling_price' => 55000,
                'units' => [[
                    'unit_id' => $u['DUS'],
                    'conversion_factor' => 12,
                    'selling_price' => 624000,
                    'is_default_purchase' => true,
                ]],
            ]);

            $sklBroco = $products->create([
                'sku' => 'SKL-BRC-01',
                'name' => 'Saklar Tunggal Broco New Gee',
                'base_unit_id' => $u['PCS'],
                'min_stock' => 15,
                'base_selling_price' => 18000,
                'units' => [[
                    'unit_id' => $u['BOX'],
                    'conversion_factor' => 10,
                    'selling_price' => 165000,
                    'is_default_purchase' => true,
                ]],
            ]);

            $stkBroco = $products->create([
                'sku' => 'STK-BRC-01',
                'name' => 'Stop Kontak Arde Broco',
                'base_unit_id' => $u['PCS'],
                'min_stock' => 15,
                'base_selling_price' => 21000,
                'units' => [[
                    'unit_id' => $u['BOX'],
                    'conversion_factor' => 10,
                    'selling_price' => 195000,
                    'is_default_purchase' => true,
                ]],
            ]);

            $mcb6a = $products->create([
                'sku' => 'MCB-SCH-6A',
                'name' => 'MCB Schneider Domae 6A',
                'base_unit_id' => $u['PCS'],
                'min_stock' => 12,
                'base_selling_price' => 65000,
                'units' => [[
                    'unit_id' => $u['BOX'],
                    'conversion_factor' => 12,
                    'selling_price' => 744000,
                    'is_default_purchase' => true,
                ]],
            ]);

            $mcb10a = $products->create([
                'sku' => 'MCB-SCH-10A',
                'name' => 'MCB Schneider Domae 10A',
                'base_unit_id' => $u['PCS'],
                'min_stock' => 10,
                'base_selling_price' => 68000,
                'units' => [[
                    'unit_id' => $u['BOX'],
                    'conversion_factor' => 12,
                    'selling_price' => 780000,
                    'is_default_purchase' => true,
                ]],
            ]);

            // =========================================================================
            // 2. SALDO AWAL CUT-OFF 30 NOVEMBER 2026 (OB-202611-0001, TANPA PIUTANG)
            // =========================================================================
            Carbon::setTestNow(Carbon::parse('2026-11-30 17:00:00'));

            $openingBalances->lockOpeningBalance('2026-11-30', [
                'assets' => [
                    ['account_id' => $kasAcc->id, 'amount' => 18_000_000, 'notes' => 'Saldo kas fisik toko per 30 Nov 2026'],
                    ['account_id' => $bankAcc->id, 'amount' => 95_000_000, 'notes' => 'Saldo rekening BCA operasional per 30 Nov 2026'],
                ],
                'inventories' => [
                    ['product_id' => $kblNym215->id, 'qty' => 100, 'unit_cost' => 5200, 'notes' => '2 rol awal @ 50m'],
                    ['product_id' => $kblNym325->id, 'qty' => 100, 'unit_cost' => 8200, 'notes' => '2 rol awal @ 50m'],
                    ['product_id' => $lmp12w->id, 'qty' => 48, 'unit_cost' => 28000, 'notes' => 'Stok awal 2 dus (48 pcs)'],
                    ['product_id' => $lmp18w->id, 'qty' => 24, 'unit_cost' => 38000, 'notes' => 'Stok awal 2 dus (24 pcs)'],
                    ['product_id' => $sklBroco->id, 'qty' => 40, 'unit_cost' => 11000, 'notes' => 'Stok awal 4 box (40 pcs)'],
                    ['product_id' => $mcb6a->id, 'qty' => 24, 'unit_cost' => 44000, 'notes' => 'Stok awal 2 box (24 pcs)'],
                ],
                'payables' => [
                    [
                        'supplier_id' => $supSinar->id,
                        'reference_number' => 'INV-OLD-2026-101',
                        'due_date' => '2026-12-18',
                        'amount' => 4_500_000,
                        'notes' => 'Sisa tagihan nota lama November 2026',
                    ],
                    [
                        'supplier_id' => $supKabel->id,
                        'reference_number' => 'INV-OLD-2026-108',
                        'due_date' => '2026-12-22',
                        'amount' => 3_200_000,
                        'notes' => 'Sisa tagihan kabel rol nota lama',
                    ],
                ],
                'receivables' => [], // R10: COA 1-1400 Piutang Usaha wajib Rp 0
            ]);

            $obPayables = OpeningBalanceItem::where('item_type', 'payable')->orderBy('id')->get();
            $obPayableSinar = $obPayables[0];
            $obPayableKabel = $obPayables[1];

            $unitOf = fn (Product $p, string $code) => $p->units()->where('unit_id', $u[$code])->firstOrFail();

            // Helper untuk attach bukti pembayaran dummy pada Sale (TF/QRIS) + audit log
            $attachSaleProof = function (Sale $sale, User $uploader, Carbon $uploadedAt) {
                $filename = "payment-proofs/sales/{$sale->invoice_number}.png";
                $png = $this->makeDummyProofPng(
                    strtoupper($sale->payment_method) . ' RECEIPT',
                    $sale->invoice_number,
                    $sale->payment_reference ?? '-',
                    $sale->sale_date->format('d/m/Y H:i'),
                    'Rp ' . number_format((float) $sale->total(), 0, ',', '.'),
                );
                Storage::disk('public')->put($filename, $png);

                $prevTime = Carbon::now();
                Carbon::setTestNow($uploadedAt);
                Auth::login($uploader);

                AuditLog::withoutAuditing(function () use ($sale, $filename, $uploader, $uploadedAt) {
                    $sale->forceFill([
                        'payment_proof' => $filename,
                        'payment_proof_uploaded_by' => $uploader->id,
                        'payment_proof_uploaded_at' => $uploadedAt,
                        'updated_by' => $uploader->id,
                    ])->save();
                });

                AuditLog::record(
                    'upload_proof',
                    $sale,
                    "Upload bukti {$sale->paymentLabel()} untuk {$sale->invoice_number}",
                    ['payment_proof' => null],
                    ['payment_proof' => $filename, 'payment_method' => $sale->payment_method],
                    $uploader->id,
                );

                Carbon::setTestNow($prevTime);
            };

            // Helper untuk membuat bukti transfer dummy pada SupplierPayment + audit log
            $paySupplierWithProof = function (
                PurchaseOrder $po,
                string $date,
                float $amount,
                Account $account,
                string $notes,
                User $actor,
            ) use ($purchases): SupplierPayment {
                $slug = strtolower(str_replace(['/', ' '], '-', $po->po_number)) . '-' . str_replace('-', '', $date);
                $proofPath = "payment-proofs/suppliers/bukti-{$slug}.png";
                $png = $this->makeDummyProofPng(
                    'TRANSFER SUPPLIER',
                    $po->po_number,
                    $po->supplier->code ?? 'SUP',
                    Carbon::parse($date)->format('d/m/Y'),
                    'Rp ' . number_format($amount, 0, ',', '.'),
                );
                Storage::disk('public')->put($proofPath, $png);

                Auth::login($actor);
                $payment = $purchases->pay($po->fresh(), $date, $amount, $account->id, $notes, $proofPath);

                AuditLog::record(
                    'upload_proof',
                    $payment,
                    "Upload bukti pembayaran supplier untuk {$po->po_number}",
                    ['proof_path' => null],
                    ['proof_path' => $proofPath, 'amount' => $amount],
                    $actor->id,
                );

                return $payment;
            };

            // =========================================================================
            // 3. HARI 1 — 1 DESEMBER 2026: PO #1 + GR #1 + 2 Penjualan POS
            // =========================================================================
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-01 08:30:00'));
            $po1 = $purchases->createOrder([
                'supplier_id' => $supPhilips->id,
                'order_date' => '2026-12-01',
                'notes' => 'Restok Lampu LED Philips & Hannochs awal Desember',
                'items' => [
                    ['product_unit_id' => $unitOf($lmp12w, 'DUS')->id, 'qty_ordered' => 4, 'unit_price' => 720000], // 96 pcs @ 30.000
                    ['product_unit_id' => $unitOf($lmp18w, 'DUS')->id, 'qty_ordered' => 4, 'unit_price' => 480000], // 48 pcs @ 40.000
                ],
            ]);
            $po1Items = $po1->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-01 10:15:00'));
            $gr1 = $purchases->receive($po1, '2026-12-01', [
                $po1Items[$unitOf($lmp12w, 'DUS')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $po1Items[$unitOf($lmp18w, 'DUS')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #1');

            // POS #1 (Transfer - lintas batch OB 48 @ 28.000 + PO#1 8 @ 30.000)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-01 11:30:00'));
            $sale01 = $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 56],
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 6],
            ], 'transfer', 0, 'TRF-BCA-20261201-01');
            $attachSaleProof($sale01, $admin, Carbon::parse('2026-12-01 17:10:00'));

            // POS #2 (Cash)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-01 15:20:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 8],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 4],
            ], 'cash', 500_000);

            // =========================================================================
            // 4. HARI 2 — 2 DESEMBER 2026: Retur #1 (debt_cut) + Jurnal Expense + 2 POS
            // =========================================================================
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-02 09:30:00'));
            $purchases->returnGoods(
                $po1,
                '2026-12-02',
                [$po1Items[$unitOf($lmp12w, 'DUS')->id]->id => 6],
                '6 pcs bohlam redup saat tes QC, potong utang PO',
                [],
                'debt_cut',
                null,
                $gr1->id,
                [$po1Items[$unitOf($lmp12w, 'DUS')->id]->id => $unitOf($lmp12w, 'PCS')->id],
            );

            // POS #3 (QRIS)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-02 11:00:00'));
            $sale03 = $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym325, 'M')->id, 'qty' => 20],
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 12],
            ], 'qris', 0, 'QRIS-20261202-01');
            $attachSaleProof($sale03, $admin, Carbon::parse('2026-12-02 17:00:00'));

            // POS #4 (Cash)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-02 14:40:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 6],
            ], 'cash', 400_000);

            // Template Journal #1: Beban Listrik & Air
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-02 16:30:00'));
            $journal->postTemplate('expense', '2026-12-02', 'Beban listrik & air ruko Desember 2026', 950_000, $expenseAcc, $kasAcc);

            // =========================================================================
            // 5. HARI 3 — 3 DESEMBER 2026: Bayar PO #1 Lunas + POS #5 + POS #6 (VOID #1)
            // =========================================================================
            Carbon::setTestNow(Carbon::parse('2026-12-03 09:45:00'));
            $po1Out = $po1->fresh()->load(PurchaseOrder::SUMMARY_RELATIONS)->outstandingAmount();
            $paySupplierWithProof($po1, '2026-12-03', $po1Out, $bankAcc, 'Pelunasan PO #1 Philips', $owner);

            // POS #5 (Transfer - satuan grosir Dus & Roll)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-03 11:20:00'));
            $sale05 = $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'DUS')->id, 'qty' => 1],
                ['product_unit_id' => $unitOf($kblNym215, 'ROLL')->id, 'qty' => 1],
            ], 'transfer', 0, 'TRF-MDR-20261203-01');
            $attachSaleProof($sale05, $owner, Carbon::parse('2026-12-03 17:05:00'));

            // POS #6 -> VOID #1 oleh Owner
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-03 14:15:00'));
            $saleVoid1 = $sales->checkout([
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 4],
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 5],
            ], 'cash', 400_000);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-03 14:50:00'));
            $sales->void($saleVoid1, 'Pelanggan salah spesifikasi ampere MCB, nota dibatalkan');

            // =========================================================================
            // 6. HARI 4 — 4 DESEMBER 2026: PO #2 + GR #2 + Update Harga + Write-Off #1 + 2 POS
            // =========================================================================
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-04 08:45:00'));
            $po2 = $purchases->createOrder([
                'supplier_id' => $supBroco->id,
                'order_date' => '2026-12-04',
                'notes' => 'Restok aksesoris Broco & MCB Schneider',
                'items' => [
                    ['product_unit_id' => $unitOf($sklBroco, 'BOX')->id, 'qty_ordered' => 6, 'unit_price' => 120000], // 60 pcs @ 12.000
                    ['product_unit_id' => $unitOf($stkBroco, 'BOX')->id, 'qty_ordered' => 6, 'unit_price' => 140000], // 60 pcs @ 14.000
                    ['product_unit_id' => $unitOf($mcb6a, 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 552000],    // 48 pcs @ 46.000
                    ['product_unit_id' => $unitOf($mcb10a, 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 576000],   // 48 pcs @ 48.000
                ],
            ]);
            $po2Items = $po2->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-04 10:30:00'));
            $gr2 = $purchases->receive($po2, '2026-12-04', [
                $po2Items[$unitOf($sklBroco, 'BOX')->id]->id => ['qty_received' => 6, 'qty_rejected' => 0],
                $po2Items[$unitOf($stkBroco, 'BOX')->id]->id => ['qty_received' => 6, 'qty_rejected' => 0],
                $po2Items[$unitOf($mcb6a, 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $po2Items[$unitOf($mcb10a, 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #2 Broco & Schneider');

            // Penyesuaian harga jual Stop Kontak Broco (menghasilkan audit log price_changed)
            Carbon::setTestNow(Carbon::parse('2026-12-04 11:00:00'));
            $products->update($stkBroco->fresh(), [
                'sku' => 'STK-BRC-01',
                'name' => 'Stop Kontak Arde Broco',
                'min_stock' => 15,
                'is_active' => true,
                'base_selling_price' => 22000,
                'units' => [[
                    'unit_id' => $u['BOX'],
                    'conversion_factor' => 10,
                    'selling_price' => 205000,
                    'is_default_purchase' => true,
                ]],
            ]);

            // Write-Off #1 (Non-Kabel Auto-FIFO): 3 pcs lampu pecah
            Carbon::setTestNow(Carbon::parse('2026-12-04 13:15:00'));
            $products->writeOffProductFifo($lmp12w, 3, '3 pcs lampu LED pecah saat penataan rak display', '2026-12-04');

            // POS #7 (QRIS - grosir 1 Dus LMP18W)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-04 14:20:00'));
            $sale07 = $sales->checkout([
                ['product_unit_id' => $unitOf($lmp18w, 'DUS')->id, 'qty' => 1],
                ['product_unit_id' => $unitOf($sklBroco, 'BOX')->id, 'qty' => 1],
            ], 'qris', 0, 'QRIS-20261204-01');
            $attachSaleProof($sale07, $admin, Carbon::parse('2026-12-04 17:15:00'));

            // POS #8 (Cash)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-04 16:05:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 4],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 2],
            ], 'cash', 350_000);

            // =========================================================================
            // 7. HARI 5 — 5 DESEMBER 2026: Bayar PO #2 Lunas + Cicil Utang Awal #1 + Transfer Kas->Bank + 2 POS
            // =========================================================================
            Carbon::setTestNow(Carbon::parse('2026-12-05 09:15:00'));
            $po2Out = $po2->fresh()->load(PurchaseOrder::SUMMARY_RELATIONS)->outstandingAmount();
            $paySupplierWithProof($po2, '2026-12-05', $po2Out, $bankAcc, 'Pelunasan PO #2 Broco & Schneider', $owner);

            // Pelunasan Cicilan #1 Utang Saldo Awal (SUP-001: 2.5jt dari 4.5jt, sisa 2jt)
            Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00'));
            $openingBalances->settleItem($obPayableSinar, '2026-12-05', $bankAcc->id, 2_500_000, 'Cicilan 1 utang nota lama PT Sinar Listrik');

            // POS #9 (Transfer - grosir 1 Roll KBL-3X25)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-05 11:45:00'));
            $sale09 = $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym325, 'ROLL')->id, 'qty' => 1],
                ['product_unit_id' => $unitOf($stkBroco, 'PCS')->id, 'qty' => 8],
                ['product_unit_id' => $unitOf($mcb10a, 'PCS')->id, 'qty' => 4],
            ], 'transfer', 0, 'TRF-BCA-20261205-01');
            $attachSaleProof($sale09, $admin, Carbon::parse('2026-12-05 17:00:00'));

            // POS #10 (Cash)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-05 15:10:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 8],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 8],
            ], 'cash', 900_000);

            // Template Journal #2: Transfer Setoran Tunai Kas -> Bank
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-05 16:40:00'));
            $journal->postTemplate('transfer', '2026-12-05', 'Setoran tunai hasil penjualan dari Kas ke Bank BCA', 4_000_000, $bankAcc, $kasAcc);

            // =========================================================================
            // 8. HARI 6 — 6 DESEMBER 2026: Retur #2 (refund) + Retur #3 (replacement) + 2 POS (potong kabel 42m)
            // =========================================================================
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-06 09:30:00'));
            $purchases->returnGoods(
                $po2,
                '2026-12-06',
                [$po2Items[$unitOf($sklBroco, 'BOX')->id]->id => 1],
                '1 box saklar retak, supplier transfer refund ke rekening Bank',
                [],
                'refund',
                $bankAcc->id,
                $gr2->id,
                [$po2Items[$unitOf($sklBroco, 'BOX')->id]->id => $unitOf($sklBroco, 'BOX')->id],
            );

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-06 10:30:00'));
            $retRepDone = $purchases->returnGoods(
                $po2,
                '2026-12-06',
                [$po2Items[$unitOf($stkBroco, 'BOX')->id]->id => 5],
                '5 pcs stop kontak klem longgar, tukar barang 1:1',
                [],
                'replacement',
                null,
                $gr2->id,
                [$po2Items[$unitOf($stkBroco, 'BOX')->id]->id => $unitOf($stkBroco, 'PCS')->id],
            );

            // POS #11 (QRIS — potong 42m dari 1 rol KBL-NYM-2X15 menyisakan 8m untuk demo Write-Off kabel!)
            $rollToCut = ProductBatch::where('product_id', $kblNym215->id)
                ->where('status', 'active')
                ->where('remaining_qty', 50)
                ->orderBy('received_date')
                ->orderBy('id')
                ->firstOrFail();

            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-06 12:15:00'));
            $sale11 = $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym215, 'M')->id, 'product_batch_id' => $rollToCut->id, 'qty' => 42],
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 5],
            ], 'qris', 0, 'QRIS-20261206-01');
            $attachSaleProof($sale11, $admin, Carbon::parse('2026-12-06 17:10:00'));

            // POS #12 (Cash)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-06 15:40:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 8],
            ], 'cash', 150_000);

            // =========================================================================
            // 9. HARI 7 — 7 DESEMBER 2026: PO #3 + GR #3 (Kabel) + Jurnal Expense + 2 POS
            // =========================================================================
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-07 08:30:00'));
            $po3 = $purchases->createOrder([
                'supplier_id' => $supKabel->id,
                'order_date' => '2026-12-07',
                'notes' => 'Restok kabel NYM Eterna & Supreme batch harga baru',
                'items' => [
                    ['product_unit_id' => $unitOf($kblNym215, 'ROLL')->id, 'qty_ordered' => 4, 'unit_price' => 275000], // 200m @ 5.500
                    ['product_unit_id' => $unitOf($kblNym325, 'ROLL')->id, 'qty_ordered' => 4, 'unit_price' => 425000], // 200m @ 8.500
                ],
            ]);
            $po3Items = $po3->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00'));
            $purchases->receive($po3, '2026-12-07', [
                $po3Items[$unitOf($kblNym215, 'ROLL')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $po3Items[$unitOf($kblNym325, 'ROLL')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #3 Kabel Nusantara');

            // POS #13 (Transfer - grosir 1 Box MCB6A & 1 Box STK)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-07 11:50:00'));
            $sale13 = $sales->checkout([
                ['product_unit_id' => $unitOf($mcb6a, 'BOX')->id, 'qty' => 1],
                ['product_unit_id' => $unitOf($stkBroco, 'BOX')->id, 'qty' => 1],
            ], 'transfer', 0, 'TRF-BNI-20261207-01');
            $attachSaleProof($sale13, $owner, Carbon::parse('2026-12-07 17:00:00'));

            // POS #14 (Cash)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-07 14:30:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 10],
            ], 'cash', 450_000);

            // Template Journal #3: Beban Internet & ATK
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-07 16:30:00'));
            $journal->postTemplate('expense', '2026-12-07', 'Beban internet, ATK & perlengkapan packing Desember', 650_000, $expenseAcc, $kasAcc);

            // =========================================================================
            // 10. HARI 8 — 8 DESEMBER 2026: Konfirmasi Pengganti Retur #3 + Write-Off #2 + 2 POS (VOID #2)
            // =========================================================================
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-08 09:15:00'));
            $purchases->confirmReplacement($retRepDone, '2026-12-08');

            // Write-Off #2 (Non-Kabel Auto-FIFO): 2 pcs stop kontak retak
            Carbon::setTestNow(Carbon::parse('2026-12-08 10:30:00'));
            $products->writeOffProductFifo($stkBroco, 2, '2 pcs stop kontak casing retak saat bongkar muat', '2026-12-08');

            // POS #15 (QRIS)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-08 11:45:00'));
            $sale15 = $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym215, 'M')->id, 'qty' => 25],
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 4],
                ['product_unit_id' => $unitOf($mcb10a, 'PCS')->id, 'qty' => 6],
            ], 'qris', 0, 'QRIS-20261208-01');
            $attachSaleProof($sale15, $admin, Carbon::parse('2026-12-08 17:05:00'));

            // POS #16 -> VOID #2 oleh Owner
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-08 14:20:00'));
            $saleVoid2 = $sales->checkout([
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 10],
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 5],
            ], 'cash', 400_000);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-08 14:55:00'));
            $sales->void($saleVoid2, 'Pelanggan membatalkan pesanan proyek karena perubahan RAB');

            // =========================================================================
            // 11. HARI 9 — 9 DESEMBER 2026: Bayar Parsial PO #3 + Write-Off #3 (Kabel) + 2 POS
            // =========================================================================
            Carbon::setTestNow(Carbon::parse('2026-12-09 09:00:00'));
            $paySupplierWithProof($po3, '2026-12-09', 1_400_000, $bankAcc, 'Pembayaran DP 50% PO #3 Kabel Nusantara', $owner);

            // Write-Off #3 (Kabel Fisik): nolkan sisa 8m pada rol yang sudah terpotong -> status 'written_off'
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-09 10:15:00'));
            $products->writeOffBatch(
                $rollToCut->fresh(),
                null,
                'Sisa potongan ujung rol kabel 8m isolasi tergores tidak layak jual',
                '2026-12-09',
            );

            // POS #17 (Transfer)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-09 11:30:00'));
            $sale17 = $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym325, 'M')->id, 'qty' => 25],
                ['product_unit_id' => $unitOf($stkBroco, 'PCS')->id, 'qty' => 6],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 5],
            ], 'transfer', 0, 'TRF-BCA-20261209-01');
            $attachSaleProof($sale17, $admin, Carbon::parse('2026-12-09 17:10:00'));

            // POS #18 (Cash)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-09 15:25:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 6],
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 10],
            ], 'cash', 450_000);

            // =========================================================================
            // 12. HARI 10 — 10 DESEMBER 2026: PO #4 + GR #4 + Cicil Utang Awal #2 + Prive + 2 POS
            // =========================================================================
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-10 08:30:00'));
            $po4 = $purchases->createOrder([
                'supplier_id' => $supSinar->id,
                'order_date' => '2026-12-10',
                'notes' => 'Restok pertengahan Desember (layer HPP baru)',
                'items' => [
                    ['product_unit_id' => $unitOf($lmp12w, 'DUS')->id, 'qty_ordered' => 3, 'unit_price' => 744000],  // 72 pcs @ 31.000
                    ['product_unit_id' => $unitOf($mcb6a, 'BOX')->id, 'qty_ordered' => 3, 'unit_price' => 564000],   // 36 pcs @ 47.000
                    ['product_unit_id' => $unitOf($stkBroco, 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 145000], // 40 pcs @ 14.500
                ],
            ]);
            $po4Items = $po4->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
            $gr4 = $purchases->receive($po4, '2026-12-10', [
                $po4Items[$unitOf($lmp12w, 'DUS')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
                $po4Items[$unitOf($mcb6a, 'BOX')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
                $po4Items[$unitOf($stkBroco, 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #4 PT Sinar Listrik');

            // Pelunasan Cicilan #2 Utang Saldo Awal (SUP-002: 1.2jt dari 3.2jt, sisa 2jt)
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-10 11:00:00'));
            $openingBalances->settleItem($obPayableKabel, '2026-12-10', $bankAcc->id, 1_200_000, 'Cicilan 1 utang nota lama CV Kabel Nusantara');

            // POS #19 (QRIS - grosir 1 Roll KBL-2X15)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-10 12:30:00'));
            $sale19 = $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym215, 'ROLL')->id, 'qty' => 1],
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 6],
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 8],
            ], 'qris', 0, 'QRIS-20261210-01');
            $attachSaleProof($sale19, $admin, Carbon::parse('2026-12-10 17:15:00'));

            // POS #20 (Transfer - grosir 1 Box MCB10A)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-10 15:10:00'));
            $sale20 = $sales->checkout([
                ['product_unit_id' => $unitOf($mcb10a, 'BOX')->id, 'qty' => 1],
            ], 'transfer', 0, 'TRF-BCA-20261210-02');
            $attachSaleProof($sale20, $owner, Carbon::parse('2026-12-10 17:20:00'));

            // Template Journal #4: Prive Pemilik
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-10 16:45:00'));
            $journal->postTemplate('drawing', '2026-12-10', 'Prive / pengambilan pribadi pemilik pertengahan Desember', 1_500_000, $priveAcc, $bankAcc);

            // =========================================================================
            // 13. HARI 11 — 11 DESEMBER 2026: Bayar Parsial PO #4 + Retur #4 (pending_replacement) + 2 POS
            // =========================================================================
            Carbon::setTestNow(Carbon::parse('2026-12-11 09:15:00'));
            $paySupplierWithProof($po4, '2026-12-11', 2_000_000, $bankAcc, 'Pembayaran termin 1 PO #4 PT Sinar Listrik', $owner);

            // Retur #4: Tukar Barang 1:1 (DIBIARKAN pending_replacement agar karantina aktif = 4 pcs tampil di demo!)
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-11 10:30:00'));
            $purchases->returnGoods(
                $po4,
                '2026-12-11',
                [$po4Items[$unitOf($mcb6a, 'BOX')->id]->id => 4],
                '4 pcs MCB tuas macet, menunggu barang pengganti dari supplier',
                [],
                'replacement',
                null,
                $gr4->id,
                [$po4Items[$unitOf($mcb6a, 'BOX')->id]->id => $unitOf($mcb6a, 'PCS')->id],
            );

            // POS #21 (Transfer - grosir 1 Dus LMP12W lintas batch PO#1 & PO#4 + 1 Roll KBL-3X25)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-11 11:40:00'));
            $sale21 = $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'DUS')->id, 'qty' => 1],
                ['product_unit_id' => $unitOf($kblNym325, 'ROLL')->id, 'qty' => 1],
            ], 'transfer', 0, 'TRF-BRI-20261211-01');
            $attachSaleProof($sale21, $admin, Carbon::parse('2026-12-11 17:00:00'));

            // POS #22 (Cash)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-11 15:15:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($stkBroco, 'PCS')->id, 'qty' => 8],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 6],
            ], 'cash', 600_000);

            // =========================================================================
            // 14. HARI 12 — 12 DESEMBER 2026: 2 POS + Jurnal Expense #5
            // =========================================================================
            // POS #23 (QRIS)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-12 10:20:00'));
            $sale23 = $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym215, 'M')->id, 'qty' => 20],
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 8],
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 5],
            ], 'qris', 0, 'QRIS-20261212-01');
            $attachSaleProof($sale23, $admin, Carbon::parse('2026-12-12 17:05:00'));

            // POS #24 (Cash)
            Auth::login($cashier);
            Carbon::setTestNow(Carbon::parse('2026-12-12 14:45:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 6],
                ['product_unit_id' => $unitOf($stkBroco, 'PCS')->id, 'qty' => 6],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 4],
                ['product_unit_id' => $unitOf($mcb10a, 'PCS')->id, 'qty' => 4],
            ], 'cash', 800_000);

            // Template Journal #5: Beban Uang Makan & Lembur Staf
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-12 16:30:00'));
            $journal->postTemplate('expense', '2026-12-12', 'Beban uang makan & lembur staf gudang/kasir Desember', 1_200_000, $expenseAcc, $bankAcc);

            // =========================================================================
            // 15. HARI 13 — 13 DESEMBER 2026: 4 POS (3 TF/QRIS SENGAJA BELUM UPLOAD BUKTI!)
            // =========================================================================
            Auth::login($cashier);

            // POS #25 (Cash)
            Carbon::setTestNow(Carbon::parse('2026-12-13 09:30:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 10],
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 5],
            ], 'cash', 550_000);

            // POS #26 (Transfer — BELUM ADA BUKTI untuk demo rekonsiliasi closing R2!)
            Carbon::setTestNow(Carbon::parse('2026-12-13 11:15:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym215, 'M')->id, 'qty' => 15],
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 4],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 5],
            ], 'transfer', 0, 'TRF-BCA-20261213-01');

            // POS #27 (QRIS — BELUM ADA BUKTI untuk demo rekonsiliasi closing R2!)
            Carbon::setTestNow(Carbon::parse('2026-12-13 13:45:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym325, 'M')->id, 'qty' => 15],
                ['product_unit_id' => $unitOf($stkBroco, 'PCS')->id, 'qty' => 6],
                ['product_unit_id' => $unitOf($mcb10a, 'PCS')->id, 'qty' => 4],
            ], 'qris', 0, 'QRIS-20261213-02');

            // POS #28 (Transfer — BELUM ADA BUKTI untuk demo rekonsiliasi closing R2!)
            Carbon::setTestNow(Carbon::parse('2026-12-13 16:05:00'));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 6],
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 4],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 3],
            ], 'transfer', 0, 'TRF-MDR-20261213-03');

            $this->command?->info('FullYear2026Seeder (Cutoff 30 Nov 2026 + Transaksi Padat 1–13 Des 2026, Piutang Rp 0) berhasil dijalankan.');
        } finally {
            Carbon::setTestNow(null);
            Auth::logout();
        }
    }

    /**
     * Generate gambar PNG bukti pembayaran simulasi yang ringan & valid (via GD jika tersedia, fallback 1x1 PNG).
     */
    private function makeDummyProofPng(
        string $title,
        string $docNumber,
        string $reference,
        string $dateLabel,
        string $amountLabel,
    ): string {
        if (function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
            $img = imagecreatetruecolor(420, 260);
            $bg = imagecolorallocate($img, 248, 250, 252);
            $header = imagecolorallocate($img, 15, 118, 110);
            $white = imagecolorallocate($img, 255, 255, 255);
            $dark = imagecolorallocate($img, 30, 41, 59);
            $muted = imagecolorallocate($img, 100, 116, 139);
            $border = imagecolorallocate($img, 203, 213, 225);
            $badgeBg = imagecolorallocate($img, 209, 250, 229);
            $badgeTxt = imagecolorallocate($img, 6, 95, 70);

            imagefilledrectangle($img, 0, 0, 419, 259, $bg);
            imagerectangle($img, 0, 0, 419, 259, $border);
            imagefilledrectangle($img, 0, 0, 419, 54, $header);

            imagestring($img, 5, 20, 12, 'TOKO LISTRIK BERKAT JAYA', $white);
            imagestring($img, 3, 20, 32, $title . ' (SIMULASI)', $white);

            imagefilledrectangle($img, 20, 72, 135, 94, $badgeBg);
            imagestring($img, 3, 30, 76, 'BERHASIL', $badgeTxt);

            imagestring($img, 3, 20, 110, 'Dokumen  : ' . $docNumber, $dark);
            imagestring($img, 3, 20, 132, 'Ref      : ' . $reference, $dark);
            imagestring($img, 3, 20, 154, 'Tanggal  : ' . $dateLabel, $muted);

            imageline($img, 20, 184, 400, 184, $border);
            imagestring($img, 3, 20, 198, 'Nominal  :', $muted);
            imagestring($img, 5, 110, 195, $amountLabel, $header);
            imagestring($img, 2, 20, 232, 'Dokumen bukti simulasi ERP Berkat Jaya', $muted);

            ob_start();
            imagepng($img);
            $bytes = (string) ob_get_clean();
            imagedestroy($img);

            return $bytes;
        }

        // Fallback minimal valid 1x1 PNG
        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );
    }
}
