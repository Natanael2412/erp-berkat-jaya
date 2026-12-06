# ERP Berkat Jaya — Sistem Informasi Akuntansi & POS Toko Listrik

Sistem Informasi Akuntansi & ERP berbasis web untuk operasional **Toko Listrik Berkat Jaya**, dibangun menggunakan **Laravel 13**, **Blade**, **Alpine.js**, **Tailwind CSS**, **Vite**, dan **MySQL 8.4**.

Dirancang dengan prinsip:
- **Double-Entry Accounting (SAK EMKM):** Seluruh jurnal akuntansi diposting atomik melalui `JournalService::post()` di dalam `DB::transaction()`, bersifat *immutable* (tidak dapat diubah/dihapus; koreksi dilakukan via jurnal pembalik).
- **Perpetual Moving Average:** HPP dihitung otomatis pada setiap penerimaan/retur barang; saldo buku besar akun `1-1300` (Persediaan Barang Dagang) senantiasa rekonsiliatif terhadap nilai kartu stok `SUM(current_stock * current_hpp)`.
- **Multi-Satuan Grosir & Eceran:** Satu produk mendukung satuan dasar (mis. `Meter`, `Pcs`, `Batang`) dan beberapa satuan grosir (mis. `Roll`, `Box`, `Dus`, `Ikat`) dengan faktor konversi dan harga jual terpisah.
- **Pelacakan Batch Rol Fisik (`product_batches`):** Setiap rol kabel dicatat sebagai entitas fisik terpisah (`SKU-ROL001`, dst.) untuk mencegah pemotongan lintas rol saat checkout POS, mendukung retur per batch/GR, serta fitur *write-off* stok rusak/susut.

---

## Arsitektur Database (19 Tabel Bisnis Inti)

Struktur basis data disinkronkan 100% dengan ERD 19 tabel bisnis:

| Domain | Tabel Bisnis | Jumlah |
| :--- | :--- | :---: |
| **Master & Pengguna** | `users`, `units`, `suppliers`, `products`, `product_units`, `product_batches` | 6 |
| **Inti Akuntansi** | `accounts`, `journals`, `journal_lines` | 3 |
| **Pembelian & Utang** | `purchase_orders`, `purchase_order_items`, `goods_receipts`, `goods_receipt_items`, `purchase_returns`, `purchase_return_items`, `supplier_payments` | 7 |
| **Penjualan & Kartu Stok** | `sales`, `sale_items`, `stock_movements` | 3 |
| **Total Tabel Bisnis Inti** | | **19** |

