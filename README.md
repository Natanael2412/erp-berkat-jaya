# ERP Berkat Jaya - Toko Listrik & Material

Sistem ERP berbasis web untuk manajemen operasional Toko Listrik & Material Berkat Jaya (Point of Sale, Multi-Satuan, Batch/Rol Kabel, Pembelian, Hutang/Piutang, Kas/Bank, dan Akuntansi SAK EMKM). Dibangun dengan Laravel 12, Tailwind CSS, Alpine.js, dan Vite.

---

## Panduan Instalasi & Menjalankan di Laragon (Windows)

### 1. Prasyarat Sistem
- **Laragon** (WAMP/LEMP stack) terinstal di `C:\laragon` atau `D:\laragon`.
- **PHP** versi `>= 8.4` (aktifkan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`).
- **MySQL** versi `>= 8.0` (standar Laragon pada port 3306).
- **Node.js** versi `>= 20.x` & **npm**.
- **Composer** versi `>= 2.x`.

---

### 2. Penempatan Proyek
Pastikan folder proyek diletakkan di dalam direktori `www` Laragon, contohnya:
```text
C:\laragon\www\erp-berkat-jaya
```
atau
```text
D:\laragon\www\erp-berkat-jaya
```

---

### 3. Menyalakan Layanan Laragon
1. Buka aplikasi **Laragon**.
2. Klik tombol **"Start All"** untuk menjalankan layanan **Apache** dan **MySQL**.
3. *(Opsional)* Laragon akan secara otomatis membuat virtual host untuk domain lokal:
   ```text
   http://erp-berkat-jaya.test
   ```

---

### 4. Konfigurasi Lingkungan (`.env`)
Salin file `.env.example` menjadi `.env` jika belum ada:
```bash
cp .env.example .env
```

Pastikan variabel penting di `.env` telah disesuaikan untuk Laragon (menggunakan HTTP dan tanpa password MySQL standar):
```env
APP_NAME="Berkat Jaya"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://erp-berkat-jaya.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=erp_berkat_jaya
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false
```

> **Catatan Penting:** Gunakan `http://` (bukan `https://`) dan pastikan `SESSION_SECURE_COOKIE=false` agar session login & proteksi CSRF berjalan normal di HTTP lokal Laragon tanpa error 419.

---

### 5. Pembuatan Database Otomatis
Jalankan script helper PDO untuk membuat database MySQL secara otomatis:
```bash
php create_db.php
```
Script ini akan membuat database `erp_berkat_jaya` dengan charset `utf8mb4_unicode_ci` di MySQL Laragon jika belum ada.

---

### 6. Migrasi dan Seeding Data
Jalankan pembersihan cache konfigurasi, pembuatan tabel, dan pengisian data awal:
```bash
php artisan config:clear
php artisan migrate:fresh --seed
```

*(Opsional)* Untuk mengisi data transaksi simulasi lengkap satu tahun (demo produk, pembelian, POS, mutasi kas):
```bash
php artisan db:seed --class=DemoSeeder
```

---

### 7. Kompilasi Aset Frontend (Tailwind / Vite)
Build aset frontend agar siap disajikan langsung lewat web server Apache tanpa harus menyalakan dev server terus-menerus:
```bash
npm run build
```

Jika ingin melakukan pengembangan frontend secara realtime dengan Hot Module Replacement (HMR):
```bash
npm run dev
```

---

### 8. Mengakses Aplikasi & Database

#### Akses Aplikasi Web:
- **Virtual Host Laragon:** Buka browser dan kunjungi [http://erp-berkat-jaya.test](http://erp-berkat-jaya.test)
- **Alternatif (Artisan Serve):**
  ```bash
  php artisan serve
  ```
  Lalu buka [http://localhost:8000](http://localhost:8000)

#### Akun Login Default (Seeder):
| Peran (Role) | Email | Password Default |
| :--- | :--- | :--- |
| **Pemilik Toko (Owner)** | `owner@toko.com` | `password` |
| **Admin Gudang** | `admin@toko.com` | `password` |
| **Kasir Toko** | `kasir@toko.com` | `password` |

#### Manajemen Database:
- **phpMyAdmin:** Akses via browser di `http://localhost/phpmyadmin`
- **HeidiSQL:** Klik kanan pada antarmuka Laragon > **MySQL** > **HeidiSQL** (Host: `127.0.0.1`, Port: `3306`, User: `root`, Password: *(kosong)*).
