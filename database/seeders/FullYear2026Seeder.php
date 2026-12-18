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
 * Seeder skenario demo kaya, realistis & deterministik Toko Listrik Berkat Jaya:
 *  - Cutoff Saldo Awal: 30 November 2026 (OB-202611-0001, terkunci permanen):
 *      * Kas Rp 45.000.000, Bank Rp 185.000.000
 *      * Persediaan Awal seluruh 36 SKU produk listrik (6 Kabel Rol + 30 Non-Kabel)
 *      * 4 nota Utang Usaha Awal ke 4 supplier berbeda (total Rp 28.500.000)
 *      * Piutang Usaha (1-1400) WAJIB Rp 0 (tanpa piutang awal)
 *  - Operasional padat 1 – 19 Desember 2026 (dengan guard waktu real-time pada 19 Des):
 *      * 12 PO (5 completed+lunas, 2 completed+cicil, 2 completed+unpaid, 1 partial+reject, 1 open, 1 cancelled) & 10 GR
 *      * 5 Retur Pembelian: debt_cut, refund ke Bank, replacement->confirm, replacement->convert(debt_cut), & 1 pending_replacement aktif (karantina)
 *      * Pelunasan Utang Saldo Awal: 2 lunas penuh, 1 dicicil sebagian, 1 tetap terbuka
 *      * 80 Transaksi POS (4–5/hari termasuk 13–19 Des), 55% cash / 25% transfer / 20% qris, 3 Void oleh Owner
 *      * Bukti TF/QRIS PNG valid pada seluruh transaksi 1–15 Des + 6 transaksi TF/QRIS tgl 16–19 Des sengaja tanpa bukti
 *      * 3 Write-Off (1 sisa rol kabel + 2 non-kabel), 3 perubahan harga (price_changed), 9 jurnal 4 template
 *      * 4 produk berakhir pada posisi stok menipis (current_stock <= min_stock) per 19 Des 2026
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

        // Tangkap waktu asli sebelum memakai Carbon::setTestNow()
        $realNow = now()->copy();

        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $cashier1 = User::where('email', 'kasir@toko.com')->first()
            ?? User::where('role', 'cashier')->orderBy('id')->firstOrFail();

        $cashier2 = User::firstOrNew(['email' => 'kasir2@toko.com']);
        if (! $cashier2->exists) {
            $cashier2->forceFill([
                'name' => 'Kasir Shift Siang',
                'role' => 'cashier',
                'is_active' => true,
                'email_verified_at' => $realNow,
                'password' => config('store.seed_default_password') ?: 'password',
            ])->save();
        }

        $u = Unit::pluck('id', 'code');
        $kasAcc = Account::where('code', Accounts::KAS)->firstOrFail();
        $bankAcc = Account::where('code', Accounts::BANK)->firstOrFail();
        $modalAcc = Account::where('code', Accounts::MODAL)->firstOrFail();
        $priveAcc = Account::where('code', Accounts::PRIVE)->firstOrFail();
        $expenseAcc = Account::where('code', Accounts::BEBAN_OPERASIONAL)->firstOrFail();

        // Pastikan 6 Supplier aktif tersedia (tetap aman bila seeder dipanggil standalone di test)
        $suppliers = [];
        foreach ([
            ['SUP-001', 'PT Sinar Kabel Nusantara', '024-7601122', 'Kawasan Industri Terboyo, Semarang'],
            ['SUP-002', 'PT Schneider Elektrik Jateng', '024-8412233', 'Jl. Pemuda, Semarang Tengah'],
            ['SUP-003', 'CV Cahaya Lampu Makmur', '021-8899003', 'Pulogadung, Jakarta Timur'],
            ['SUP-004', 'UD Broco & Uticon Sentosa', '021-6623344', 'Mangga Dua, Jakarta Barat'],
            ['SUP-005', 'CV Bintang Instalasi Teknik', '024-3547788', 'Jl. MT Haryono, Semarang'],
            ['SUP-006', 'PT Megah Peralatan Listrik', '031-7788990', 'Margomulyo, Surabaya'],
        ] as [$code, $name, $phone, $address]) {
            $suppliers[$code] = Supplier::updateOrCreate(['code' => $code], [
                'name' => $name,
                'phone' => $phone,
                'address' => $address,
                'is_active' => true,
            ]);
        }

        // Guard jam untuk transaksi 2026-12-19 agar tidak pernah melebihi ($realNow - 5 menit)
        $dec19TotalSlots = 6; // Slot 0: PO #11 open, Slot 1..5: 5 POS sales 19 Des
        $dec19At = function (int $slotIndex) use ($realNow, $dec19TotalSlots): Carbon {
            $ceiling = $realNow->copy()->subMinutes(5);
            $dayEnd = Carbon::parse('2026-12-19 17:30:00');
            $dayFloor = Carbon::parse('2026-12-19 00:05:00');

            if ($realNow->toDateString() === '2026-12-19') {
                $maxTime = $ceiling->lt($dayEnd) ? $ceiling : $dayEnd;
                if ($maxTime->lt($dayFloor)) {
                    $maxTime = $dayFloor->copy();
                }
            } elseif ($realNow->gt($dayEnd)) {
                $maxTime = $dayEnd->copy();
            } else {
                $maxTime = $dayFloor->copy();
            }

            $normalOpen = Carbon::parse('2026-12-19 08:15:00');
            if ($maxTime->gte(Carbon::parse('2026-12-19 09:30:00'))) {
                $minTime = $normalOpen;
            } else {
                $earlyStart = $maxTime->copy()->subMinutes(60);
                $midnightSafe = Carbon::parse('2026-12-19 00:02:00');
                $minTime = $earlyStart->gt($midnightSafe) ? $earlyStart : $midnightSafe;
            }

            $spanSeconds = max($dec19TotalSlots, (int) $minTime->diffInSeconds($maxTime));
            $offset = $dec19TotalSlots > 1
                ? (int) floor(($slotIndex / ($dec19TotalSlots - 1)) * $spanSeconds)
                : 0;

            return $minTime->copy()->addSeconds($offset);
        };

        try {
            // =========================================================================
            // 1. MASTER PRODUK — 36 SKU LISTRIK DENGAN MULTI-SATUAN & DEFAULT PURCHASE
            // =========================================================================
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00'));

            // [sku, name, baseCode, minStock, basePrice, secCode, secFactor, secPrice, obQty, obCost, obNote]
            $catalogSpec = [
                // A. Kabel Rol Fisik (6 SKU)
                ['KBL-NYM-2X15', 'Kabel NYM 2x1.5 mm² Eterna', 'M', 100, 7500, 'ROLL', 50, 350000, 200, 5200, '4 rol awal @ 50m'],
                ['KBL-NYM-2X25', 'Kabel NYM 2x2.5 mm² Eterna', 'M', 100, 10500, 'ROLL', 50, 495000, 150, 7400, '3 rol awal @ 50m'],
                ['KBL-NYM-3X15', 'Kabel NYM 3x1.5 mm² Supreme', 'M', 100, 9800, 'ROLL', 50, 465000, 150, 6900, '3 rol awal @ 50m'],
                ['KBL-NYM-3X25', 'Kabel NYM 3x2.5 mm² Supreme', 'M', 100, 12500, 'ROLL', 50, 590000, 200, 8600, '4 rol awal @ 50m'],
                ['KBL-NYA-1X15', 'Kabel NYA 1.5 mm² Tunggal Merah/Biru', 'M', 100, 3800, 'ROLL', 100, 345000, 300, 2500, '3 rol awal @ 100m'],
                ['KBL-NYYHY-2X075', 'Kabel NYYHY 2x0.75 mm² Serabut Hitam', 'M', 50, 6500, 'ROLL', 50, 305000, 150, 4400, '3 rol awal @ 50m'],

                // B. Lampu & Pencahayaan (9 SKU)
                ['LMP-LED-7W', 'Lampu LED Philips MyCare 7W Putih', 'PCS', 24, 29000, 'BOX', 12, 324000, 72, 20000, 'Stok awal 6 box (72 pcs)'],
                ['LMP-LED-10W', 'Lampu LED Philips MyCare 10W Putih', 'PCS', 24, 36000, 'BOX', 12, 408000, 60, 25000, 'Stok awal 5 box (60 pcs)'],
                ['LMP-LED-12W', 'Lampu LED Philips MyCare 12W Putih', 'PCS', 24, 42000, 'BOX', 12, 480000, 72, 28500, 'Stok awal 6 box (72 pcs)'],
                ['LMP-LED-19W', 'Lampu LED Philips TrueForce 19W', 'PCS', 12, 72000, 'DUS', 12, 816000, 36, 50000, 'Stok awal 3 dus (36 pcs)'],
                ['LMP-HNC-15W', 'Lampu LED Hannochs Nova 15W', 'PCS', 24, 38000, 'BOX', 12, 432000, 60, 26000, 'Stok awal 5 box (60 pcs)'],
                ['LMP-PNL-12W', 'Lampu Downlight LED Panel Inbow 12W', 'PCS', 15, 55000, 'BOX', 10, 520000, 40, 38000, 'Stok awal 4 box (40 pcs)'],
                ['LMP-TL-18W', 'Lampu TL LED Ecofit 18W 120cm', 'PCS', 20, 48000, 'DUS', 20, 900000, 40, 33000, 'Stok awal 2 dus (40 pcs)'],
                ['LMP-SRT-50W', 'Lampu Sorot Floodlight LED 50W IP65', 'PCS', 12, 135000, 'DUS', 10, 1280000, 20, 92000, 'Stok awal 2 dus (20 pcs)'],
                ['LMP-FIT-1210', 'Fitting Plafon Broco 1210 Cream', 'PCS', 24, 14000, 'BOX', 12, 156000, 84, 9500, 'Stok awal 7 box (84 pcs)'],

                // C. MCB, ELCB & Panel Pengaman (7 SKU)
                ['MCB-SCH-4A', 'MCB Schneider Domae 4A 1P', 'PCS', 12, 64000, 'BOX', 12, 732000, 36, 44000, 'Stok awal 3 box (36 pcs)'],
                ['MCB-SCH-6A', 'MCB Schneider Domae 6A 1P', 'PCS', 12, 65000, 'BOX', 12, 744000, 48, 45000, 'Stok awal 4 box (48 pcs)'],
                ['MCB-SCH-10A', 'MCB Schneider Domae 10A 1P', 'PCS', 12, 68000, 'BOX', 12, 780000, 48, 46500, 'Stok awal 4 box (48 pcs)'],
                ['MCB-SCH-16A', 'MCB Schneider Domae 16A 1P', 'PCS', 12, 69000, 'BOX', 12, 792000, 36, 47500, 'Stok awal 3 box (36 pcs)'],
                ['MCB-SCH-20A', 'MCB Schneider Domae 20A 1P', 'PCS', 12, 72000, 'BOX', 12, 828000, 36, 49500, 'Stok awal 3 box (36 pcs)'],
                ['MCB-ELCB-25A', 'ELCB Schneider Domae 25A 30mA', 'PCS', 8, 385000, 'BOX', 6, 2220000, 20, 275000, 'Stok awal 20 pcs'],
                ['MCB-BOX-4G', 'Box MCB 4 Grup Inbow Presto', 'PCS', 10, 35000, 'DUS', 10, 330000, 30, 23000, 'Stok awal 3 dus (30 pcs)'],

                // D. Saklar, Stop Kontak & Steker (7 SKU)
                ['SKL-BRC-01', 'Saklar Tunggal Inbow Broco Galleo', 'PCS', 20, 19000, 'BOX', 10, 175000, 70, 12500, 'Stok awal 7 box (70 pcs)'],
                ['SKL-BRC-02', 'Saklar Seri / Ganda Inbow Broco Galleo', 'PCS', 20, 24000, 'BOX', 10, 225000, 60, 16000, 'Stok awal 6 box (60 pcs)'],
                ['STK-BRC-01', 'Stop Kontak Inbow CP Broco Galleo', 'PCS', 20, 23000, 'BOX', 10, 215000, 70, 15000, 'Stok awal 7 box (70 pcs)'],
                ['STK-UTC-4L', 'Stop Kontak 4 Lubang + Kabel 3m Uticon', 'PCS', 12, 62000, 'DUS', 12, 708000, 36, 43000, 'Stok awal 3 dus (36 pcs)'],
                ['STK-UTC-6L', 'Stop Kontak 6 Lubang Saklar Individu Uticon', 'PCS', 12, 95000, 'DUS', 10, 910000, 20, 66000, 'Stok awal 2 dus (20 pcs)'],
                ['STK-ARD-BRC', 'Steker Arde Bulat Broco', 'PCS', 20, 13000, 'BOX', 20, 240000, 80, 8500, 'Stok awal 4 box (80 pcs)'],
                ['STK-TM3-UTC', 'Steker T-Multi 3 Arah Uticon', 'PCS', 12, 25000, 'BOX', 12, 282000, 48, 17000, 'Stok awal 4 box (48 pcs)'],

                // E. Pipa Conduit, Aksesoris & Perlengkapan (7 SKU)
                ['AKS-PIP-20', 'Pipa Conduit PVC 20mm 2.9m Clipsal', 'PCS', 25, 16500, 'PAK', 25, 387500, 100, 11000, 'Stok awal 4 pak (100 pcs)'],
                ['AKS-KLM-20', 'Klem Pipa Conduit 20mm', 'PCS', 50, 1500, 'PAK', 50, 65000, 120, 900, 'Stok awal 120 pcs'],
                ['AKS-INB-PVC', 'Inbow Dus / Mangkok Saklar PVC', 'PCS', 40, 3500, 'PAK', 20, 60000, 120, 2100, 'Stok awal 6 pak (120 pcs)'],
                ['AKS-ISO-NTO', 'Isolasi Listrik Nitto Hitam 3/4"', 'PCS', 24, 11000, 'LSN', 12, 120000, 96, 7200, 'Stok awal 8 lusin (96 pcs)'],
                ['AKS-TIE-20', 'Cable Ties Nylon 20cm Putih', 'PCS', 15, 14000, 'PAK', 10, 128000, 60, 9000, 'Stok awal 6 pak (60 pcs)'],
                ['AKS-TSP-TKR', 'Tespen Listrik Standar Tekiro', 'PCS', 12, 18000, 'LSN', 12, 198000, 48, 12000, 'Stok awal 4 lusin (48 pcs)'],
                ['PRL-EXH-10', 'Exhaust Fan Dinding 10" Maspion', 'UNIT', 8, 245000, 'DUS', 4, 940000, 20, 172000, 'Stok awal 5 dus (20 unit)'],
            ];

            /** @var array<string, Product> $prod */
            $prod = [];
            $obInventories = [];
            foreach ($catalogSpec as [$sku, $name, $baseCode, $minStock, $basePrice, $secCode, $secFactor, $secPrice, $obQty, $obCost, $obNote]) {
                $p = $products->create([
                    'sku' => $sku,
                    'name' => $name,
                    'base_unit_id' => $u[$baseCode],
                    'min_stock' => $minStock,
                    'base_selling_price' => $basePrice,
                    'units' => [[
                        'unit_id' => $u[$secCode],
                        'conversion_factor' => $secFactor,
                        'selling_price' => $secPrice,
                        'is_default_purchase' => true,
                    ]],
                ]);
                $prod[$sku] = $p;
                $obInventories[] = [
                    'product_id' => $p->id,
                    'qty' => $obQty,
                    'unit_cost' => $obCost,
                    'notes' => $obNote,
                ];
            }

            // =========================================================================
            // 2. SALDO AWAL CUT-OFF 30 NOVEMBER 2026 (OB-202611-0001, PIUTANG Rp 0)
            // =========================================================================
            Carbon::setTestNow(Carbon::parse('2026-11-30 17:00:00'));

            $openingBalances->lockOpeningBalance('2026-11-30', [
                'assets' => [
                    ['account_id' => $kasAcc->id, 'amount' => 45_000_000, 'notes' => 'Saldo kas fisik toko per 30 Nov 2026'],
                    ['account_id' => $bankAcc->id, 'amount' => 185_000_000, 'notes' => 'Saldo rekening BCA operasional per 30 Nov 2026'],
                ],
                'inventories' => $obInventories,
                'payables' => [
                    [
                        'supplier_id' => $suppliers['SUP-001']->id,
                        'reference_number' => 'INV-OLD-2026-101',
                        'due_date' => '2026-12-22',
                        'amount' => 9_500_000,
                        'notes' => 'Sisa tagihan kabel rol nota lama November 2026',
                    ],
                    [
                        'supplier_id' => $suppliers['SUP-002']->id,
                        'reference_number' => 'INV-OLD-2026-108',
                        'due_date' => '2026-12-26',
                        'amount' => 7_800_000,
                        'notes' => 'Sisa tagihan MCB & panel Schneider nota lama',
                    ],
                    [
                        'supplier_id' => $suppliers['SUP-003']->id,
                        'reference_number' => 'INV-OLD-2026-112',
                        'due_date' => '2026-12-05',
                        'amount' => 6_200_000,
                        'notes' => 'Sisa tagihan lampu LED nota lama November 2026',
                    ],
                    [
                        'supplier_id' => $suppliers['SUP-004']->id,
                        'reference_number' => 'INV-OLD-2026-115',
                        'due_date' => '2026-12-10',
                        'amount' => 5_000_000,
                        'notes' => 'Sisa tagihan saklar & stop kontak Broco/Uticon',
                    ],
                ],
                'receivables' => [], // R10: COA 1-1400 Piutang Usaha wajib tetap Rp 0
            ]);

            $obPayables = OpeningBalanceItem::where('item_type', 'payable')->orderBy('id')->get();
            $obPaySup1 = $obPayables[0]; // SUP-001 (dicicil 14 Des, sisa Rp 5.000.000)
            $obPaySup3 = $obPayables[2]; // SUP-003 (dilunasi penuh 2 Des)
            $obPaySup4 = $obPayables[3]; // SUP-004 (dilunasi penuh 8 Des)

            $unitOf = fn (string $sku, string $code) => $prod[$sku]->units()->where('unit_id', $u[$code])->firstOrFail();

            // Helper attach bukti PNG dummy untuk Sale TF/QRIS + audit log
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

            // Helper bayar PO dengan bukti PNG dummy + audit log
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

            // Helper checkout POS deterministik (menghitung uang pas/bulat untuk tunai)
            $runSale = function (
                Carbon $timestamp,
                int $cashierNum,
                string $method,
                array $itemsSpec,
                ?string $ref = null,
                bool $withProof = false,
                ?array $voidSpec = null,
            ) use ($sales, $unitOf, $cashier1, $cashier2, $owner, $admin, $attachSaleProof): Sale {
                $actor = $cashierNum === 2 ? $cashier2 : $cashier1;
                Auth::login($actor);
                Carbon::setTestNow($timestamp);

                $cart = [];
                $estTotal = 0.0;
                foreach ($itemsSpec as $row) {
                    $pu = $unitOf($row[0], $row[1]);
                    $entry = [
                        'product_unit_id' => $pu->id,
                        'qty' => $row[2],
                    ];
                    if (isset($row[3])) {
                        $entry['product_batch_id'] = $row[3];
                    }
                    $cart[] = $entry;
                    $estTotal += (float) $pu->selling_price * $row[2];
                }

                $amountPaid = $method === 'cash'
                    ? (float) (ceil($estTotal / 50_000) * 50_000)
                    : 0.0;

                $sale = $sales->checkout($cart, $method, $amountPaid, $ref);

                if ($voidSpec !== null) {
                    Auth::login($owner);
                    Carbon::setTestNow($timestamp->copy()->addMinutes($voidSpec['after_mins']));
                    $sales->void($sale, $voidSpec['reason']);
                } elseif ($withProof && in_array($method, ['transfer', 'qris'], true)) {
                    $uploader = $cashierNum === 2 ? $owner : $admin;
                    $uploadTime = $timestamp->copy()->setTime(17, 15, 0);
                    if ($uploadTime->lt($timestamp)) {
                        $uploadTime = $timestamp->copy()->addMinutes(10);
                    }
                    $attachSaleProof($sale, $uploader, $uploadTime);
                }

                return $sale;
            };

            // Pilih rol OB terakhir KBL-NYM-2X15 (agar tidak terpakai FIFO penjualan 1 roll lebih awal) untuk skenario potong 47m + Write-Off sisa ujung 3m
            $rollForWriteOff = ProductBatch::where('product_id', $prod['KBL-NYM-2X15']->id)
                ->where('status', 'active')
                ->where('remaining_qty', 50)
                ->orderByDesc('id')
                ->firstOrFail();

            // =========================================================================
            // 3. OPERASIONAL HARIAN 1 – 19 DESEMBER 2026 (12 PO, 10 GR, 5 RETUR, 80 POS)
            // =========================================================================

            // ---------- 1 DESEMBER 2026: PO #1 + GR #1 + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-01 08:20:00'));
            $po1 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-003']->id,
                'order_date' => '2026-12-01',
                'notes' => 'Restok Lampu LED Philips & Hannochs awal Desember (harga beli naik)',
                'items' => [
                    ['product_unit_id' => $unitOf('LMP-LED-12W', 'BOX')->id, 'qty_ordered' => 6, 'unit_price' => 378000], // 72 pcs @ 31.500 (+10.5%)
                    ['product_unit_id' => $unitOf('LMP-HNC-15W', 'BOX')->id, 'qty_ordered' => 5, 'unit_price' => 336000], // 60 pcs @ 28.000 (+7.7%)
                    ['product_unit_id' => $unitOf('LMP-LED-7W', 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 240000],  // 48 pcs @ 20.000
                ],
            ]);
            $po1Items = $po1->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00'));
            $gr1 = $purchases->receive($po1, '2026-12-01', [
                $po1Items[$unitOf('LMP-LED-12W', 'BOX')->id]->id => ['qty_received' => 6, 'qty_rejected' => 0],
                $po1Items[$unitOf('LMP-HNC-15W', 'BOX')->id]->id => ['qty_received' => 5, 'qty_rejected' => 0],
                $po1Items[$unitOf('LMP-LED-7W', 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #1 CV Cahaya Lampu Makmur');

            $runSale(Carbon::parse('2026-12-01 09:30:00'), 1, 'cash', [['LMP-LED-7W', 'PCS', 6], ['LMP-FIT-1210', 'PCS', 6], ['AKS-ISO-NTO', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-01 11:20:00'), 1, 'transfer', [['LMP-LED-12W', 'BOX', 1], ['KBL-NYM-3X25', 'M', 25], ['MCB-SCH-6A', 'PCS', 4]], 'TRF-BCA-20261201-01', true);
            $runSale(Carbon::parse('2026-12-01 14:10:00'), 2, 'cash', [['SKL-BRC-01', 'PCS', 8], ['STK-BRC-01', 'PCS', 6], ['AKS-INB-PVC', 'PCS', 14]]);
            $runSale(Carbon::parse('2026-12-01 16:05:00'), 2, 'qris', [['LMP-SRT-50W', 'PCS', 3], ['STK-UTC-4L', 'PCS', 4]], 'QRIS-20261201-02', true);

            // ---------- 2 DESEMBER 2026: Lunasi OB #3 (SUP-003) + Retur #1 (debt_cut) + Jurnal Expense #1 + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-02 08:40:00'));
            $openingBalances->settleItem($obPaySup3, '2026-12-02', $bankAcc->id, 6_200_000, 'Pelunasan penuh utang nota lama CV Cahaya Lampu');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-02 09:45:00'));
            $purchases->returnGoods(
                $po1,
                '2026-12-02',
                [$po1Items[$unitOf('LMP-LED-12W', 'BOX')->id]->id => 4],
                '4 pcs bohlam Philips 12W redup saat tes QC, potong utang PO',
                [],
                'debt_cut',
                null,
                $gr1->id,
                [$po1Items[$unitOf('LMP-LED-12W', 'BOX')->id]->id => $unitOf('LMP-LED-12W', 'PCS')->id],
            );

            $runSale(Carbon::parse('2026-12-02 09:50:00'), 1, 'cash', [['LMP-HNC-15W', 'PCS', 6], ['STK-ARD-BRC', 'PCS', 8]]);
            $runSale(Carbon::parse('2026-12-02 11:45:00'), 1, 'transfer', [['MCB-ELCB-25A', 'PCS', 3], ['MCB-SCH-10A', 'PCS', 6], ['MCB-BOX-4G', 'PCS', 3]], 'TRF-MDR-20261202-01', true);
            $runSale(Carbon::parse('2026-12-02 14:20:00'), 2, 'cash', [['AKS-PIP-20', 'PCS', 15], ['AKS-KLM-20', 'PCS', 25], ['AKS-TIE-20', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-02 16:00:00'), 2, 'qris', [['KBL-NYA-1X15', 'M', 40], ['SKL-BRC-02', 'PCS', 6]], 'QRIS-20261202-02', true);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-02 16:45:00'));
            $journal->postTemplate('expense', '2026-12-02', 'Tagihan listrik, air & internet ruko Desember 2026', 1_450_000, $expenseAcc, $bankAcc);

            // ---------- 3 DESEMBER 2026: PO #2 + GR #2 + Bayar PO #1 Lunas + 5 POS (termasuk VOID #1) ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-03 08:25:00'));
            $po2 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-001']->id,
                'order_date' => '2026-12-03',
                'notes' => 'Restok kabel NYM Eterna/Supreme & pipa conduit Clipsal',
                'items' => [
                    ['product_unit_id' => $unitOf('KBL-NYM-2X15', 'ROLL')->id, 'qty_ordered' => 5, 'unit_price' => 285000], // 250m @ 5.700 (+9.6%)
                    ['product_unit_id' => $unitOf('KBL-NYM-3X25', 'ROLL')->id, 'qty_ordered' => 4, 'unit_price' => 460000], // 200m @ 9.200 (+7.0%)
                    ['product_unit_id' => $unitOf('AKS-PIP-20', 'PAK')->id, 'qty_ordered' => 3, 'unit_price' => 275000],    // 75 pcs @ 11.000
                ],
            ]);
            $po2Items = $po2->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-03 09:50:00'));
            $purchases->receive($po2, '2026-12-03', [
                $po2Items[$unitOf('KBL-NYM-2X15', 'ROLL')->id]->id => ['qty_received' => 5, 'qty_rejected' => 0],
                $po2Items[$unitOf('KBL-NYM-3X25', 'ROLL')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $po2Items[$unitOf('AKS-PIP-20', 'PAK')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara');

            Carbon::setTestNow(Carbon::parse('2026-12-03 10:30:00'));
            $po1Out = $po1->fresh()->load(PurchaseOrder::SUMMARY_RELATIONS)->outstandingAmount();
            $paySupplierWithProof($po1, '2026-12-03', $po1Out, $bankAcc, 'Pelunasan PO #1 CV Cahaya Lampu Makmur', $owner);

            $runSale(Carbon::parse('2026-12-03 09:40:00'), 1, 'cash', [['LMP-LED-10W', 'PCS', 6], ['STK-TM3-UTC', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-03 11:15:00'), 1, 'transfer', [['KBL-NYM-2X15', 'ROLL', 1], ['LMP-LED-12W', 'BOX', 1]], 'TRF-BCA-20261203-01', true);
            // VOID #1 (Cash)
            $runSale(
                Carbon::parse('2026-12-03 13:10:00'),
                2,
                'cash',
                [['MCB-SCH-6A', 'PCS', 4], ['SKL-BRC-01', 'PCS', 5]],
                null,
                false,
                ['after_mins' => 30, 'reason' => 'Pelanggan salah spesifikasi ampere MCB, nota dibatalkan'],
            );
            $runSale(Carbon::parse('2026-12-03 14:40:00'), 2, 'qris', [['PRL-EXH-10', 'UNIT', 3], ['STK-UTC-6L', 'PCS', 3]], 'QRIS-20261203-02', true);
            $runSale(Carbon::parse('2026-12-03 16:15:00'), 2, 'cash', [['AKS-TSP-TKR', 'PCS', 5], ['AKS-ISO-NTO', 'PCS', 6]]);

            // ---------- 4 DESEMBER 2026: Setoran Modal Tambahan + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-04 08:45:00'));
            $journal->postTemplate('capital', '2026-12-04', 'Setoran tambahan modal kerja akhir tahun dari pemilik toko', 25_000_000, $bankAcc, $modalAcc);

            $runSale(Carbon::parse('2026-12-04 09:30:00'), 1, 'cash', [['LMP-PNL-12W', 'PCS', 6], ['LMP-FIT-1210', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-04 11:30:00'), 1, 'transfer', [['KBL-NYM-3X25', 'ROLL', 1], ['MCB-SCH-16A', 'PCS', 6]], 'TRF-BNI-20261204-01', true);
            $runSale(Carbon::parse('2026-12-04 14:15:00'), 2, 'cash', [['LMP-TL-18W', 'PCS', 8], ['STK-BRC-01', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-04 16:00:00'), 2, 'qris', [['LMP-LED-19W', 'PCS', 4], ['MCB-SCH-4A', 'PCS', 4]], 'QRIS-20261204-02', true);

            // ---------- 5 DESEMBER 2026: PO #3 + GR #3 (MCB 10A naik +11.8%) + Update Harga #1 + Bayar PO #2 Lunas + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-05 08:30:00'));
            $po3 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-002']->id,
                'order_date' => '2026-12-05',
                'notes' => 'Restok MCB Schneider Domae 6A, 10A, 16A (tarif distributor baru)',
                'items' => [
                    ['product_unit_id' => $unitOf('MCB-SCH-10A', 'BOX')->id, 'qty_ordered' => 5, 'unit_price' => 624000], // 60 pcs @ 52.000 (+11.8%)
                    ['product_unit_id' => $unitOf('MCB-SCH-6A', 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 564000],  // 48 pcs @ 47.000 (+4.4%)
                    ['product_unit_id' => $unitOf('MCB-SCH-16A', 'BOX')->id, 'qty_ordered' => 3, 'unit_price' => 570000], // 36 pcs @ 47.500
                ],
            ]);
            $po3Items = $po3->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-05 09:50:00'));
            $gr3 = $purchases->receive($po3, '2026-12-05', [
                $po3Items[$unitOf('MCB-SCH-10A', 'BOX')->id]->id => ['qty_received' => 5, 'qty_rejected' => 0],
                $po3Items[$unitOf('MCB-SCH-6A', 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $po3Items[$unitOf('MCB-SCH-16A', 'BOX')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #3 PT Schneider Elektrik Jateng');

            // Update Harga Jual #1 (Audit Log: price_changed)
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-05 10:20:00'));
            $products->update($prod['MCB-SCH-10A']->fresh(), [
                'sku' => 'MCB-SCH-10A',
                'name' => 'MCB Schneider Domae 10A 1P',
                'min_stock' => 12,
                'is_active' => true,
                'base_selling_price' => 71000,
                'units' => [[
                    'unit_id' => $u['BOX'],
                    'conversion_factor' => 12,
                    'selling_price' => 816000,
                    'is_default_purchase' => true,
                ]],
            ]);

            Carbon::setTestNow(Carbon::parse('2026-12-05 10:45:00'));
            $po2Out = $po2->fresh()->load(PurchaseOrder::SUMMARY_RELATIONS)->outstandingAmount();
            $paySupplierWithProof($po2, '2026-12-05', $po2Out, $bankAcc, 'Pelunasan PO #2 PT Sinar Kabel Nusantara', $owner);

            $runSale(Carbon::parse('2026-12-05 11:10:00'), 1, 'cash', [['MCB-SCH-10A', 'PCS', 8], ['MCB-SCH-20A', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-05 12:30:00'), 1, 'transfer', [['KBL-NYM-2X25', 'M', 30], ['AKS-PIP-20', 'PAK', 1]], 'TRF-BCA-20261205-01', true);
            $runSale(Carbon::parse('2026-12-05 14:50:00'), 2, 'cash', [['LMP-LED-7W', 'PCS', 8], ['SKL-BRC-01', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-05 16:20:00'), 2, 'qris', [['STK-UTC-4L', 'PCS', 6], ['STK-ARD-BRC', 'PCS', 10]], 'QRIS-20261205-02', true);

            // ---------- 6 DESEMBER 2026: Write-Off #1 (LMP-LED-12W pecah) + Jurnal Expense #2 + 4 POS ----------
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-06 09:00:00'));
            $products->writeOffProductFifo($prod['LMP-LED-12W'], 4, '4 pcs lampu LED Philips 12W pecah saat penataan rak display', '2026-12-06');

            $runSale(Carbon::parse('2026-12-06 09:45:00'), 1, 'cash', [['KBL-NYYHY-2X075', 'M', 20], ['STK-TM3-UTC', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-06 11:30:00'), 1, 'transfer', [['LMP-HNC-15W', 'BOX', 1], ['MCB-SCH-6A', 'PCS', 6]], 'TRF-BRI-20261206-01', true);
            $runSale(Carbon::parse('2026-12-06 14:05:00'), 2, 'cash', [['MCB-ELCB-25A', 'PCS', 4], ['MCB-BOX-4G', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-06 15:50:00'), 2, 'cash', [['AKS-KLM-20', 'PCS', 30], ['AKS-INB-PVC', 'PCS', 20], ['AKS-ISO-NTO', 'LSN', 1]]);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-06 16:40:00'));
            $journal->postTemplate('expense', '2026-12-06', 'Pembelian ATK, kertas struk thermal & perlengkapan packing', 680_000, $expenseAcc, $kasAcc);

            // ---------- 7 DESEMBER 2026: PO #4 + GR #4 + Bayar PO #3 Lunas + Transfer Kas->Bank #1 + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-07 08:25:00'));
            $po4 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-004']->id,
                'order_date' => '2026-12-07',
                'notes' => 'Restok saklar Broco Galleo & stop kontak Uticon',
                'items' => [
                    ['product_unit_id' => $unitOf('SKL-BRC-01', 'BOX')->id, 'qty_ordered' => 6, 'unit_price' => 135000], // 60 pcs @ 13.500 (+8%)
                    ['product_unit_id' => $unitOf('STK-BRC-01', 'BOX')->id, 'qty_ordered' => 6, 'unit_price' => 162000], // 60 pcs @ 16.200 (+8%)
                    ['product_unit_id' => $unitOf('STK-UTC-4L', 'DUS')->id, 'qty_ordered' => 3, 'unit_price' => 516000], // 36 pcs @ 43.000
                ],
            ]);
            $po4Items = $po4->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-07 09:45:00'));
            $gr4 = $purchases->receive($po4, '2026-12-07', [
                $po4Items[$unitOf('SKL-BRC-01', 'BOX')->id]->id => ['qty_received' => 6, 'qty_rejected' => 0],
                $po4Items[$unitOf('STK-BRC-01', 'BOX')->id]->id => ['qty_received' => 6, 'qty_rejected' => 0],
                $po4Items[$unitOf('STK-UTC-4L', 'DUS')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #4 UD Broco & Uticon Sentosa');

            Carbon::setTestNow(Carbon::parse('2026-12-07 10:30:00'));
            $po3Out = $po3->fresh()->load(PurchaseOrder::SUMMARY_RELATIONS)->outstandingAmount();
            $paySupplierWithProof($po3, '2026-12-07', $po3Out, $bankAcc, 'Pelunasan PO #3 PT Schneider Elektrik Jateng', $owner);

            $runSale(Carbon::parse('2026-12-07 11:05:00'), 1, 'cash', [['LMP-LED-12W', 'PCS', 8], ['LMP-LED-10W', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-07 12:40:00'), 1, 'transfer', [['MCB-SCH-10A', 'BOX', 1], ['SKL-BRC-01', 'BOX', 1]], 'TRF-BCA-20261207-01', true);
            $runSale(Carbon::parse('2026-12-07 14:25:00'), 2, 'cash', [['KBL-NYM-3X15', 'M', 20], ['AKS-TSP-TKR', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-07 15:55:00'), 2, 'qris', [['LMP-SRT-50W', 'PCS', 3], ['PRL-EXH-10', 'UNIT', 4]], 'QRIS-20261207-02', true);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-07 16:45:00'));
            $journal->postTemplate('transfer', '2026-12-07', 'Setoran uang tunai kasir minggu ke-1 ke Bank BCA', 12_000_000, $bankAcc, $kasAcc);

            // ---------- 8 DESEMBER 2026: Lunasi OB #4 (SUP-004) + Retur #2 (refund) + Retur #3 (replacement) + Update Harga #2 + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-08 08:40:00'));
            $openingBalances->settleItem($obPaySup4, '2026-12-08', $bankAcc->id, 5_000_000, 'Pelunasan penuh utang nota lama UD Broco & Uticon');

            // Retur #2 (refund ke Bank — PO #3 sudah lunas!)
            Carbon::setTestNow(Carbon::parse('2026-12-08 09:20:00'));
            $purchases->returnGoods(
                $po3,
                '2026-12-08',
                [$po3Items[$unitOf('MCB-SCH-6A', 'BOX')->id]->id => 1],
                '1 box MCB 6A kemasan segel terbuka, supplier transfer refund ke rekening Bank',
                [],
                'refund',
                $bankAcc->id,
                $gr3->id,
                [$po3Items[$unitOf('MCB-SCH-6A', 'BOX')->id]->id => $unitOf('MCB-SCH-6A', 'BOX')->id],
            );

            // Retur #3 (replacement — nanti di-confirmReplacement pada 10 Des)
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00'));
            $ret3Replacement = $purchases->returnGoods(
                $po4,
                '2026-12-08',
                [$po4Items[$unitOf('STK-BRC-01', 'BOX')->id]->id => 6],
                '6 pcs stop kontak CP Broco pegas penutup longgar, tukar barang 1:1',
                [],
                'replacement',
                null,
                $gr4->id,
                [$po4Items[$unitOf('STK-BRC-01', 'BOX')->id]->id => $unitOf('STK-BRC-01', 'PCS')->id],
            );

            // Update Harga Jual #2 (Audit Log: price_changed)
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-08 10:35:00'));
            $products->update($prod['STK-BRC-01']->fresh(), [
                'sku' => 'STK-BRC-01',
                'name' => 'Stop Kontak Inbow CP Broco Galleo',
                'min_stock' => 20,
                'is_active' => true,
                'base_selling_price' => 24500,
                'units' => [[
                    'unit_id' => $u['BOX'],
                    'conversion_factor' => 10,
                    'selling_price' => 230000,
                    'is_default_purchase' => true,
                ]],
            ]);

            $runSale(Carbon::parse('2026-12-08 11:15:00'), 1, 'cash', [['LMP-LED-7W', 'PCS', 6], ['LMP-HNC-15W', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-08 12:50:00'), 1, 'transfer', [['KBL-NYA-1X15', 'ROLL', 1], ['AKS-PIP-20', 'PCS', 15]], 'TRF-BCA-20261208-01', true);
            $runSale(Carbon::parse('2026-12-08 14:30:00'), 2, 'cash', [['STK-UTC-6L', 'PCS', 3], ['STK-ARD-BRC', 'PCS', 8]]);
            $runSale(Carbon::parse('2026-12-08 16:10:00'), 2, 'cash', [['LMP-PNL-12W', 'PCS', 6], ['LMP-TL-18W', 'PCS', 6]]);

            // ---------- 9 DESEMBER 2026: PO #5 + GR #5 (Isolasi diskon -8.3%) + Bayar PO #4 Lunas + 5 POS (termasuk VOID #2) ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-09 08:30:00'));
            $po5 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-005']->id,
                'order_date' => '2026-12-09',
                'notes' => 'Restok aksesoris instalasi & isolasi Nitto harga promo grosir',
                'items' => [
                    ['product_unit_id' => $unitOf('AKS-ISO-NTO', 'LSN')->id, 'qty_ordered' => 8, 'unit_price' => 79200],  // 96 pcs @ 6.600 (-8.3%)
                    ['product_unit_id' => $unitOf('AKS-KLM-20', 'PAK')->id, 'qty_ordered' => 4, 'unit_price' => 45000],   // 200 pcs @ 900
                    ['product_unit_id' => $unitOf('AKS-INB-PVC', 'PAK')->id, 'qty_ordered' => 5, 'unit_price' => 42000],  // 100 pcs @ 2.100
                    ['product_unit_id' => $unitOf('AKS-TSP-TKR', 'LSN')->id, 'qty_ordered' => 3, 'unit_price' => 144000], // 36 pcs @ 12.000
                ],
            ]);
            $po5Items = $po5->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-09 09:45:00'));
            $purchases->receive($po5, '2026-12-09', [
                $po5Items[$unitOf('AKS-ISO-NTO', 'LSN')->id]->id => ['qty_received' => 8, 'qty_rejected' => 0],
                $po5Items[$unitOf('AKS-KLM-20', 'PAK')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $po5Items[$unitOf('AKS-INB-PVC', 'PAK')->id]->id => ['qty_received' => 5, 'qty_rejected' => 0],
                $po5Items[$unitOf('AKS-TSP-TKR', 'LSN')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #5 CV Bintang Instalasi Teknik');

            Carbon::setTestNow(Carbon::parse('2026-12-09 10:25:00'));
            $po4Out = $po4->fresh()->load(PurchaseOrder::SUMMARY_RELATIONS)->outstandingAmount();
            $paySupplierWithProof($po4, '2026-12-09', $po4Out, $bankAcc, 'Pelunasan PO #4 UD Broco & Uticon Sentosa', $owner);

            $runSale(Carbon::parse('2026-12-09 10:50:00'), 1, 'cash', [['AKS-ISO-NTO', 'PCS', 10], ['AKS-TIE-20', 'PCS', 5], ['AKS-TSP-TKR', 'PCS', 4]]);
            // VOID #2 (Transfer dibatalkan Owner)
            $runSale(
                Carbon::parse('2026-12-09 11:45:00'),
                1,
                'transfer',
                [['SKL-BRC-01', 'BOX', 1], ['STK-BRC-01', 'BOX', 1]],
                'TRF-CANCEL-20261209',
                false,
                ['after_mins' => 25, 'reason' => 'Kontraktor membatalkan pesanan karena revisi RAB proyek'],
            );
            $runSale(Carbon::parse('2026-12-09 13:20:00'), 2, 'qris', [['MCB-SCH-6A', 'PCS', 6], ['MCB-SCH-10A', 'PCS', 6]], 'QRIS-20261209-01', true);
            $runSale(Carbon::parse('2026-12-09 14:55:00'), 2, 'transfer', [['KBL-NYM-3X25', 'M', 30], ['SKL-BRC-02', 'PCS', 8]], 'TRF-MDR-20261209-02', true);
            $runSale(Carbon::parse('2026-12-09 16:15:00'), 2, 'qris', [['LMP-LED-19W', 'PCS', 4], ['LMP-FIT-1210', 'PCS', 8]], 'QRIS-20261209-03', true);

            // ---------- 10 DESEMBER 2026: Confirm Replacement Retur #3 + Potong Rol 47m (untuk WO) + Jurnal Expense #3 + 4 POS ----------
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-10 09:10:00'));
            $purchases->confirmReplacement($ret3Replacement, '2026-12-10');

            // POS potong 47m dari $rollForWriteOff (sisa tepat 3m untuk Write-Off ujung rol besok!)
            $runSale(Carbon::parse('2026-12-10 10:15:00'), 1, 'cash', [['KBL-NYM-2X15', 'M', 47, $rollForWriteOff->id], ['AKS-ISO-NTO', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-10 12:10:00'), 1, 'transfer', [['MCB-SCH-16A', 'PCS', 6], ['MCB-SCH-20A', 'PCS', 4], ['MCB-BOX-4G', 'PCS', 4]], 'TRF-BCA-20261210-01', true);
            $runSale(Carbon::parse('2026-12-10 14:20:00'), 2, 'cash', [['LMP-LED-12W', 'PCS', 8], ['STK-BRC-01', 'PCS', 10]]);
            $runSale(Carbon::parse('2026-12-10 15:50:00'), 2, 'qris', [['MCB-ELCB-25A', 'PCS', 4], ['STK-UTC-4L', 'PCS', 4]], 'QRIS-20261210-02', true);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-10 16:40:00'));
            $journal->postTemplate('expense', '2026-12-10', 'Iuran kebersihan, keamanan ruko & servis armada kirim', 950_000, $expenseAcc, $kasAcc);

            // ---------- 11 DESEMBER 2026: PO #6 + GR #6 + Bayar PO #5 Lunas + Write-Off #2 (Rol Kabel 3m) + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-11 08:25:00'));
            $po6 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-006']->id,
                'order_date' => '2026-12-11',
                'notes' => 'Restok downlight panel, lampu TL LED & box MCB Presto',
                'items' => [
                    ['product_unit_id' => $unitOf('LMP-PNL-12W', 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 400000], // 40 pcs @ 40.000 (+5.3%)
                    ['product_unit_id' => $unitOf('LMP-TL-18W', 'DUS')->id, 'qty_ordered' => 3, 'unit_price' => 660000],  // 60 pcs @ 33.000
                    ['product_unit_id' => $unitOf('MCB-BOX-4G', 'DUS')->id, 'qty_ordered' => 3, 'unit_price' => 230000],  // 30 pcs @ 23.000
                ],
            ]);
            $po6Items = $po6->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-11 09:40:00'));
            $gr6 = $purchases->receive($po6, '2026-12-11', [
                $po6Items[$unitOf('LMP-PNL-12W', 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $po6Items[$unitOf('LMP-TL-18W', 'DUS')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
                $po6Items[$unitOf('MCB-BOX-4G', 'DUS')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #6 PT Megah Peralatan Listrik');

            Carbon::setTestNow(Carbon::parse('2026-12-11 10:15:00'));
            $po5Out = $po5->fresh()->load(PurchaseOrder::SUMMARY_RELATIONS)->outstandingAmount();
            $paySupplierWithProof($po5, '2026-12-11', $po5Out, $bankAcc, 'Pelunasan PO #5 CV Bintang Instalasi Teknik', $owner);

            // Write-Off #2 (Kabel Fisik — nolkan sisa ujung rol 3m -> status 'written_off')
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-11 10:45:00'));
            $products->writeOffBatch(
                $rollForWriteOff->fresh(),
                null,
                'Sisa potongan ujung rol kabel 3m isolasi lecet tidak layak jual',
                '2026-12-11',
            );

            $runSale(Carbon::parse('2026-12-11 11:20:00'), 1, 'cash', [['LMP-LED-10W', 'PCS', 6], ['LMP-HNC-15W', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-11 13:05:00'), 1, 'transfer', [['KBL-NYM-2X15', 'ROLL', 1], ['STK-BRC-01', 'BOX', 1]], 'TRF-BCA-20261211-01', true);
            $runSale(Carbon::parse('2026-12-11 14:40:00'), 2, 'cash', [['AKS-PIP-20', 'PCS', 15], ['AKS-KLM-20', 'PCS', 35], ['AKS-INB-PVC', 'PCS', 20]]);
            $runSale(Carbon::parse('2026-12-11 16:15:00'), 2, 'cash', [['PRL-EXH-10', 'UNIT', 4], ['MCB-SCH-4A', 'PCS', 4]]);

            // ---------- 12 DESEMBER 2026: PO #12 (Cancelled) + Retur #4 (replacement -> convert 14 Des) + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-12 08:30:00'));
            $po12Cancelled = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-005']->id,
                'order_date' => '2026-12-12',
                'notes' => 'Order cable ties 20cm (dibatalkan karena stok gudang masih mencukupi)',
                'items' => [
                    ['product_unit_id' => $unitOf('AKS-TIE-20', 'PAK')->id, 'qty_ordered' => 5, 'unit_price' => 92000],
                ],
            ]);
            Carbon::setTestNow(Carbon::parse('2026-12-12 09:05:00'));
            $purchases->cancel($po12Cancelled);

            // Retur #4 (replacement 4 pcs LMP-PNL-12W -> tgl 14 Des dikonversi ke debt_cut)
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-12 09:45:00'));
            $ret4ToConvert = $purchases->returnGoods(
                $po6,
                '2026-12-12',
                [$po6Items[$unitOf('LMP-PNL-12W', 'BOX')->id]->id => 4],
                '4 pcs downlight LED driver kedip, diajukan tukar barang 1:1',
                [],
                'replacement',
                null,
                $gr6->id,
                [$po6Items[$unitOf('LMP-PNL-12W', 'BOX')->id]->id => $unitOf('LMP-PNL-12W', 'PCS')->id],
            );

            $runSale(Carbon::parse('2026-12-12 10:30:00'), 1, 'cash', [['SKL-BRC-01', 'PCS', 8], ['STK-TM3-UTC', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-12 12:15:00'), 1, 'transfer', [['LMP-LED-12W', 'BOX', 1], ['LMP-TL-18W', 'PCS', 8]], 'TRF-BNI-20261212-01', true);
            $runSale(Carbon::parse('2026-12-12 14:30:00'), 2, 'cash', [['KBL-NYYHY-2X075', 'M', 25], ['STK-ARD-BRC', 'PCS', 10]]);
            $runSale(Carbon::parse('2026-12-12 16:05:00'), 2, 'qris', [['LMP-SRT-50W', 'PCS', 3], ['MCB-SCH-6A', 'PCS', 4]], 'QRIS-20261212-02', true);

            // ---------- 13 DESEMBER 2026 (H-6 Grafik 7 Hari): PO #7 + GR #7 + Bayar Parsial PO #6 + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-13 08:30:00'));
            $po7 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-001']->id,
                'order_date' => '2026-12-13',
                'notes' => 'Restok kabel NYM 2x2.5 & NYA 1.5 tunggal',
                'items' => [
                    ['product_unit_id' => $unitOf('KBL-NYM-2X25', 'ROLL')->id, 'qty_ordered' => 4, 'unit_price' => 395000], // 200m @ 7.900 (+6.8%)
                    ['product_unit_id' => $unitOf('KBL-NYA-1X15', 'ROLL')->id, 'qty_ordered' => 3, 'unit_price' => 270000], // 300m @ 2.700 (+8.0%)
                ],
            ]);
            $po7Items = $po7->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-13 09:45:00'));
            $purchases->receive($po7, '2026-12-13', [
                $po7Items[$unitOf('KBL-NYM-2X25', 'ROLL')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $po7Items[$unitOf('KBL-NYA-1X15', 'ROLL')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #7 PT Sinar Kabel Nusantara');

            Carbon::setTestNow(Carbon::parse('2026-12-13 10:25:00'));
            $paySupplierWithProof($po6, '2026-12-13', 2_000_000, $bankAcc, 'Pembayaran termin 1 PO #6 PT Megah Peralatan Listrik', $owner);

            $runSale(Carbon::parse('2026-12-13 10:50:00'), 1, 'cash', [['LMP-LED-7W', 'BOX', 1], ['LMP-FIT-1210', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-13 12:35:00'), 1, 'transfer', [['KBL-NYM-2X25', 'ROLL', 1], ['MCB-SCH-10A', 'PCS', 8]], 'TRF-BCA-20261213-01', true);
            $runSale(Carbon::parse('2026-12-13 14:40:00'), 2, 'cash', [['STK-UTC-6L', 'PCS', 2], ['AKS-TSP-TKR', 'PCS', 5], ['AKS-TIE-20', 'PCS', 5]]);
            $runSale(Carbon::parse('2026-12-13 16:15:00'), 2, 'cash', [['SKL-BRC-02', 'PCS', 8], ['STK-BRC-01', 'PCS', 6]]);

            // ---------- 14 DESEMBER 2026 (H-5): Cicil OB #1 (SUP-001) + Konversi Retur #4 (debt_cut) + Update Harga #3 + Transfer Kas->Bank #2 + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-14 08:40:00'));
            $openingBalances->settleItem($obPaySup1, '2026-12-14', $bankAcc->id, 4_500_000, 'Cicilan 1 utang nota lama PT Sinar Kabel Nusantara');

            Carbon::setTestNow(Carbon::parse('2026-12-14 09:30:00'));
            $purchases->convertReplacementToFinancial($ret4ToConvert->fresh(), 'debt_cut', null, '2026-12-14');

            // Update Harga Jual #3 (Audit Log: price_changed)
            Carbon::setTestNow(Carbon::parse('2026-12-14 10:05:00'));
            $products->update($prod['KBL-NYM-2X25']->fresh(), [
                'sku' => 'KBL-NYM-2X25',
                'name' => 'Kabel NYM 2x2.5 mm² Eterna',
                'min_stock' => 100,
                'is_active' => true,
                'base_selling_price' => 11000,
                'units' => [[
                    'unit_id' => $u['ROLL'],
                    'conversion_factor' => 50,
                    'selling_price' => 520000,
                    'is_default_purchase' => true,
                ]],
            ]);

            $runSale(Carbon::parse('2026-12-14 10:45:00'), 1, 'cash', [['LMP-PNL-12W', 'PCS', 6], ['LMP-LED-10W', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-14 12:25:00'), 1, 'transfer', [['KBL-NYM-3X25', 'ROLL', 1], ['MCB-SCH-6A', 'BOX', 1]], 'TRF-MDR-20261214-01', true);
            $runSale(Carbon::parse('2026-12-14 14:30:00'), 2, 'cash', [['AKS-ISO-NTO', 'LSN', 1], ['AKS-KLM-20', 'PCS', 30]]);
            $runSale(Carbon::parse('2026-12-14 16:00:00'), 2, 'qris', [['LMP-LED-19W', 'PCS', 6], ['MCB-BOX-4G', 'PCS', 4]], 'QRIS-20261214-02', true);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-14 16:45:00'));
            $journal->postTemplate('transfer', '2026-12-14', 'Setoran uang tunai kasir minggu ke-2 ke Bank BCA', 15_000_000, $bankAcc, $kasAcc);

            // ---------- 15 DESEMBER 2026 (H-4): PO #8 + GR #8 (unpaid) + Bayar Parsial PO #7 + Write-Off #3 (Isolasi) + Jurnal Expense #4 + 4 POS ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-15 08:25:00'));
            $po8 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-003']->id,
                'order_date' => '2026-12-15',
                'notes' => 'Restok Lampu LED Philips 10W & TrueForce 19W pertengahan Desember',
                'items' => [
                    ['product_unit_id' => $unitOf('LMP-LED-10W', 'BOX')->id, 'qty_ordered' => 5, 'unit_price' => 318000], // 60 pcs @ 26.500 (+6%)
                    ['product_unit_id' => $unitOf('LMP-LED-19W', 'DUS')->id, 'qty_ordered' => 3, 'unit_price' => 630000], // 36 pcs @ 52.500 (+5%)
                ],
            ]);
            $po8Items = $po8->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-15 09:40:00'));
            $purchases->receive($po8, '2026-12-15', [
                $po8Items[$unitOf('LMP-LED-10W', 'BOX')->id]->id => ['qty_received' => 5, 'qty_rejected' => 0],
                $po8Items[$unitOf('LMP-LED-19W', 'DUS')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #8 CV Cahaya Lampu Makmur');

            Carbon::setTestNow(Carbon::parse('2026-12-15 10:15:00'));
            $paySupplierWithProof($po7, '2026-12-15', 1_200_000, $bankAcc, 'Pembayaran DP termin 1 PO #7 PT Sinar Kabel Nusantara', $owner);

            // Write-Off #3 (Non-Kabel Auto-FIFO: 5 pcs isolasi rusak/lem kering)
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-15 10:50:00'));
            $products->writeOffProductFifo($prod['AKS-ISO-NTO'], 5, '5 pcs isolasi Nitto lem kering karena penyimpanan lembab', '2026-12-15');

            $runSale(Carbon::parse('2026-12-15 11:20:00'), 1, 'cash', [['KBL-NYM-2X15', 'M', 30], ['SKL-BRC-01', 'PCS', 10]]);
            $runSale(Carbon::parse('2026-12-15 13:05:00'), 1, 'transfer', [['LMP-HNC-15W', 'BOX', 1], ['LMP-LED-12W', 'PCS', 8]], 'TRF-BCA-20261215-01', true);
            $runSale(Carbon::parse('2026-12-15 14:40:00'), 2, 'cash', [['MCB-SCH-10A', 'PCS', 6], ['MCB-SCH-16A', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-15 16:05:00'), 2, 'qris', [['STK-UTC-4L', 'PCS', 6], ['STK-TM3-UTC', 'PCS', 4]], 'QRIS-20261215-02', true);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-15 16:45:00'));
            $journal->postTemplate('expense', '2026-12-15', 'Uang makan, transport & insentif mingguan kasir & gudang', 2_250_000, $expenseAcc, $kasAcc);

            // ---------- 16 DESEMBER 2026 (H-3): PO #9 + GR #9 (MCB 10A layer ke-3 + unpaid) + 5 POS (VOID #3 + Missing Proof #1) ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-16 08:25:00'));
            $po9 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-002']->id,
                'order_date' => '2026-12-16',
                'notes' => 'Restok MCB Schneider 10A & 4A (kenaikan harga batch Desember ke-2)',
                'items' => [
                    ['product_unit_id' => $unitOf('MCB-SCH-10A', 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 648000], // 48 pcs @ 54.000 (+16.1% vs OB)
                    ['product_unit_id' => $unitOf('MCB-SCH-4A', 'BOX')->id, 'qty_ordered' => 3, 'unit_price' => 540000],  // 36 pcs @ 45.000
                ],
            ]);
            $po9Items = $po9->items()->get()->keyBy('product_unit_id');

            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-16 09:40:00'));
            $gr9 = $purchases->receive($po9, '2026-12-16', [
                $po9Items[$unitOf('MCB-SCH-10A', 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 0],
                $po9Items[$unitOf('MCB-SCH-4A', 'BOX')->id]->id => ['qty_received' => 3, 'qty_rejected' => 0],
            ], 'Penerimaan penuh PO #9 PT Schneider Elektrik Jateng');

            $runSale(Carbon::parse('2026-12-16 10:20:00'), 1, 'cash', [['MCB-SCH-10A', 'PCS', 6], ['MCB-SCH-20A', 'PCS', 4]]);
            $runSale(Carbon::parse('2026-12-16 11:45:00'), 1, 'transfer', [['KBL-NYA-1X15', 'M', 50], ['AKS-PIP-20', 'PCS', 20]], 'TRF-BCA-20261216-01', true);
            // VOID #3 (setelah PO #9 MCB-SCH-10A masuk dengan harga baru -> uji pemulihan batch + jurnal pembalik Moving Avg)
            $runSale(
                Carbon::parse('2026-12-16 13:15:00'),
                2,
                'cash',
                [['MCB-SCH-10A', 'PCS', 5], ['LMP-LED-12W', 'PCS', 4]],
                null,
                false,
                ['after_mins' => 35, 'reason' => 'Kasir salah input jumlah MCB 10A, diganti transaksi baru'],
            );
            // MISSING PROOF #1 (QRIS 16 Des belum upload bukti)
            $runSale(Carbon::parse('2026-12-16 14:40:00'), 2, 'qris', [['MCB-ELCB-25A', 'PCS', 3], ['STK-UTC-6L', 'PCS', 2]], 'QRIS-20261216-02', false);
            $runSale(Carbon::parse('2026-12-16 16:10:00'), 2, 'cash', [['LMP-TL-18W', 'PCS', 8], ['AKS-INB-PVC', 'PCS', 20]]);

            // ---------- 17 DESEMBER 2026 (H-2): PO #10 + GR #10 (Partial + Reject) + Retur #5 (PENDING_REPLACEMENT!) + Prive + 4 POS (Missing Proof #2) ----------
            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-17 08:30:00'));
            $po10 = $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-004']->id,
                'order_date' => '2026-12-17',
                'notes' => 'Restok saklar ganda Broco & steker arde (pengiriman bertahap)',
                'items' => [
                    ['product_unit_id' => $unitOf('SKL-BRC-02', 'BOX')->id, 'qty_ordered' => 5, 'unit_price' => 165000],  // 50 pcs @ 16.500
                    ['product_unit_id' => $unitOf('STK-ARD-BRC', 'BOX')->id, 'qty_ordered' => 4, 'unit_price' => 170000], // 80 pcs @ 8.500
                ],
            ]);
            $po10Items = $po10->items()->get()->keyBy('product_unit_id');

            // GR #10 Parsial dengan qty_rejected > 0 -> PO #10 tetap status 'partial' di widget PO Terbuka Dashboard!
            Auth::login($admin);
            Carbon::setTestNow(Carbon::parse('2026-12-17 09:50:00'));
            $purchases->receive($po10, '2026-12-17', [
                $po10Items[$unitOf('SKL-BRC-02', 'BOX')->id]->id => ['qty_received' => 4, 'qty_rejected' => 1], // 3 box diterima, 1 box cacat ditolak, sisa 2 box belum datang
                $po10Items[$unitOf('STK-ARD-BRC', 'BOX')->id]->id => ['qty_received' => 2, 'qty_rejected' => 0], // 2 box diterima, sisa 2 box menyusul
            ], 'Penerimaan parsial PO #10: 1 box saklar ganda pecah ditolak saat QC');

            // Retur #5: SENGAJA DIBIARKAN pending_replacement agar quarantined_qty = 5 aktif di Monitoring Stok & Detail PO #9!
            Carbon::setTestNow(Carbon::parse('2026-12-17 10:30:00'));
            $purchases->returnGoods(
                $po9,
                '2026-12-17',
                [$po9Items[$unitOf('MCB-SCH-4A', 'BOX')->id]->id => 5],
                '5 pcs MCB 4A tuas pengaman seret, menunggu pengiriman barang pengganti 1:1',
                [],
                'replacement',
                null,
                $gr9->id,
                [$po9Items[$unitOf('MCB-SCH-4A', 'BOX')->id]->id => $unitOf('MCB-SCH-4A', 'PCS')->id],
            );

            $runSale(Carbon::parse('2026-12-17 11:15:00'), 1, 'cash', [['LMP-LED-10W', 'BOX', 1], ['LMP-FIT-1210', 'PCS', 6]]);
            $runSale(Carbon::parse('2026-12-17 12:55:00'), 1, 'transfer', [['KBL-NYM-2X25', 'M', 25], ['MCB-SCH-10A', 'PCS', 8]], 'TRF-BRI-20261217-01', true);
            $runSale(Carbon::parse('2026-12-17 14:35:00'), 2, 'cash', [['PRL-EXH-10', 'UNIT', 3], ['AKS-TSP-TKR', 'PCS', 6]]);
            // MISSING PROOF #2 (QRIS 17 Des belum upload bukti)
            $runSale(Carbon::parse('2026-12-17 16:00:00'), 2, 'qris', [['LMP-PNL-12W', 'PCS', 6], ['SKL-BRC-01', 'PCS', 6]], 'QRIS-20261217-02', false);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-17 16:45:00'));
            $journal->postTemplate('drawing', '2026-12-17', 'Pengambilan prive pemilik toko Desember 2026', 5_000_000, $priveAcc, $bankAcc);

            // ---------- 18 DESEMBER 2026 (H-1): Jurnal Gaji #5 + 4 POS (Missing Proof #3 & #4) ----------
            $runSale(Carbon::parse('2026-12-18 09:30:00'), 1, 'cash', [['KBL-NYM-3X15', 'M', 15], ['STK-BRC-01', 'PCS', 8], ['AKS-ISO-NTO', 'PCS', 8]]);
            // MISSING PROOF #3 (Transfer 18 Des)
            $runSale(Carbon::parse('2026-12-18 11:35:00'), 1, 'transfer', [['LMP-LED-12W', 'BOX', 1], ['LMP-LED-19W', 'PCS', 6]], 'TRF-BCA-20261218-01', false);
            $runSale(Carbon::parse('2026-12-18 14:15:00'), 2, 'cash', [['MCB-SCH-6A', 'PCS', 8], ['MCB-SCH-4A', 'PCS', 6], ['MCB-BOX-4G', 'PCS', 4]]);
            // MISSING PROOF #4 (QRIS 18 Des)
            $runSale(Carbon::parse('2026-12-18 16:00:00'), 2, 'qris', [['KBL-NYM-2X15', 'M', 25], ['SKL-BRC-02', 'PCS', 8]], 'QRIS-20261218-02', false);

            Auth::login($owner);
            Carbon::setTestNow(Carbon::parse('2026-12-18 16:50:00'));
            $journal->postTemplate('expense', '2026-12-18', 'Gaji pokok & tunjangan staf kasir dan gudang Desember 2026', 8_500_000, $expenseAcc, $bankAcc);

            // ---------- 19 DESEMBER 2026 (HARI INI — Guard <= $realNow - 5m): PO #11 (open) + 5 POS (Missing Proof #5 & #6) ----------
            Auth::login($owner);
            Carbon::setTestNow($dec19At(0));
            $purchases->createOrder([
                'supplier_id' => $suppliers['SUP-006']->id,
                'order_date' => '2026-12-19',
                'notes' => 'Restok barang stok menipis: lampu sorot 50W & exhaust fan Maspion',
                'items' => [
                    ['product_unit_id' => $unitOf('LMP-SRT-50W', 'DUS')->id, 'qty_ordered' => 3, 'unit_price' => 940000],
                    ['product_unit_id' => $unitOf('PRL-EXH-10', 'DUS')->id, 'qty_ordered' => 4, 'unit_price' => 700000],
                ],
            ]);

            // 5 POS Hari Ini (19 Des 2026) — menyelesaikan 4 SKU tepat di posisi low-stock!
            $runSale($dec19At(1), 1, 'cash', [['LMP-LED-7W', 'PCS', 8], ['LMP-HNC-15W', 'PCS', 6], ['STK-ARD-BRC', 'PCS', 8]]);
            // MISSING PROOF #5 (QRIS 19 Des)
            $runSale($dec19At(2), 1, 'qris', [['LMP-SRT-50W', 'PCS', 2], ['STK-UTC-6L', 'PCS', 2], ['MCB-SCH-10A', 'PCS', 6]], 'QRIS-20261219-01', false);
            $runSale($dec19At(3), 1, 'cash', [['KBL-NYYHY-2X075', 'M', 20], ['AKS-TIE-20', 'PCS', 6], ['AKS-ISO-NTO', 'PCS', 6]]);
            // MISSING PROOF #6 (Transfer 19 Des)
            $runSale($dec19At(4), 2, 'transfer', [['KBL-NYM-3X25', 'M', 25], ['LMP-LED-12W', 'PCS', 8], ['STK-UTC-4L', 'PCS', 4]], 'TRF-BCA-20261219-02', false);
            $runSale($dec19At(5), 2, 'cash', [['MCB-SCH-16A', 'PCS', 6], ['STK-TM3-UTC', 'PCS', 4], ['AKS-KLM-20', 'PCS', 20], ['AKS-INB-PVC', 'PCS', 10]]);

            $this->command?->info('FullYear2026Seeder (36 SKU, 6 Supplier, Cutoff 30 Nov 2026 + Transaksi 1–19 Des 2026) berhasil dijalankan.');
        } finally {
            Carbon::setTestNow();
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

        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );
    }
}
