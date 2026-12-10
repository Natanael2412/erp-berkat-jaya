<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\OpeningBalanceItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Supplier;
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

/**
 * Seeder skenario demo ringkas, realistis, dan cepat untuk periode Oktober – Desember 2026:
 *  - Saldo Awal cut-off 30 September 2026 (via OpeningBalanceService::lockOpeningBalance)
 *    termasuk Kas, Bank, Persediaan Awal (batch FIFO), 1 Utang Awal, dan 1 Piutang Awal.
 *  - Transaksi operasional Okt, Nov, Des 2026:
 *      * PO 2-Tier UoM (Dus->Pcs, Box->Pcs, Roll->Meter) & Penerimaan Unified product_batches
 *      * Retur Pembelian 3 metode: debt_cut, refund, replacement (1 selesai + 1 pending_replacement)
 *      * Write-Off Kabel (1 rol sisa) & Write-Off Non-Kabel (Auto-FIFO)
 *      * POS Penjualan (Kabel & Non-Kabel Auto-FIFO, 7 hari terakhir + payment_reference) + 1 Void
 *      * Pelunasan sebagian Utang Awal & Piutang Awal
 *      * Jurnal Umum via Template Cepat (Beban, Transfer Kas-Bank, Prive)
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

        $realNow = Carbon::now();
        $today = $realNow->copy()->startOfDay();
        $clamp = fn (string $dateStr): Carbon => Carbon::parse($dateStr)->gt($today) ? $today->copy() : Carbon::parse($dateStr);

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
            // 1. MASTER PRODUK (2-Tier UoM dengan is_default_purchase, stok awal 0)
            // =========================================================================
            Auth::login($owner);
            $cutoff = $clamp('2026-09-30');
            Carbon::setTestNow($cutoff->copy()->setTime(8, 0));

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
                'base_selling_price' => 22000,
                'units' => [[
                    'unit_id' => $u['BOX'],
                    'conversion_factor' => 10,
                    'selling_price' => 205000,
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
            // 2. SALDO AWAL CUT-OFF 30 SEPTEMBER 2026 (via OpeningBalanceService)
            // =========================================================================
            $openingBalances->lockOpeningBalance($cutoff->toDateString(), [
                'assets' => [
                    ['account_id' => $kasAcc->id, 'amount' => 15_000_000, 'notes' => 'Saldo kas fisik per 30 Sep 2026'],
                    ['account_id' => $bankAcc->id, 'amount' => 85_000_000, 'notes' => 'Saldo rekening operasional per 30 Sep 2026'],
                ],
                'inventories' => [
                    ['product_id' => $kblNym215->id, 'qty' => 100, 'unit_cost' => 5200, 'notes' => '2 rol awal @ 50m'],
                    ['product_id' => $lmp12w->id, 'qty' => 48, 'unit_cost' => 28000, 'notes' => 'Stok awal 2 dus (48 pcs)'],
                    ['product_id' => $sklBroco->id, 'qty' => 30, 'unit_cost' => 11000, 'notes' => 'Stok awal 3 box (30 pcs)'],
                    ['product_id' => $mcb6a->id, 'qty' => 24, 'unit_cost' => 45000, 'notes' => 'Stok awal 2 box (24 pcs)'],
                    ['product_id' => $mcb10a->id, 'qty' => 24, 'unit_cost' => 47000, 'notes' => 'Stok awal 2 box (24 pcs)'],
                ],
                'payables' => [
                    [
                        'supplier_id' => $supSinar->id,
                        'reference_number' => 'INV-OLD-2026-089',
                        'due_date' => '2026-10-20',
                        'amount' => 4_500_000,
                        'notes' => 'Sisa tagihan nota lama September 2026',
                    ],
                ],
                'receivables' => [
                    [
                        'counterparty_name' => 'CV Mitra Bangunan Sejahtera',
                        'reference_number' => 'NOTA-LAMA-041',
                        'due_date' => '2026-10-25',
                        'amount' => 3_200_000,
                        'notes' => 'Tagihan proyek instalasi ruko',
                    ],
                ],
            ]);

            $obPayable = OpeningBalanceItem::where('item_type', 'payable')->firstOrFail();
            $obReceivable = OpeningBalanceItem::where('item_type', 'receivable')->firstOrFail();

            $unitOf = fn (Product $p, string $code) => $p->units()->where('unit_id', $u[$code])->firstOrFail();

            // =========================================================================
            // 3. OPERASIONAL OKTOBER 2026
            // =========================================================================
            // 3a. PO #1 (2-Tier UoM: Dus->Pcs & Roll->Meter) + Penerimaan GR
            $oct3 = $clamp('2026-10-03');
            Carbon::setTestNow($oct3->copy()->setTime(9, 0));
            Auth::login($owner);

            $poOct = $purchases->createOrder([
                'supplier_id' => $supPhilips->id,
                'order_date' => $oct3->toDateString(),
                'notes' => 'Restok Oktober (2-Tier UoM Dus & Roll)',
                'items' => [
                    ['product_unit_id' => $unitOf($lmp12w, 'DUS')->id, 'qty_ordered' => 3, 'unit_price' => 720000], // 72 pcs @ Rp 30.000
                    ['product_unit_id' => $unitOf($kblNym215, 'ROLL')->id, 'qty_ordered' => 3, 'unit_price' => 275000], // 3 roll @ Rp 5.500/m
                ],
            ]);
            $poOctItems = $poOct->items()->get()->keyBy('product_unit_id');

            $oct5 = $clamp('2026-10-05');
            Carbon::setTestNow($oct5->copy()->setTime(10, 30));
            Auth::login($admin);
            $grOct = $purchases->receive($poOct, $oct5->toDateString(), [
                $poOctItems[$unitOf($lmp12w, 'DUS')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
                $poOctItems[$unitOf($kblNym215, 'ROLL')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO Oktober');

            // 3b. Retur #1: Potong Utang (debt_cut) 6 Pcs lampu dari PO #1 (satuan Pcs pada PO satuan Dus)
            $oct7 = $clamp('2026-10-07');
            Carbon::setTestNow($oct7->copy()->setTime(11, 0));
            $purchases->returnGoods(
                $poOct,
                $oct7->toDateString(),
                [$poOctItems[$unitOf($lmp12w, 'DUS')->id]->id => 6],
                '6 pcs bohlam redup saat tes QC, potong utang PO',
                [],
                'debt_cut',
                null,
                $grOct->id,
                [$poOctItems[$unitOf($lmp12w, 'DUS')->id]->id => $unitOf($lmp12w, 'PCS')->id],
            );

            // Lunasi PO #1
            $oct15 = $clamp('2026-10-15');
            Carbon::setTestNow($oct15->copy()->setTime(14, 0));
            Auth::login($owner);
            $purchases->pay($poOct->fresh(), $oct15->toDateString(), $poOct->fresh()->load(PurchaseOrderRelations())->outstandingAmount(), $bankAcc->id, 'Pelunasan PO Oktober');

            // 3c. Pelunasan Sebagian Utang Awal & Piutang Awal (sisanya dibiarkan agar tombol pelunasan tampil di demo)
            $oct18 = $clamp('2026-10-18');
            Carbon::setTestNow($oct18->copy()->setTime(10, 0));
            $openingBalances->settleItem($obPayable, $oct18->toDateString(), $bankAcc->id, 2_500_000, 'Cicilan 1 utang nota lama');
            $openingBalances->settleItem($obReceivable, $oct18->toDateString(), $bankAcc->id, 2_000_000, 'Penerimaan termin 1 piutang awal');

            // 3d. Penjualan POS Oktober (Non-Kabel Auto-FIFO melintasi batch OB @ 28.000 & batch PO @ 30.000 + Kabel)
            $oct20 = $clamp('2026-10-20');
            Carbon::setTestNow($oct20->copy()->setTime(11, 15));
            Auth::login($cashier);
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 56], // 48 dari OB @ 28.000 + 8 dari PO Oct @ 30.000
                ['product_unit_id' => $unitOf($kblNym215, 'ROLL')->id, 'qty' => 1],
            ], 'transfer', 0, 'TRF-20261020-01');

            $oct26 = $clamp('2026-10-26');
            Carbon::setTestNow($oct26->copy()->setTime(15, 20));
            $sales->checkout([
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 12],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 8],
                ['product_unit_id' => $unitOf($kblNym215, 'M')->id, 'qty' => 25],
            ], 'cash', 1_000_000);

            // 3e. Jurnal Template Cepat: Beban Operasional Oktober
            $oct28 = $clamp('2026-10-28');
            Carbon::setTestNow($oct28->copy()->setTime(16, 0));
            Auth::login($owner);
            $journal->postTemplate('expense', $oct28->toDateString(), 'Beban listrik, air & operasional toko Oktober 2026', 1_250_000, $expenseAcc, $kasAcc);

            // =========================================================================
            // 4. OPERASIONAL NOVEMBER 2026
            // =========================================================================
            // 4a. PO #2 (Box->Pcs & Roll->Meter) -> Terima GR -> Bayar Lunas
            $nov4 = $clamp('2026-11-04');
            Carbon::setTestNow($nov4->copy()->setTime(9, 0));
            Auth::login($owner);
            $poNov = $purchases->createOrder([
                'supplier_id' => $supBroco->id,
                'order_date' => $nov4->toDateString(),
                'notes' => 'Restok November aksesoris Broco & Kabel 3x2.5',
                'items' => [
                    ['product_unit_id' => $unitOf($sklBroco, 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 120000], // 40 pcs @ 12.000
                    ['product_unit_id' => $unitOf($stkBroco, 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 140000], // 40 pcs @ 14.000
                    ['product_unit_id' => $unitOf($kblNym325, 'ROLL')->id, 'qty_ordered' => 3, 'unit_price' => 425000], // 3 roll @ 8.500/m
                ],
            ]);
            $poNovItems = $poNov->items()->get()->keyBy('product_unit_id');

            $nov6 = $clamp('2026-11-06');
            Carbon::setTestNow($nov6->copy()->setTime(10, 0));
            Auth::login($admin);
            $grNov = $purchases->receive($poNov, $nov6->toDateString(), [
                $poNovItems[$unitOf($sklBroco, 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $poNovItems[$unitOf($stkBroco, 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $poNovItems[$unitOf($kblNym325, 'ROLL')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO November');

            $nov8 = $clamp('2026-11-08');
            Carbon::setTestNow($nov8->copy()->setTime(13, 0));
            Auth::login($owner);
            $purchases->pay($poNov->fresh(), $nov8->toDateString(), $poNov->fresh()->load(PurchaseOrderRelations())->outstandingAmount(), $bankAcc->id, 'Pelunasan PO November');

            // 4b. Retur #2: Refund Kas/Bank (1 Box Saklar pada PO yang sudah lunas)
            $nov10 = $clamp('2026-11-10');
            Carbon::setTestNow($nov10->copy()->setTime(10, 30));
            $purchases->returnGoods(
                $poNov,
                $nov10->toDateString(),
                [$poNovItems[$unitOf($sklBroco, 'BOX')->id]->id => 1],
                '1 box saklar retak, supplier transfer refund ke Bank',
                [],
                'refund',
                $bankAcc->id,
                $grNov->id,
                [$poNovItems[$unitOf($sklBroco, 'BOX')->id]->id => $unitOf($sklBroco, 'BOX')->id],
            );

            // 4c. Retur #3: Tukar Barang 1:1 (replacement) -> Dikonfirmasi Diterima Pengganti
            $nov12 = $clamp('2026-11-12');
            Carbon::setTestNow($nov12->copy()->setTime(11, 0));
            Auth::login($admin);
            $retRepDone = $purchases->returnGoods(
                $poNov,
                $nov12->toDateString(),
                [$poNovItems[$unitOf($stkBroco, 'BOX')->id]->id => 5],
                '5 pcs stop kontak klem longgar, tukar barang 1:1',
                [],
                'replacement',
                null,
                $grNov->id,
                [$poNovItems[$unitOf($stkBroco, 'BOX')->id]->id => $unitOf($stkBroco, 'PCS')->id],
            );

            $nov16 = $clamp('2026-11-16');
            Carbon::setTestNow($nov16->copy()->setTime(14, 0));
            $purchases->confirmReplacement($retRepDone, $nov16->toDateString());

            // 4d. Write-Off Non-Kabel (Auto-FIFO): 4 Pcs Lampu LED 12W pecah
            $nov18 = $clamp('2026-11-18');
            Carbon::setTestNow($nov18->copy()->setTime(15, 0));
            $products->writeOffProductFifo($lmp12w, 4, '4 pcs lampu LED pecah saat penataan rak gudang', $nov18->toDateString());

            // 4e. Penjualan POS November
            $nov20 = $clamp('2026-11-20');
            Carbon::setTestNow($nov20->copy()->setTime(10, 45));
            Auth::login($cashier);
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'DUS')->id, 'qty' => 1],
                ['product_unit_id' => $unitOf($stkBroco, 'PCS')->id, 'qty' => 15],
                ['product_unit_id' => $unitOf($kblNym325, 'ROLL')->id, 'qty' => 1],
            ], 'qris', 0, 'QRIS-20261120-01');

            $nov25 = $clamp('2026-11-25');
            Carbon::setTestNow($nov25->copy()->setTime(14, 10));
            $sales->checkout([
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 20],
                ['product_unit_id' => $unitOf($mcb10a, 'PCS')->id, 'qty' => 10],
                ['product_unit_id' => $unitOf($kblNym325, 'M')->id, 'qty' => 20],
            ], 'cash', 1_500_000);

            // 4f. Jurnal Template Cepat November: Beban Gaji, Transfer Kas->Bank, Prive Pemilik
            $nov27 = $clamp('2026-11-27');
            Carbon::setTestNow($nov27->copy()->setTime(16, 0));
            Auth::login($owner);
            $journal->postTemplate('expense', $nov27->toDateString(), 'Beban gaji karyawan & listrik November 2026', 2_800_000, $expenseAcc, $bankAcc);
            $journal->postTemplate('transfer', $nov27->toDateString(), 'Setor tunai hasil penjualan dari Kas ke Bank', 3_000_000, $bankAcc, $kasAcc);
            $journal->postTemplate('drawing', $nov27->toDateString(), 'Prive / pengambilan pribadi pemilik November 2026', 1_500_000, $priveAcc, $bankAcc);

            // =========================================================================
            // 5. OPERASIONAL DESEMBER 2026 (s.d. Hari Ini)
            // =========================================================================
            // 5a. PO #3 Desember + GR + Pembayaran Parsial 50% (menyisakan utang PO aktif di Buku Utang)
            $dec1 = $clamp('2026-12-01');
            Carbon::setTestNow($dec1->copy()->setTime(9, 0));
            Auth::login($owner);
            $poDec = $purchases->createOrder([
                'supplier_id' => $supKabel->id,
                'order_date' => $dec1->toDateString(),
                'notes' => 'Restok Desember MCB, Lampu 18W & Kabel NYM',
                'items' => [
                    ['product_unit_id' => $unitOf($mcb6a, 'BOX')->id, 'qty_ordered' => 3, 'unit_price' => 552000], // 36 pcs @ 46.000
                    ['product_unit_id' => $unitOf($lmp18w, 'DUS')->id, 'qty_ordered' => 3, 'unit_price' => 480000], // 36 pcs @ 40.000
                    ['product_unit_id' => $unitOf($kblNym215, 'ROLL')->id, 'qty_ordered' => 2, 'unit_price' => 280000], // 2 roll @ 5.600/m
                ],
            ]);
            $poDecItems = $poDec->items()->get()->keyBy('product_unit_id');

            $dec2 = $clamp('2026-12-02');
            Carbon::setTestNow($dec2->copy()->setTime(10, 0));
            Auth::login($admin);
            $grDec = $purchases->receive($poDec, $dec2->toDateString(), [
                $poDecItems[$unitOf($mcb6a, 'BOX')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
                $poDecItems[$unitOf($lmp18w, 'DUS')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
                $poDecItems[$unitOf($kblNym215, 'ROLL')->id]->id => ['qty_received' => 2, 'qty_rejected' => 0],
            ], 'Penerimaan PO Desember');

            $dec3 = $clamp('2026-12-03');
            Carbon::setTestNow($dec3->copy()->setTime(14, 0));
            Auth::login($owner);
            $poDecOut = $poDec->fresh()->load(PurchaseOrderRelations())->outstandingAmount();
            $purchases->pay($poDec->fresh(), $dec3->toDateString(), round($poDecOut * 0.5, 2), $bankAcc->id, 'DP 50% PO Desember');

            // 5b. Retur #4: Tukar Barang 1:1 (DIBIARKAN pending_replacement agar stok karantina & tombol tindak lanjut tampak di demo!)
            $dec4 = $clamp('2026-12-04');
            Carbon::setTestNow($dec4->copy()->setTime(11, 0));
            Auth::login($admin);
            $purchases->returnGoods(
                $poDec,
                $dec4->toDateString(),
                [$poDecItems[$unitOf($mcb6a, 'BOX')->id]->id => 4],
                '4 pcs MCB tuas macet, menunggu barang pengganti dari supplier',
                [],
                'replacement',
                null,
                $grDec->id,
                [$poDecItems[$unitOf($mcb6a, 'BOX')->id]->id => $unitOf($mcb6a, 'PCS')->id],
            );

            // 5c. Jurnal Template Cepat Desember: Beban Operasional awal bulan
            $dec5 = $clamp('2026-12-05');
            Carbon::setTestNow($dec5->copy()->setTime(15, 0));
            Auth::login($owner);
            $journal->postTemplate('expense', $dec5->toDateString(), 'Beban listrik, internet & perlengkapan toko Desember 2026', 1_150_000, $expenseAcc, $kasAcc);

            // 5d. POS Penjualan 7 hari terakhir (termasuk potong kabel menyisakan 8m + 1 Void Penjualan)
            $rollToCut = ProductBatch::where('product_id', $kblNym215->id)
                ->where('status', 'active')
                ->where('remaining_qty', 50)
                ->orderBy('received_date')
                ->orderBy('id')
                ->firstOrFail();

            $saleDates = collect(range(6, 0))->map(fn ($d) => $today->copy()->subDays($d));

            Auth::login($cashier);
            // Hari ke-1 (today - 6): Potong 42m dari 1 rol kabel (sisa 8m untuk demo write-off kabel!)
            Carbon::setTestNow($saleDates[0]->copy()->setTime(10, 0));
            $sales->checkout([
                ['product_unit_id' => $unitOf($kblNym215, 'M')->id, 'product_batch_id' => $rollToCut->id, 'qty' => 42],
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 4],
            ], 'qris', 0, 'QRIS-' . $saleDates[0]->format('Ymd') . '-01');

            // Hari ke-2 (today - 5)
            Carbon::setTestNow($saleDates[1]->copy()->setTime(11, 20));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 6],
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 5],
            ], 'cash', 400_000);

            // Hari ke-3 (today - 4): Penjualan yang akan di-VOID oleh Owner
            Carbon::setTestNow($saleDates[2]->copy()->setTime(13, 15));
            $saleToVoid = $sales->checkout([
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 3],
                ['product_unit_id' => $unitOf($stkBroco, 'PCS')->id, 'qty' => 4],
            ], 'cash', 300_000);

            Auth::login($owner);
            Carbon::setTestNow($saleDates[2]->copy()->setTime(14, 0));
            $sales->void($saleToVoid, 'Pelanggan salah spesifikasi ampere MCB, transaksi dibatalkan');

            // 5e. Write-Off Kabel: nolkan sisa 8m pada rol yang sudah terpotong -> status 'written_off'
            Auth::login($admin);
            Carbon::setTestNow($saleDates[3]->copy()->setTime(9, 30));
            $products->writeOffBatch(
                $rollToCut->fresh(),
                null,
                'Sisa potongan ujung rol kabel 8m isolasi tergores tidak layak jual',
                $saleDates[3]->toDateString(),
            );

            // Hari ke-4 s.d. Hari Ini: Penjualan rutin untuk grafik 7 hari & KPI hari ini
            Auth::login($cashier);
            Carbon::setTestNow($saleDates[3]->copy()->setTime(15, 10));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 5],
                ['product_unit_id' => $unitOf($mcb10a, 'PCS')->id, 'qty' => 3],
            ], 'transfer', 0, 'TRF-' . $saleDates[3]->format('Ymd') . '-01');

            Carbon::setTestNow($saleDates[4]->copy()->setTime(10, 40));
            $sales->checkout([
                ['product_unit_id' => $unitOf($stkBroco, 'PCS')->id, 'qty' => 6],
                ['product_unit_id' => $unitOf($kblNym325, 'M')->id, 'qty' => 15],
            ], 'cash', 350_000);

            Carbon::setTestNow($saleDates[5]->copy()->setTime(14, 30));
            $sales->checkout([
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 4],
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 3],
            ], 'qris', 0, 'QRIS-' . $saleDates[5]->format('Ymd') . '-01');

            Carbon::setTestNow($saleDates[6]->copy()->setTime(11, 0));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp12w, 'PCS')->id, 'qty' => 5],
                ['product_unit_id' => $unitOf($sklBroco, 'PCS')->id, 'qty' => 4],
            ], 'cash', 300_000);

            Carbon::setTestNow($saleDates[6]->copy()->setTime(14, 20));
            $sales->checkout([
                ['product_unit_id' => $unitOf($lmp18w, 'PCS')->id, 'qty' => 4],
                ['product_unit_id' => $unitOf($mcb6a, 'PCS')->id, 'qty' => 2],
            ], 'transfer', 0, 'TRF-' . $saleDates[6]->format('Ymd') . '-02');

            $this->command?->info('FullYear2026Seeder (Skenario Ringkas Okt–Des 2026 + Saldo Awal 30 Sep 2026) berhasil dijalankan.');
        } finally {
            Carbon::setTestNow(null);
            Auth::logout();
        }
    }
}

function PurchaseOrderRelations(): array
{
    return \App\Models\PurchaseOrder::SUMMARY_RELATIONS;
}
