#!/bin/sh
# Dijalankan setiap kali container menyala, termasuk saat Render
# "membangunkan" layanan gratis yang sempat tidur.
set -e
cd /app

# Render mengisi PORT dan RENDER_EXTERNAL_URL secara otomatis.
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT:-8080}}}"

# Tanpa APP_KEY dari luar, buat kunci baru tiap container menyala.
# Untuk demo ini aman: sesi login memang ikut hilang saat data dikembalikan.
if [ -z "$APP_KEY" ]; then
    APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    export APP_KEY
fi

if [ "$APP_DEMO" = "true" ]; then
    php artisan demo:reset
else
    php artisan migrate --force
fi

php artisan config:cache

# Penjadwal: cek SLA tiap 15 menit (dan reset demo tiap 2 jam) di latar belakang.
# Output rutinnya dibuang; error tetap masuk log lewat stderr.
php artisan schedule:work > /dev/null &

exec frankenphp run --config /app/docker/Caddyfile --adapter caddyfile