> **Tabel Pendukung Sistem:** `document_sequences` (penomoran dokumen otomatis anti-*race condition*) serta tabel standar infrastruktur Laravel (`migrations`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`).

---

## Matriks Hak Akses (3 Role)

| Role | Kode | Hak Akses & Tanggung Jawab |
| :--- | :---: | :--- |
| **Pemilik Toko** | `owner` | Akses penuh seluruh modul: Dashboard Keuangan, Buat/Tutup/Batalkan PO, Pembayaran Utang Supplier (+ upload bukti transfer), Void Penjualan (otomatis membuat jurnal pembalik & mengembalikan stok/batch), Kelola Pengguna, Kelola Bagan Akun (COA), Input Jurnal Umum Manual, serta 6 Laporan Keuangan + Export CSV & Cetak. |
| **Admin Persediaan** | `admin` | Operasional gudang & persediaan: Dashboard Operasional, Master Satuan, Master Supplier, Master Produk & Multi-Satuan, Daftar & Detail PO, Penerimaan Barang / Kurasi (`GR`), Retur Pembelian per Batch/GR, Write-off Batch, Kartu Stok (+ filter tanggal), serta Riwayat Penjualan & Cetak Invoice A4. |
| **Kasir (POS)** | `cashier` | Transaksi kasir Point of Sales (POS): katalog pencarian cepat & scan SKU/Batch Rol, pemilihan satuan & rol fisik spesifik, metode pembayaran Tunai / Transfer Bank / QRIS (+ No. Referensi), dan cetak struk thermal. |

---

## Daftar Modul & Fitur Lengkap

1. **Dashboard & Monitoring:**
   - KPI real-time (Kas & Bank, Laba Bersih Hari Ini & Bulan Ini, Nilai Persediaan vs Utang Usaha, grafik penjualan 7 hari, peringatan selisih buku besar vs kartu stok) khusus Pemilik Toko.
   - Daftar stok menipis (`current_stock <= min_stock`) dan PO aktif (`Ordered` / `Diterima Sebagian`).
2. **Modul Persediaan:**
   - Master **Satuan**, **Supplier**, dan **Produk Multi-Satuan** (dukungan saldo awal persediaan otomatis dijurnal `Persediaan (D) / Modal Pemilik (K)`).
   - **Daftar Batch Rol Fisik** (`active`, `exhausted`, `written_off`) lengkap dengan aksi **Write-off Batch** (jurnal otomatis `5-1300 Beban Write-off Persediaan (D)` / `1-1300 Persediaan (K)` pada HPP Moving Average).
   - **Kartu Stok (`stock_movements`)** dengan filter rentang tanggal (`from`–`to`) untuk seluruh jenis mutasi (`opening`, `purchase`, `purchase_return`, `sale`, `sale_void`, `write_off`).
3. **Modul Pembelian (Inbound & Utang Supplier):**
   - **Purchase Order (`PO`)** dengan status `Ordered` (`open`), `Diterima Sebagian` (`partial`), `Selesai` (`completed`), dan `Dibatalkan` (`cancelled`).
   - **Penerimaan Barang (`GR`)** dengan inspeksi qty diterima vs ditolak (barang ditolak tidak masuk stok/utang) dan pembuatan otomatis batch rol fisik untuk satuan `ROLL`.
   - **Retur Pembelian (`RB`)** dengan pemilihan eksplisit **GR & Batch Rol utuh** (batch yang sudah terpotong di POS otomatis dinonaktifkan dan ditolak di server).
   - **Pembayaran Utang Supplier (`BYR`)** mendukung cicilan/pelunasan dari akun Kas/Bank aktif lengkap dengan unggah bukti transfer (`JPG`/`PNG`/`PDF`, maks. 2 MB).
4. **Modul Point of Sales (POS) & Riwayat Penjualan:**
   - Antarmuka kasir dengan shortcut keyboard (`F2` checkout, `F4` pencarian, `Esc` kosongkan keranjang), validasi kuantitas bilangan bulat, proteksi anti-potong lintas rol, input opsional **No. Referensi (Transfer/QRIS)**, cetak **Struk Thermal**, dan cetak **Invoice A4** (identitas toko dibaca dari `config/store.php`).
   - **Void Penjualan** (khusus Owner) mengembalikan stok produk, memulihkan status batch `exhausted` menjadi `active`, dan membuat jurnal pembalik otomatis.
5. **Modul Akuntansi & Pelaporan (SAK EMKM):**
   - **Kelola Bagan Akun (COA):** CRUD akun dengan proteksi 13 akun sistem bawaan (`isSystemAccount()`) dan penguncian kode/tipe/saldo normal akun yang sudah bertransaksi.
   - **Input Jurnal Umum Manual:** Pencatatan setoran modal, prive, beban operasional, dan penyesuaian akuntansi lainnya dengan validasi ketat keseimbangan Total Debit = Total Kredit (`source_type = 'manual'`).
   - **6 Laporan Keuangan Real-Time** (100% diturunkan dari `journal_lines`), seluruhnya mendukung **Cetak (`@media print`)** dan **Export CSV (`?export=csv`, UTF-8 BOM untuk Excel)**:
     1. Jurnal Umum
     2. Buku Besar (Ledger)
     3. Neraca Saldo (Trial Balance)
     4. Laporan Laba Rugi (Income Statement)
     5. Laporan Posisi Keuangan (Neraca / Balance Sheet)
     6. Buku Utang Supplier + Rekonsiliasi terhadap akun `2-1100` (Utang Usaha)

---

## Panduan Instalasi & Demo Lokal (Laragon / MySQL)

### 1. Prasyarat Sistem
- **PHP >= 8.4.1** dengan ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `gd`.
- **MySQL >= 8.0** (diuji pada MySQL 8.4.3 di Laragon).
- **Composer >= 2.x** dan **Node.js >= 20.x** + **npm**.
- **Catatan Laragon Windows:** Jika menggunakan PHP 8.4 versi **NTS (*Non-Thread-Safe*)**, aktifkan web server **Nginx** (dengan SSL `443` bila ingin `https://erp-berkat-jaya.test`) di *Preferences → Services & Ports*. Jika ingin memakai **Apache**, gunakan PHP 8.4 versi **TS (*Thread-Safe*)**, atau jalankan `php artisan serve`.

### 2. Instalasi & Konfigurasi
```bash
# 1. Instal dependensi PHP & Frontend
composer install
npm install
npm run build

# 2. Salin konfigurasi lingkungan & generate APP_KEY
cp .env.example .env
php artisan key:generate

# 3. Buat symlink storage publik (untuk tampilan bukti pembayaran supplier)
php artisan storage:link
```

Pastikan konfigurasi database di `.env` sesuai dengan MySQL lokal Anda:
```env
APP_URL=http://erp-berkat-jaya.test
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=erp_berkat_jaya
DB_USERNAME=root
DB_PASSWORD=
```
*(Pastikan database `erp_berkat_jaya` sudah dibuat di MySQL, misalnya melalui HeidiSQL/phpMyAdmin dengan `CREATE DATABASE erp_berkat_jaya;`.)*

### 3. Migrasi & Pilihan Seeder Demo

Tersedia dua skenario seeder (seluruhnya memproses transaksi lewat service asli sehingga jurnal, kartu stok, dan batch rol 100% konsisten):

- **Opsi A — Demo Bulan Berjalan *(Disarankan untuk Demo Langsung)*:**
  ```bash
  php artisan migrate:fresh --seed
  php artisan db:seed --class=DemoSeeder
  ```
  Menyiapkan modal awal, 4 produk contoh (termasuk kabel rol fisik), PO + GR parsial/reject + retur + cicilan, transaksi POS (tunai, QRIS, void), dan beban operasional pada bulan berjalan sehingga Dashboard dan Laporan langsung berisi data aktif hari ini.

- **Opsi B — Simulasi 1 Tahun Penuh (Januari 2026 hingga Hari Ini):**
  ```bash
  php artisan migrate:fresh --seed
  php artisan db:seed --class=FullYear2026Seeder
  ```
  Mensimulasikan siklus bisnis lengkap dari Januari 2026 hingga tanggal hari ini (pengadaan bulanan, penerimaan, retur eksplisit per batch, cicilan/pelunasan utang aktif, penjualan 7 hari terakhir, void bulan berjalan, write-off parsial & penuh, beban bulanan, dan prive triwulanan).

### 4. Akun Login Default (`DatabaseSeeder`)

| Role | Nama | Email | Password |
| :--- | :--- | :--- | :--- |
| **Pemilik Toko** (`owner`) | Pemilik Toko | `owner@toko.com` | `password` |
| **Admin Persediaan** (`admin`) | Admin Gudang | `admin@toko.com` | `password` |
| **Kasir (POS)** (`cashier`) | Kasir Toko | `kasir@toko.com` | `password` |

### 5. Menjalankan Pengujian Otomatis (PHPUnit)

Pengujian berjalan terisolasi menggunakan SQLite `:memory:` (konfigurasi pada `phpunit.xml`):
```bash
php artisan test
```
Mencakup integritas akuntansi double-entry, HPP Moving Average, konversi multi-satuan, pelacakan & write-off batch rol fisik, retur pembelian eksplisit per batch, jurnal manual, proteksi COA sistem, RBAC 3 role, upload bukti bayar, serta export CSV 6 laporan.
