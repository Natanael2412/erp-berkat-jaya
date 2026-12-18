# Panduan Deploy ERP Berkat Jaya ke Hostinger Shared Hosting

Aplikasi ini dibangun dengan **Laravel 13**, **Tailwind CSS + Alpine.js (Vite 8)**, **DomPDF**, dan **MySQL/MariaDB**. Aset frontend (`public/build/`) sudah disertakan langsung di repositori Git sehingga **tidak memerlukan Node.js / `npm` di server Hostinger**.

---

## 1. Prasyarat di hPanel Hostinger

Sebelum deploy kode, siapkan 4 hal berikut di **hPanel Hostinger**:

1. **Aktifkan PHP 8.4** *(Wajib — Laravel 13 / Symfony 8 membutuhkan PHP >= 8.4.1)*:
   - Masuk ke **hPanel → Websites → Manage → Advanced → PHP Configuration**.
   - Pilih **PHP 8.4** lalu klik **Update**.
   - Pastikan ekstensi berikut aktif di tab *PHP Extensions*: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `curl`, `xml`, `zip`, `bcmath`, `intl`.
2. **Buat Database MySQL**:
   - Masuk ke **hPanel → Databases → Management**.
   - Buat database baru + user + password. Catat nilai `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` (biasanya berawalan `u123456789_...`).
3. **Aktifkan SSL (HTTPS)**:
   - Masuk ke **hPanel → Security → SSL** dan pastikan sertifikat SSL aktif + *Force HTTPS* nyala.
4. **Aktifkan SSH Access** *(untuk Metode A — tersedia di paket Premium & Business)*:
   - Masuk ke **hPanel → Advanced → SSH Access**, aktifkan SSH, lalu catat host, port (`65002`), dan username SSH Anda.

---

## 2. Pilih Metode Deploy

### Metode A — Via SSH di Luar `public_html` *(Direkomendasikan & Paling Aman)*

Dengan metode ini, file `.env`, `vendor/`, `storage/`, dan kode sumber berada **di luar** folder publik `public_html`.

1. Login SSH ke Hostinger:
   ```bash
   ssh -p 65002 u123456789@IP_ATAU_DOMAIN_ANDA
   ```
2. Masuk ke folder domain Anda dan clone repositori GitHub:
   ```bash
   cd ~/domains/domain-anda.com
   git clone https://github.com/Natanael2412/erp-berkat-jaya.git erp-berkat-jaya
   ```
3. Ganti folder `public_html` kosong bawaan menjadi symlink ke `erp-berkat-jaya/public`:
   ```bash
   # Cek isi public_html dulu (pastikan tidak ada file penting selain default.php)
   ls -la public_html

   # Backup lalu hubungkan ke folder public Laravel
   mv public_html public_html_backup
   ln -s ~/domains/domain-anda.com/erp-berkat-jaya/public ~/domains/domain-anda.com/public_html
   ```
4. Masuk ke folder proyek dan jalankan script deploy:
   ```bash
   cd ~/domains/domain-anda.com/erp-berkat-jaya
   bash deploy-hostinger.sh
   ```
   - Pada eksekusi pertama, script akan membuat file `.env` dari `.env.hostinger.example` lalu berhenti agar Anda bisa mengeditnya terlebih dahulu.
5. Edit file `.env` (`nano .env` atau via File Manager hPanel):
   - Isi `APP_URL=https://domain-anda.com`
   - Isi `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - Tentukan mode seeding awal:
     - **Demo Sidang / Presentasi:** biarkan `SEED_DEMO_DATA=true` dan isi misal `SEED_DEFAULT_PASSWORD=PasswordDemo123`
     - **Toko Nyata (Tanpa Data Dummy):** ubah `SEED_DEMO_DATA=false` dan isi `SEED_DEFAULT_PASSWORD=PasswordKuatAnda`
6. Jalankan ulang script deploy untuk install Composer, generate `APP_KEY`, `storage:link`, migrasi, dan optimasi cache:
   ```bash
   bash deploy-hostinger.sh
   ```
7. Jalankan seeder pertama kali *(hanya sekali saat database masih kosong)*:
   ```bash
   /opt/alt/php84/usr/bin/php artisan db:seed --force
   ```

---

### Metode B — Via Fitur Git hPanel Langsung ke `public_html` *(Alternatif Tanpa Ubah Symlink)*

Jika Anda memakai menu **hPanel → Advanced → Git** yang meng-clone langsung ke `public_html`:

1. Di hPanel → **Advanced → Git**:
   - Repository: `https://github.com/Natanael2412/erp-berkat-jaya.git`
   - Branch: `main`
   - Install Path: biarkan kosong (langsung ke `public_html`).
   - Klik **Create** lalu **Deploy**.
   - File `.htaccess` di root proyek sudah otomatis memblokir akses HTTP ke `.env`, `.git`, `composer.*`, `storage/logs`, dan direktori internal, serta meneruskan trafik publik ke folder `public/`.
2. Buka **File Manager** (atau SSH) di `public_html`:
   - Salin `.env.hostinger.example` menjadi `.env`, lalu isi `APP_URL`, `DB_*`, `SEED_DEMO_DATA`, dan `SEED_DEFAULT_PASSWORD`.
3. Jalankan lewat SSH di folder `public_html`:
   ```bash
   cd ~/domains/domain-anda.com/public_html
   bash deploy-hostinger.sh
   /opt/alt/php84/usr/bin/php artisan db:seed --force
   ```

---

## 3. Update Aplikasi di Masa Depan

Setiap kali ada perubahan baru yang sudah di-push ke GitHub (pastikan sudah menjalankan `npm run build` di lokal sebelum push jika ada perubahan CSS/JS):

```bash
cd ~/domains/domain-anda.com/erp-berkat-jaya   # atau public_html jika pakai Metode B
git pull origin main
bash deploy-hostinger.sh
```

---

## 4. Troubleshooting Umum di Hostinger

| Masalah | Penyebab | Solusi |
| :--- | :--- | :--- |
| Error `Your Composer dependencies require PHP >= 8.4.1` saat SSH | Default CLI `php` masih PHP 8.2/8.3 meski web sudah 8.4 | Selalu jalankan via `bash deploy-hostinger.sh` atau panggil langsung `/opt/alt/php84/usr/bin/php` |
| Error `500` atau `Vite manifest not found` | Folder `public/build` belum ada | Pastikan `npm run build` sudah dijalankan di lokal dan folder `public/build/` ter-push ke GitHub |
| Gambar bukti transfer/QRIS tidak muncul (`404`) | Symlink `public/storage` belum dibuat atau `APP_URL` salah | Pastikan `APP_URL=https://domain-anda.com` (tanpa garis miring di akhir), lalu jalankan `/opt/alt/php84/usr/bin/php artisan storage:link --force` dan `optimize` |
| Error `419 Page Expired` saat login | Cookie HTTPS tidak sinkron | Pastikan SSL aktif, `APP_URL` diawali `https://`, `SESSION_SECURE_COOKIE=true`, lalu jalankan `artisan optimize:clear && artisan optimize` |
| Export PDF error permission/`open_basedir` | Cache DomPDF tidak bisa menulis ke `/tmp` | Sudah diarahkan otomatis ke `storage/framework/cache/dompdf`; pastikan `chmod -R 775 storage bootstrap/cache` |

