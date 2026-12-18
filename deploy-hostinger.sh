#!/usr/bin/env bash
set -euo pipefail

echo "============================================================"
echo " Deploy ERP Berkat Jaya — Hostinger Shared Hosting"
echo "============================================================"

# 1. Deteksi binary PHP 8.4 (prioritaskan path CloudLinux Hostinger)
PHP_BIN=""
for candidate in /opt/alt/php84/usr/bin/php /usr/local/bin/php84 /usr/bin/php8.4 "$(command -v php || true)"; do
    if [ -n "$candidate" ] && [ -x "$candidate" ]; then
        if "$candidate" -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);' 2>/dev/null; then
            PHP_BIN="$candidate"
            break
        fi
    fi
done

if [ -z "$PHP_BIN" ]; then
    echo "[ERROR] PHP >= 8.4.1 tidak ditemukan di CLI!"
    echo "        Buka hPanel -> Advanced -> PHP Configuration lalu pilih PHP 8.4,"
    echo "        atau jalankan script ini setelah PHP 8.4 aktif."
    exit 1
fi

echo "[OK] Menggunakan PHP: $("$PHP_BIN" -r 'echo PHP_VERSION;') ($PHP_BIN)"

# 2. Deteksi Composer
COMPOSER_BIN=""
for candidate in /usr/local/bin/composer /usr/bin/composer "$(command -v composer || true)"; do
    if [ -n "$candidate" ] && [ -f "$candidate" ]; then
        COMPOSER_BIN="$candidate"
        break
    fi
done

if [ -z "$COMPOSER_BIN" ]; then
    echo "[ERROR] Composer tidak ditemukan di server."
    exit 1
fi

# 3. Pastikan file .env tersedia
if [ ! -f ".env" ]; then
    if [ -f ".env.hostinger.example" ]; then
        cp .env.hostinger.example .env
        echo "[INFO] File .env baru dibuat dari .env.hostinger.example."
        echo "       Silakan edit .env (isi APP_URL, DB_DATABASE, DB_USERNAME, DB_PASSWORD,"
        echo "       dan SEED_DEFAULT_PASSWORD bila perlu), lalu jalankan ulang:"
        echo "       bash deploy-hostinger.sh"
        exit 0
    else
        echo "[ERROR] File .env maupun .env.hostinger.example tidak ditemukan."
        exit 1
    fi
fi

# 4. Pastikan folder storage & cache ada dan writable
echo "[1/6] Menyiapkan direktori storage & permission..."
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/cache/dompdf \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chmod -R 775 storage bootstrap/cache

# 5. Instal dependensi Composer produksi menggunakan PHP 8.4
echo "[2/6] Menjalankan composer install (--no-dev --optimize-autoloader)..."
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# 6. Generate APP_KEY jika masih kosong
if grep -qE '^APP_KEY=[[:space:]]*$' .env; then
    echo "[3/6] Membuat APP_KEY baru..."
    "$PHP_BIN" artisan key:generate --force
else
    echo "[3/6] APP_KEY sudah terisi, dilewati."
fi

# 7. Pastikan symlink public/storage terpasang
echo "[4/6] Memastikan symlink public/storage..."
if [ ! -L "public/storage" ]; then
    "$PHP_BIN" artisan storage:link --force || ln -sfn "$(pwd)/storage/app/public" "$(pwd)/public/storage"
fi

# 8. Jalankan migrasi database
echo "[5/6] Menjalankan migrasi database..."
"$PHP_BIN" artisan migrate --force

# 9. Bersihkan cache lama lalu cache produksi (config, events, routes, views)
echo "[6/6] Mengoptimasi cache produksi Laravel..."
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize

echo "============================================================"
echo " Deploy selesai!"
echo " Catatan untuk setup pertama kali (database masih kosong):"
echo "   $PHP_BIN artisan db:seed --force"
echo "============================================================"

