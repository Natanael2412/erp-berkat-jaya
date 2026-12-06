<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\JournalService;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\SalesService;
use App\Support\Accounts;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Seeder data dummy lengkap & dinamis dari Januari 2026 hingga tanggal hari ini.
 * Mensimulasikan seluruh siklus bisnis end-to-end melalui service asli Laravel:
 *  - Setoran modal awal Kas & Bank (jurnal umum manual)
 *  - Master 23 produk elektrik multi-satuan & saldo awal persediaan
 *  - Pembelian (PO), Penerimaan barang (GR), Retur pembelian eksplisit per batch (RB), & Pembayaran utang supplier
 *  - Penjualan Kasir POS reguler harian (Cash, Transfer + ref, QRIS + ref) termasuk 7 hari terakhir & Void bulan berjalan
 *  - Write-off batch rol fisik (parsial tetap aktif & penuh menjadi written_off)
 *  - Beban operasional bulanan & Prive pemilik triwulanan (jurnal umum manual)
 */
class FullYear2026Seeder extends Seeder
{
    public function run(
        ProductService $products,
        PurchaseService $purchases,
        SalesService $sales,
        JournalService $journal
    ): void {
        if (Product::exists()) {
            $this->command?->warn('Produk sudah ada, FullYear2026Seeder dilewati.');

            return;
        }

        // Tangkap waktu nyata sebelum Carbon::setTestNow() digunakan untuk simulasi historis.
        $realNow = Carbon::now();
        $today = $realNow->copy()->startOfDay();
        $currentMonthStart = $today->copy()->startOfMonth();
        $sevenDaysStart = $today->copy()->subDays(6);

        $monthNames = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $owner = User::where('role', 'owner')->firstOrFail();
        $cashier = User::where('role', 'cashier')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        $bank = Account::where('code', Accounts::BANK)->value('id');

        // Master Satuan Tambahan jika belum ada
        foreach ([
            ['BATANG', 'Batang'],
            ['IKAT', 'Ikat'],
            ['SLOP', 'Slop'],
            ['BKS', 'Bungkus'],
        ] as [$code, $name]) {
            Unit::firstOrCreate(['code' => $code], ['name' => $name]);
        }
        $u = Unit::pluck('id', 'code');

        // Master Supplier Tambahan
        $supSinar = Supplier::where('code', 'SUP-001')->firstOrFail();
        $supKabel = Supplier::where('code', 'SUP-002')->firstOrFail();
        $supPhilips = Supplier::firstOrCreate(['code' => 'SUP-003'], [
            'name' => 'PT Philips Lighting Indonesia',
            'phone' => '021-8899003',
            'address' => 'Kawasan Industri Pulogadung, Jakarta Timur',
        ]);
        $supBroco = Supplier::firstOrCreate(['code' => 'SUP-004'], [
            'name' => 'PT Broco & Schneider Distributor',
            'phone' => '021-6623344',
            'address' => 'Mangga Dua, Jakarta Barat',
        ]);
        Supplier::firstOrCreate(['code' => 'SUP-005'], [
            'name' => 'Glodok Perkakas & Alat Listrik',
            'phone' => '021-6288776',
            'address' => 'Hayam Wuruk, Glodok, Jakarta Barat',
        ]);

        try {
            // =========================================================================
            // 1. MODAL AWAL TAHUN (2 Januari 2026)
            // =========================================================================
            $openingDate = $today->lt(Carbon::create(2026, 1, 2))
                ? $today->toDateString()
                : '2026-01-02';
            Carbon::setTestNow(Carbon::parse("{$openingDate} 08:00:00"));
            Auth::login($owner);

            $this->postManual($journal, $openingDate, 'Setoran modal awal kas fisik toko Berkat Jaya', [
                ['account' => Accounts::KAS, 'debit' => 50_000_000],
                ['account' => Accounts::MODAL, 'credit' => 50_000_000],
            ]);

            $this->postManual($journal, $openingDate, 'Setoran modal awal rekening operasional toko (Bank)', [
                ['account' => Accounts::BANK, 'debit' => 350_000_000],
                ['account' => Accounts::MODAL, 'credit' => 350_000_000],
            ]);

            // =========================================================================
            // 2. MASTER PRODUK & SALDO AWAL PERSEDIAAN
            // =========================================================================
            $p = [];

            // --- KABEL LISTRIK ---
            $p['kbl_nym_2x15'] = $products->create([
                'sku' => 'KBL-NYM-2X15', 'name' => 'Kabel NYM 2x1.5mm Eterna (SNI)',
                'base_unit_id' => $u['M'], 'min_stock' => 100, 'base_selling_price' => 7500,
                'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 50, 'selling_price' => 350000]],
                'opening_qty' => 1000, 'opening_cost' => 5500, 'opening_date' => $openingDate,
            ]);

            $p['kbl_nym_2x25'] = $products->create([
                'sku' => 'KBL-NYM-2X25', 'name' => 'Kabel NYM 2x2.5mm Eterna (SNI)',
                'base_unit_id' => $u['M'], 'min_stock' => 100, 'base_selling_price' => 10500,
                'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 50, 'selling_price' => 495000]],
                'opening_qty' => 800, 'opening_cost' => 8000, 'opening_date' => $openingDate,
            ]);

            $p['kbl_nym_3x25'] = $products->create([
                'sku' => 'KBL-NYM-3X25', 'name' => 'Kabel NYM 3x2.5mm Supreme (SNI)',
                'base_unit_id' => $u['M'], 'min_stock' => 50, 'base_selling_price' => 16500,
                'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 50, 'selling_price' => 760000]],
                'opening_qty' => 500, 'opening_cost' => 12500, 'opening_date' => $openingDate,
            ]);

            $p['kbl_nya_1x15'] = $products->create([
                'sku' => 'KBL-NYA-1X15', 'name' => 'Kabel NYA 1x1.5mm Eterna Hitam',
                'base_unit_id' => $u['M'], 'min_stock' => 100, 'base_selling_price' => 3800,
                'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 100, 'selling_price' => 340000]],
                'opening_qty' => 1000, 'opening_cost' => 2800, 'opening_date' => $openingDate,
            ]);

            $p['kbl_twisted'] = $products->create([
                'sku' => 'KBL-TWIST-2X10', 'name' => 'Kabel Twisted SR 2x10mm Saluran Udara',
                'base_unit_id' => $u['M'], 'min_stock' => 100, 'base_selling_price' => 8000,
                'units' => [['unit_id' => $u['ROLL'], 'conversion_factor' => 100, 'selling_price' => 720000]],
                'opening_qty' => 800, 'opening_cost' => 5800, 'opening_date' => $openingDate,
            ]);

            // --- LAMPU & PENERANGAN ---
            $p['lmp_philips_8w'] = $products->create([
                'sku' => 'LMP-PHL-8W', 'name' => 'Lampu LED Philips MyCare 8W Putih',
                'base_unit_id' => $u['PCS'], 'min_stock' => 24, 'base_selling_price' => 36000,
                'units' => [['unit_id' => $u['DUS'], 'conversion_factor' => 12, 'selling_price' => 400000]],
                'opening_qty' => 240, 'opening_cost' => 28000, 'opening_date' => $openingDate,
            ]);

            $p['lmp_philips_12w'] = $products->create([
                'sku' => 'LMP-PHL-12W', 'name' => 'Lampu LED Philips MyCare 12W Putih',
                'base_unit_id' => $u['PCS'], 'min_stock' => 24, 'base_selling_price' => 49000,
                'units' => [['unit_id' => $u['DUS'], 'conversion_factor' => 12, 'selling_price' => 550000]],
                'opening_qty' => 240, 'opening_cost' => 39000, 'opening_date' => $openingDate,
            ]);

            $p['lmp_philips_19w'] = $products->create([
                'sku' => 'LMP-PHL-19W', 'name' => 'Lampu LED Philips MyCare 19W Putih',
                'base_unit_id' => $u['PCS'], 'min_stock' => 10, 'base_selling_price' => 78000,
                'units' => [['unit_id' => $u['DUS'], 'conversion_factor' => 10, 'selling_price' => 720000]],
                'opening_qty' => 150, 'opening_cost' => 60000, 'opening_date' => $openingDate,
            ]);

            $p['lmp_downlight_9w'] = $products->create([
                'sku' => 'LMP-DWN-9W', 'name' => 'Downlight LED Philips Meson 5 Inch 9W',
                'base_unit_id' => $u['PCS'], 'min_stock' => 12, 'base_selling_price' => 65000,
                'units' => [['unit_id' => $u['DUS'], 'conversion_factor' => 12, 'selling_price' => 720000]],
                'opening_qty' => 180, 'opening_cost' => 50000, 'opening_date' => $openingDate,
            ]);

            // --- SAKLAR & STOP KONTAK ---
            $p['skl_broco_single'] = $products->create([
                'sku' => 'SKL-BRC-SGL', 'name' => 'Saklar Tunggal Broco Gracio Cream',
                'base_unit_id' => $u['PCS'], 'min_stock' => 20, 'base_selling_price' => 17500,
                'units' => [['unit_id' => $u['BOX'], 'conversion_factor' => 10, 'selling_price' => 160000]],
                'opening_qty' => 250, 'opening_cost' => 13000, 'opening_date' => $openingDate,
            ]);

            $p['skl_broco_double'] = $products->create([
                'sku' => 'SKL-BRC-DBL', 'name' => 'Saklar Dobel Seri Broco Gracio Cream',
                'base_unit_id' => $u['PCS'], 'min_stock' => 20, 'base_selling_price' => 26000,
                'units' => [['unit_id' => $u['BOX'], 'conversion_factor' => 10, 'selling_price' => 240000]],
                'opening_qty' => 250, 'opening_cost' => 19500, 'opening_date' => $openingDate,
            ]);

            $p['stk_broco_arde'] = $products->create([
                'sku' => 'STK-BRC-ARD', 'name' => 'Stop Kontak Arde Broco Gracio Cream',
                'base_unit_id' => $u['PCS'], 'min_stock' => 30, 'base_selling_price' => 23000,
                'units' => [['unit_id' => $u['BOX'], 'conversion_factor' => 10, 'selling_price' => 210000]],
                'opening_qty' => 300, 'opening_cost' => 16500, 'opening_date' => $openingDate,
            ]);

            $p['stk_panasonic'] = $products->create([
                'sku' => 'STK-PAN-ARD', 'name' => 'Stop Kontak Arde Panasonic Wide Series',
                'base_unit_id' => $u['PCS'], 'min_stock' => 20, 'base_selling_price' => 33000,
                'units' => [['unit_id' => $u['BOX'], 'conversion_factor' => 10, 'selling_price' => 305000]],
                'opening_qty' => 200, 'opening_cost' => 25000, 'opening_date' => $openingDate,
            ]);

            $p['stk_colokan_male'] = $products->create([
                'sku' => 'STK-BRC-PLG', 'name' => 'Steker Colokan Arde Broco Putih',
                'base_unit_id' => $u['PCS'], 'min_stock' => 20, 'base_selling_price' => 14500,
                'units' => [['unit_id' => $u['BOX'], 'conversion_factor' => 20, 'selling_price' => 260000]],
                'opening_qty' => 200, 'opening_cost' => 11000, 'opening_date' => $openingDate,
            ]);

            // --- PENGAMAN & MCB ---
            $p['mcb_sch_4a'] = $products->create([
                'sku' => 'MCB-SCH-4A', 'name' => 'MCB Schneider Domae 1P 4A (900W)',
                'base_unit_id' => $u['PCS'], 'min_stock' => 12, 'base_selling_price' => 58000,
                'units' => [['unit_id' => $u['BOX'], 'conversion_factor' => 12, 'selling_price' => 650000]],
                'opening_qty' => 150, 'opening_cost' => 45000, 'opening_date' => $openingDate,
            ]);

            $p['mcb_sch_6a'] = $products->create([
                'sku' => 'MCB-SCH-6A', 'name' => 'MCB Schneider Domae 1P 6A (1300W)',
                'base_unit_id' => $u['PCS'], 'min_stock' => 12, 'base_selling_price' => 60000,
                'units' => [['unit_id' => $u['BOX'], 'conversion_factor' => 12, 'selling_price' => 670000]],
                'opening_qty' => 200, 'opening_cost' => 46000, 'opening_date' => $openingDate,
            ]);

            $p['mcb_sch_10a'] = $products->create([
                'sku' => 'MCB-SCH-10A', 'name' => 'MCB Schneider Domae 1P 10A (2200W)',
                'base_unit_id' => $u['PCS'], 'min_stock' => 12, 'base_selling_price' => 62000,
                'units' => [['unit_id' => $u['BOX'], 'conversion_factor' => 12, 'selling_price' => 690000]],
                'opening_qty' => 200, 'opening_cost' => 47000, 'opening_date' => $openingDate,
            ]);

            $p['box_mcb_4g'] = $products->create([
                'sku' => 'BOX-MCB-4G', 'name' => 'Box MCB Outbow Dexta 4 Group',
                'base_unit_id' => $u['PCS'], 'min_stock' => 10, 'base_selling_price' => 28000,
                'units' => [['unit_id' => $u['DUS'], 'conversion_factor' => 10, 'selling_price' => 250000]],
                'opening_qty' => 120, 'opening_cost' => 20000, 'opening_date' => $openingDate,
            ]);

            // --- PIPA, AKSESORIS & ISOLASI ---
            $p['pip_conduit_20'] = $products->create([
                'sku' => 'PIP-CND-20', 'name' => 'Pipa Conduit PVC 20mm Putih (3 Meter)',
                'base_unit_id' => $u['BATANG'], 'min_stock' => 30, 'base_selling_price' => 14000,
                'units' => [['unit_id' => $u['IKAT'], 'conversion_factor' => 10, 'selling_price' => 130000]],
                'opening_qty' => 300, 'opening_cost' => 10000, 'opening_date' => $openingDate,
            ]);

            $p['inbow_doos'] = $products->create([
                'sku' => 'ACC-INB-DOS', 'name' => 'Inbow Doos Saklar Broco PVC Hitam',
                'base_unit_id' => $u['PCS'], 'min_stock' => 50, 'base_selling_price' => 4500,
                'units' => [['unit_id' => $u['DUS'], 'conversion_factor' => 50, 'selling_price' => 200000]],
                'opening_qty' => 600, 'opening_cost' => 3200, 'opening_date' => $openingDate,
            ]);

            $p['isolasi_nitto'] = $products->create([
                'sku' => 'ISO-NIT-BLK', 'name' => 'Isolasi Listrik Nitto 2107 Hitam (20M)',
                'base_unit_id' => $u['PCS'], 'min_stock' => 30, 'base_selling_price' => 9500,
                'units' => [['unit_id' => $u['SLOP'], 'conversion_factor' => 10, 'selling_price' => 85000]],
                'opening_qty' => 300, 'opening_cost' => 7000, 'opening_date' => $openingDate,
            ]);

            // --- ALAT TEKNIK LISTRIK ---
            $p['alat_tespen'] = $products->create([
                'sku' => 'ALT-TSP-CHP', 'name' => 'Tespen Obeng Listrik Champion Asli',
                'base_unit_id' => $u['PCS'], 'min_stock' => 10, 'base_selling_price' => 18500,
                'units' => [['unit_id' => $u['LSN'], 'conversion_factor' => 12, 'selling_price' => 200000]],
                'opening_qty' => 120, 'opening_cost' => 14000, 'opening_date' => $openingDate,
            ]);

            $p['alat_tang'] = $products->create([
                'sku' => 'ALT-TNG-7IN', 'name' => 'Tang Kombinasi Listrik Tekiro 7 Inch',
                'base_unit_id' => $u['PCS'], 'min_stock' => 5, 'base_selling_price' => 69000,
                'opening_qty' => 50, 'opening_cost' => 53000, 'opening_date' => $openingDate,
            ]);

            $p['alat_multitester'] = $products->create([
                'sku' => 'ALT-MLT-DIG', 'name' => 'Digital Multitester Sanwa CD800a Original',
                'base_unit_id' => $u['PCS'], 'min_stock' => 2, 'base_selling_price' => 295000,
                'opening_qty' => 30, 'opening_cost' => 230000, 'opening_date' => $openingDate,
            ]);

            $baseUnit = fn (Product $prod) => $prod->units()->where('unit_id', $prod->base_unit_id)->firstOrFail();
            $customUnit = fn (Product $prod, string $code) => $prod->units()->where('unit_id', $u[$code])->firstOrFail();

            // =========================================================================
            // 3. SIMULASI TRANSAKSI BULAN HISTORIS (JANUARI 2026 s.d. BULAN SEBELUMNYA)
            // =========================================================================
            $cursor = Carbon::create(2026, 1, 1);
            while ($cursor->lt($currentMonthStart)) {
                $year = $cursor->year;
                $month = $cursor->month;
                $monthPad = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
                $monthName = $monthNames[$month];
                $daysInMonth = $cursor->daysInMonth;

                // A. Pengadaan Barang (PO) - Tanggal 4
                Auth::login($owner);
                $poDate = sprintf('%04d-%s-04', $year, $monthPad);
                Carbon::setTestNow(Carbon::parse("{$poDate} 09:30:00"));

                $supplier = match ($month % 4) {
                    1 => $supKabel,
                    2 => $supPhilips,
                    3 => $supBroco,
                    0 => $supSinar,
                };

                $poItems = match ($month % 4) {
                    1 => [
                        ['product_unit_id' => $customUnit($p['kbl_nym_2x15'], 'ROLL')->id, 'qty_ordered' => 10, 'unit_price' => 295000],
                        ['product_unit_id' => $customUnit($p['kbl_nym_2x25'], 'ROLL')->id, 'qty_ordered' => 8, 'unit_price' => 415000],
                        ['product_unit_id' => $customUnit($p['kbl_nya_1x15'], 'ROLL')->id, 'qty_ordered' => 6, 'unit_price' => 290000],
                    ],
                    2 => [
                        ['product_unit_id' => $customUnit($p['lmp_philips_8w'], 'DUS')->id, 'qty_ordered' => 15, 'unit_price' => 320000],
                        ['product_unit_id' => $customUnit($p['lmp_philips_12w'], 'DUS')->id, 'qty_ordered' => 15, 'unit_price' => 450000],
                        ['product_unit_id' => $customUnit($p['lmp_downlight_9w'], 'DUS')->id, 'qty_ordered' => 10, 'unit_price' => 580000],
                    ],
                    3 => [
                        ['product_unit_id' => $customUnit($p['skl_broco_single'], 'BOX')->id, 'qty_ordered' => 20, 'unit_price' => 125000],
                        ['product_unit_id' => $customUnit($p['skl_broco_double'], 'BOX')->id, 'qty_ordered' => 20, 'unit_price' => 180000],
                        ['product_unit_id' => $customUnit($p['stk_broco_arde'], 'BOX')->id, 'qty_ordered' => 20, 'unit_price' => 160000],
                        ['product_unit_id' => $customUnit($p['mcb_sch_6a'], 'BOX')->id, 'qty_ordered' => 10, 'unit_price' => 530000],
                        ['product_unit_id' => $customUnit($p['mcb_sch_10a'], 'BOX')->id, 'qty_ordered' => 10, 'unit_price' => 550000],
                    ],
                    0 => [
                        ['product_unit_id' => $customUnit($p['pip_conduit_20'], 'IKAT')->id, 'qty_ordered' => 25, 'unit_price' => 98000],
                        ['product_unit_id' => $customUnit($p['inbow_doos'], 'DUS')->id, 'qty_ordered' => 10, 'unit_price' => 155000],
                        ['product_unit_id' => $customUnit($p['isolasi_nitto'], 'SLOP')->id, 'qty_ordered' => 20, 'unit_price' => 68000],
                    ],
                };

                $po = $purchases->createOrder([
                    'supplier_id' => $supplier->id,
                    'order_date' => $poDate,
                    'notes' => "Pengadaan stok bulanan {$monthName} {$year}",
                    'items' => $poItems,
                ]);

                // Penerimaan Barang (GR) - Tanggal 6
                $recvDate = sprintf('%04d-%s-06', $year, $monthPad);
                Carbon::setTestNow(Carbon::parse("{$recvDate} 11:00:00"));
                Auth::login($admin);

                $poLines = $po->items()->get()->keyBy('id');
                $receiveData = [];
                foreach ($poLines as $itemId => $item) {
                    $reject = ($month === 2 || $month === 5) && $item === $poLines->first() ? 1 : 0;
                    $receiveData[$itemId] = [
                        'qty_received' => (float) $item->qty_ordered,
                        'qty_rejected' => $reject,
                    ];
                }
                $purchases->receive($po, $recvDate, $receiveData, 'Barang masuk dicek gudang, kondisi sesuai.');

                // Retur Pembelian (RB) - Bulan Maret & Agustus
                if (($month === 3 || $month === 8) && $po->items()->count() > 1) {
                    $retDate = sprintf('%04d-%s-08', $year, $monthPad);
                    Carbon::setTestNow(Carbon::parse("{$retDate} 14:00:00"));
                    Auth::login($owner);
                    $retItem = $po->items()->first();
                    if ($retItem->qtyReturnable() >= 1) {
                        $purchases->returnGoods(
                            $po,
                            $retDate,
                            [$retItem->id => 1],
                            'Salah kirim varian warna/tipe oleh supplier, diretur untuk potong utang.'
                        );
                    }
                }

                // Pembayaran Utang Supplier - Tanggal 12
                $payDate = sprintf('%04d-%s-12', $year, $monthPad);
                Carbon::setTestNow(Carbon::parse("{$payDate} 15:30:00"));
                Auth::login($owner);
                $poFresh = $po->fresh();
                if ($poFresh->outstandingAmount() > 0) {
                    $payAmount = ($month % 2 === 0)
                        ? $poFresh->outstandingAmount()
                        : round($poFresh->outstandingAmount() * 0.75, 2);

                    if ($payAmount > 0) {
                        $purchases->pay(
                            $poFresh,
                            $payDate,
                            $payAmount,
                            $bank,
                            "Pembayaran faktur PO {$po->po_number} via Transfer Bank"
                        );
                    }
                }

                // B. Penjualan POS Reguler Sepanjang Bulan (hindari tumpang tindih dengan 7 hari terakhir)
                Auth::login($cashier);
                foreach ([3, 6, 9, 13, 16, 20, 23, 27] as $day) {
                    $saleDay = Carbon::create($year, $month, $day);
                    if ($saleDay->gte($sevenDaysStart)) {
                        continue;
                    }
                    $dayPad = str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                    $compact = $saleDay->format('Ymd');

                    // 1. Transaksi Retail Pagi
                    Carbon::setTestNow(Carbon::parse(sprintf('%04d-%s-%s 10:15:00', $year, $monthPad, $dayPad)));
                    $method1 = ($day % 3 === 0) ? 'qris' : 'cash';
                    $sales->checkout([
                        ['product_unit_id' => $baseUnit($p['kbl_nym_2x15'])->id, 'qty' => rand(5, 11)],
                        ['product_unit_id' => $baseUnit($p['lmp_philips_8w'])->id, 'qty' => rand(1, 3)],
                        ['product_unit_id' => $baseUnit($p['stk_broco_arde'])->id, 'qty' => rand(2, 4)],
                        ['product_unit_id' => $baseUnit($p['isolasi_nitto'])->id, 'qty' => rand(1, 2)],
                    ], $method1, 500000, $method1 === 'qris' ? "QRIS-{$compact}-01" : null);

                    // 2. Transaksi Sore
                    Carbon::setTestNow(Carbon::parse(sprintf('%04d-%s-%s 14:45:00', $year, $monthPad, $dayPad)));
                    $method2 = ($day % 2 === 0) ? 'qris' : 'cash';
                    $sales->checkout([
                        ['product_unit_id' => $baseUnit($p['lmp_philips_12w'])->id, 'qty' => rand(2, 4)],
                        ['product_unit_id' => $baseUnit($p['skl_broco_single'])->id, 'qty' => rand(2, 4)],
                        ['product_unit_id' => $baseUnit($p['skl_broco_double'])->id, 'qty' => rand(1, 2)],
                        ['product_unit_id' => $baseUnit($p['mcb_sch_6a'])->id, 'qty' => rand(1, 2)],
                        ['product_unit_id' => $baseUnit($p['inbow_doos'])->id, 'qty' => rand(3, 6)],
                    ], $method2, 500000, $method2 === 'qris' ? "QRIS-{$compact}-02" : null);

                    // 3. Transaksi Grosir / Kontraktor (kelipatan 6)
                    if ($day % 6 === 0) {
                        Carbon::setTestNow(Carbon::parse(sprintf('%04d-%s-%s 16:20:00', $year, $monthPad, $dayPad)));
                        $sales->checkout([
                            ['product_unit_id' => $customUnit($p['kbl_nym_2x15'], 'ROLL')->id, 'qty' => 1],
                            ['product_unit_id' => $customUnit($p['pip_conduit_20'], 'IKAT')->id, 'qty' => 1],
                            ['product_unit_id' => $customUnit($p['stk_broco_arde'], 'BOX')->id, 'qty' => 1],
                        ], 'transfer', 0, "TRF-BCA-{$compact}-03");
                    }

                    // 4. Simulasi Void Penjualan (Bulan 4 & 9)
                    if (($month === 4 && $day === 16) || ($month === 9 && $day === 20)) {
                        $voidSale = $sales->checkout([
                            ['product_unit_id' => $baseUnit($p['alat_tespen'])->id, 'qty' => 2],
                            ['product_unit_id' => $baseUnit($p['alat_tang'])->id, 'qty' => 1],
                        ], 'cash', 200000);

                        Carbon::setTestNow(Carbon::parse(sprintf('%04d-%s-%s 16:35:00', $year, $monthPad, $dayPad)));
                        Auth::login($owner);
                        $sales->void($voidSale, 'Pembatalan kasir: Pelanggan salah membawa barang dan membatalkan pembelian.');
                        Auth::login($cashier);
                    }
                }

                // C. Beban Operasional Bulanan & Prive Pemilik (Jurnal Manual)
                Auth::login($owner);

                $expDate1 = sprintf('%04d-%s-10', $year, $monthPad);
                Carbon::setTestNow(Carbon::parse("{$expDate1} 13:00:00"));
                $expAmount1 = rand(750000, 950000);
                $this->postManual($journal, $expDate1, "Beban Listrik PLN, PDAM & Internet Toko ({$monthName} {$year})", [
                    ['account' => Accounts::BEBAN_OPERASIONAL, 'debit' => $expAmount1],
                    ['account' => Accounts::BANK, 'credit' => $expAmount1],
                ]);

                $expDate2 = sprintf('%04d-%s-15', $year, $monthPad);
                Carbon::setTestNow(Carbon::parse("{$expDate2} 17:00:00"));
                $expAmount2 = rand(350000, 500000);
                $this->postManual($journal, $expDate2, "Biaya operasional toko, ATK struk kasir & kebersihan ({$monthName})", [
                    ['account' => Accounts::BEBAN_OPERASIONAL, 'debit' => $expAmount2],
                    ['account' => Accounts::KAS, 'credit' => $expAmount2],
                ]);

                $salaryDay = min(28, $daysInMonth);
                $salaryDate = sprintf('%04d-%s-%s', $year, $monthPad, str_pad((string) $salaryDay, 2, '0', STR_PAD_LEFT));
                Carbon::setTestNow(Carbon::parse("{$salaryDate} 17:30:00"));
                $this->postManual($journal, $salaryDate, "Gaji staf kasir & admin gudang ({$monthName} {$year})", [
                    ['account' => Accounts::BEBAN_OPERASIONAL, 'debit' => 5_000_000],
                    ['account' => Accounts::BANK, 'credit' => 5_000_000],
                ]);

                if (in_array($month, [3, 6, 9], true)) {
                    $priveDate = sprintf('%04d-%s-28', $year, $monthPad);
                    Carbon::setTestNow(Carbon::parse("{$priveDate} 18:00:00"));
                    $this->postManual($journal, $priveDate, "Penarikan Prive Pemilik Toko Triwulan ({$monthName} {$year})", [
                        ['account' => Accounts::PRIVE, 'debit' => 8_000_000],
                        ['account' => Accounts::BANK, 'credit' => 8_000_000],
                    ]);
                }

                $cursor->addMonth();
            }

            // =========================================================================
            // 4. BULAN BERJALAN & 7 HARI TERAKHIR (KRONOLOGIS HINGGA $today)
            // =========================================================================
            $maxOffset = (int) $currentMonthStart->diffInDays($today);
            $dPo = $currentMonthStart->copy();
            $dGr = $currentMonthStart->copy()->addDays(min(1, $maxOffset));
            $dRet = $currentMonthStart->copy()->addDays(min(2, $maxOffset));
            $dPay = $currentMonthStart->copy()->addDays(min(3, $maxOffset));
            $dExp = $currentMonthStart->copy()->addDays(min(4, $maxOffset));

            $currentMonthName = $monthNames[$today->month];
            $timelineStart = $sevenDaysStart->lt($currentMonthStart) ? $sevenDaysStart->copy() : $currentMonthStart->copy();

            $poCurrent = null;
            $nym15PoItem = null;
            $dayIndex = 0;

            for ($d = $timelineStart->copy(); $d->lte($today); $d->addDay(), $dayIndex++) {
                $dateStr = $d->toDateString();
                $compact = $d->format('Ymd');

                // 4A. PO Kabel (ROLL) Bulan Berjalan
                if ($d->isSameDay($dPo)) {
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 09:00:00"));
                    Auth::login($owner);

                    $poCurrent = $purchases->createOrder([
                        'supplier_id' => $supKabel->id,
                        'order_date' => $dateStr,
                        'notes' => "Pengadaan kabel rol bulan {$currentMonthName} {$today->year}",
                        'items' => [
                            ['product_unit_id' => $customUnit($p['kbl_nym_2x15'], 'ROLL')->id, 'qty_ordered' => 6, 'unit_price' => 295000],
                            ['product_unit_id' => $customUnit($p['kbl_nym_2x25'], 'ROLL')->id, 'qty_ordered' => 4, 'unit_price' => 415000],
                        ],
                    ]);
                    $nym15PoItem = $poCurrent->items()
                        ->where('product_unit_id', $customUnit($p['kbl_nym_2x15'], 'ROLL')->id)
                        ->firstOrFail();
                }

                // 4B. Penerimaan Barang (GR) PO Kabel Bulan Berjalan
                if ($d->isSameDay($dGr) && $poCurrent) {
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 10:30:00"));
                    Auth::login($admin);

                    $receiveLines = [];
                    foreach ($poCurrent->items as $poItem) {
                        $receiveLines[$poItem->id] = [
                            'qty_received' => (float) $poItem->qty_ordered,
                            'qty_rejected' => 0,
                        ];
                    }
                    $purchases->receive($poCurrent, $dateStr, $receiveLines, 'Seluruh rol kabel diterima dan dilabeli SKU batch.');
                }

                // 4C. Retur Pembelian ROLL dengan Pemilihan Batch Eksplisit (AD_04 / SD_04)
                if ($d->isSameDay($dRet) && $poCurrent && $nym15PoItem) {
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 13:30:00"));
                    Auth::login($owner);

                    $batchToReturn = ProductBatch::where('purchase_order_item_id', $nym15PoItem->id)
                        ->where('status', 'active')
                        ->where('remaining_qty', 50)
                        ->orderBy('id')
                        ->firstOrFail();

                    $purchases->returnGoods(
                        $poCurrent,
                        $dateStr,
                        [$nym15PoItem->id => 1],
                        'Isolasi luar rol cacat pabrik saat dibuka, diretur sesuai batch fisik.',
                        [$nym15PoItem->id => [$batchToReturn->id]],
                    );
                }

                // 4D. Pembayaran Sebagian 50% agar ada Sisa Utang Aktif di Buku Utang Supplier
                if ($d->isSameDay($dPay) && $poCurrent) {
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 14:00:00"));
                    Auth::login($owner);

                    $poFresh = $poCurrent->fresh();
                    $halfAmount = round($poFresh->outstandingAmount() * 0.5, 2);
                    if ($halfAmount > 0) {
                        $purchases->pay(
                            $poFresh,
                            $dateStr,
                            $halfAmount,
                            $bank,
                            "Pembayaran DP 50% PO {$poCurrent->po_number} via Transfer Bank"
                        );
                    }
                }

                // 4E. Beban Operasional Bulan Berjalan (Jurnal Umum Manual)
                if ($d->isSameDay($dExp)) {
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 16:00:00"));
                    Auth::login($owner);

                    $this->postManual($journal, $dateStr, "Beban Listrik PLN, PDAM & Internet Toko ({$currentMonthName} {$today->year})", [
                        ['account' => Accounts::BEBAN_OPERASIONAL, 'debit' => 850_000],
                        ['account' => Accounts::BANK, 'credit' => 850_000],
                    ]);

                    $this->postManual($journal, $dateStr, "Biaya operasional harian, ATK & perlengkapan kasir ({$currentMonthName} {$today->year})", [
                        ['account' => Accounts::BEBAN_OPERASIONAL, 'debit' => 420_000],
                        ['account' => Accounts::KAS, 'credit' => 420_000],
                    ]);
                }

                // 4F. Transaksi POS Harian 7 Hari Terakhir (mengisi grafik 7 hari & KPI hari ini)
                if ($d->gte($sevenDaysStart)) {
                    Auth::login($cashier);

                    // Transaksi 1 (Pagi): variasi Tunai & QRIS
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 09:45:00"));
                    $methodMorning = ($dayIndex % 2 === 0) ? 'cash' : 'qris';
                    $sales->checkout([
                        ['product_unit_id' => $baseUnit($p['kbl_nym_2x25'])->id, 'qty' => 8],
                        ['product_unit_id' => $baseUnit($p['lmp_philips_8w'])->id, 'qty' => 2],
                        ['product_unit_id' => $baseUnit($p['stk_panasonic'])->id, 'qty' => 2],
                        ['product_unit_id' => $baseUnit($p['isolasi_nitto'])->id, 'qty' => 2],
                    ], $methodMorning, 500000, $methodMorning === 'qris' ? "QRIS-{$compact}-01" : null);

                    // Transaksi 2 (Siang): variasi Transfer Bank & QRIS dengan payment_reference
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 14:30:00"));
                    $methodNoon = ($dayIndex % 2 === 0) ? 'transfer' : 'qris';
                    $refNoon = $methodNoon === 'transfer'
                        ? "TRF-BCA-{$compact}-02"
                        : "QRIS-{$compact}-02";
                    $sales->checkout([
                        ['product_unit_id' => $baseUnit($p['lmp_philips_12w'])->id, 'qty' => 3],
                        ['product_unit_id' => $baseUnit($p['mcb_sch_10a'])->id, 'qty' => 2],
                        ['product_unit_id' => $baseUnit($p['skl_broco_single'])->id, 'qty' => 3],
                        ['product_unit_id' => $baseUnit($p['inbow_doos'])->id, 'qty' => 4],
                    ], $methodNoon, 0, $refNoon);
                }

                // 4G. Showcase Hari Ini: Potong Rol -> Void Penjualan -> Write-off Parsial & Penuh
                if ($d->isSameDay($today)) {
                    // 1) Potong 46m dari 1 rol utuh kbl_nym_2x15 agar tersisa 4m untuk didemokan write-off penuh
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 15:10:00"));
                    Auth::login($cashier);
                    $batchForFullWriteOff = ProductBatch::where('product_id', $p['kbl_nym_2x15']->id)
                        ->where('status', 'active')
                        ->where('remaining_qty', 50)
                        ->orderByDesc('id')
                        ->firstOrFail();

                    $sales->checkout([
                        ['product_unit_id' => $baseUnit($p['kbl_nym_2x15'])->id, 'product_batch_id' => $batchForFullWriteOff->id, 'qty' => 46],
                    ], 'cash', 400000);

                    // 2) Void Penjualan Bulan Berjalan (badge merah Void & jurnal pembalik langsung tampil)
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 15:30:00"));
                    $voidSaleCurrent = $sales->checkout([
                        ['product_unit_id' => $baseUnit($p['alat_tespen'])->id, 'qty' => 2],
                        ['product_unit_id' => $baseUnit($p['alat_tang'])->id, 'qty' => 1],
                    ], 'cash', 150000);

                    Carbon::setTestNow(Carbon::parse("{$dateStr} 15:45:00"));
                    Auth::login($owner);
                    $sales->void($voidSaleCurrent, 'Pelanggan salah pilih tipe tang kombinasi, transaksi dibatalkan.');

                    // 3) Write-off Parsial (3m dari rol utuh kbl_nym_2x25 -> status tetap 'active')
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 16:00:00"));
                    $partialWriteOffBatch = ProductBatch::where('product_id', $p['kbl_nym_2x25']->id)
                        ->where('status', 'active')
                        ->where('remaining_qty', '>=', 10)
                        ->orderByDesc('id')
                        ->firstOrFail();

                    $products->writeOffBatch(
                        $partialWriteOffBatch,
                        3,
                        'Ujung kabel 3 meter lecet terjepit rak gudang',
                        $dateStr,
                    );

                    // 4) Write-off Penuh hingga habis (sisa 4m pada rol kbl_nym_2x15 -> status menjadi 'written_off')
                    Carbon::setTestNow(Carbon::parse("{$dateStr} 16:10:00"));
                    $products->writeOffBatch(
                        $batchForFullWriteOff->fresh(),
                        4,
                        'Sisa potongan pendek 4 meter cacat tekuk & tidak layak jual',
                        $dateStr,
                    );
                }
            }
        } finally {
            Carbon::setTestNow(null);
            Auth::logout();
        }

        $this->command?->info("Seeding lengkap (Januari 2026 - {$today->translatedFormat('d F Y')}) BERHASIL!");
    }

    /**
     * @param  array<int, array{account: string, debit?: float|int, credit?: float|int, memo?: string|null}>  $lines
     */
    private function postManual(JournalService $journal, string $date, string $description, array $lines): void
    {
        DB::transaction(fn () => $journal->post($date, $description, $lines, null, null, 'manual'));
    }
}
