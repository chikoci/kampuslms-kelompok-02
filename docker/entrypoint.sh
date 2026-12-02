#!/usr/bin/env sh
set -e

# 1. Pastikan Apache hanya menggunakan mpm_prefork (mencegah bentrok MPM pada container PHP Apache)
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*

# 2. Sesuaikan port Apache dengan variabel PORT dinamis dari Railway
export PORT="${PORT:-8080}"
sed -i "s/Listen .*/Listen $PORT/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:.*>/<VirtualHost *:$PORT>/" /etc/apache2/sites-available/000-default.conf

# 3. Bersihkan cache build lama dan pastikan tautan storage publik siap
php artisan config:clear
php artisan route:clear
php artisan view:clear
if [ ! -e /var/www/html/public/storage ]; then
    php artisan storage:link || true
fi

# 4. Jalankan migrasi tabel secara aman tanpa menghapus data produksi yang ada
php artisan migrate --force || true

# 5. Jalankan seeder HANYA jika database masih benar-benar kosong (0 user dan 0 mata kuliah),
#    supaya deploy/restart ulang di Railway tidak menggandakan data atau menimpa kata sandi demo produksi.
IS_DB_EMPTY=$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    try {
        $empty = (\App\Models\User::count() === 0 && \App\Models\Course::count() === 0);
        echo $empty ? "1" : "0";
    } catch (\Throwable $e) {
        fwrite(STDERR, "[Startup] Peringatan pemeriksaan status DB: " . $e->getMessage() . "\n");
        echo "0";
    }
')

if [ "$IS_DB_EMPTY" = "1" ]; then
    echo "[Startup] Database masih kosong. Menjalankan seeder awal..."
    php artisan db:seed --force || true
else
    echo "[Startup] Database sudah berisi data. Melewati db:seed untuk mencegah duplikasi."
fi

# 6. Jalankan proses web server Apache di foreground container
exec apache2-foreground
