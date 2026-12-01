#!/bin/sh
set -e

cd /var/www/html

# Pastikan APP_KEY ada (wajib untuk enkripsi sesi/cookie).
if [ -z "${APP_KEY}" ]; then
    echo "[entrypoint] APP_KEY kosong — membuat key sementara. Sebaiknya set APP_KEY di environment."
    php artisan key:generate --force
fi

# Tautan storage publik untuk foto kandidat.
php artisan storage:link 2>/dev/null || true

# Tunggu database siap (maksimal ~60 detik), lalu migrasi.
echo "[entrypoint] Menunggu database & menjalankan migrasi..."
tries=0
until php artisan migrate --force 2>/dev/null; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
        echo "[entrypoint] Gagal migrasi setelah menunggu. Melanjutkan tanpa migrasi (periksa koneksi DB)."
        break
    fi
    echo "[entrypoint] Database belum siap, mencoba lagi dalam 2 detik... ($tries/30)"
    sleep 2
done

# Buat akun dummy login & data awal jika diaktifkan (default: true, matikan via SEED_DUMMY_USERS=false).
if [ "${SEED_DUMMY_USERS:-true}" = "true" ]; then
    echo "[entrypoint] Menyiapkan akun dummy login..."
    php artisan db:seed --class=DummyUserSeeder --force || true
fi

# Cache konfigurasi/route/view untuk performa produksi.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Pastikan izin direktori tulis Laravel & temp upload nginx benar.
mkdir -p /var/lib/nginx/tmp/client_body /var/lib/nginx/tmp/proxy /var/lib/nginx/tmp/fastcgi storage/app/public/kandidat || true
chown -R www-data:www-data /var/lib/nginx storage bootstrap/cache || true

exec "$@"
