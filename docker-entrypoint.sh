#!/bin/sh
set -e

cd /var/www/html

# Ensure runtime directories exist
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache || true

# Fall back to a generated key only if APP_KEY was omitted (prefer setting APP_KEY in env)
if [ -z "$APP_KEY" ]; then
  echo "[entrypoint] WARNING: APP_KEY not set, generating ephemeral key..."
  export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi

# Wait briefly for MySQL if DB_HOST is configured
if [ -n "$DB_HOST" ]; then
  echo "[entrypoint] Waiting for database ${DB_HOST}:${DB_PORT:-3306}..."
  i=0
  while [ $i -lt 30 ]; do
    if php -r '
      $host = getenv("DB_HOST");
      $port = getenv("DB_PORT") ?: "3306";
      $db   = getenv("DB_DATABASE") ?: "railway";
      $user = getenv("DB_USERNAME") ?: "root";
      $pass = getenv("DB_PASSWORD") ?: "";
      try {
          new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
          exit(0);
      } catch (Throwable $e) {
          exit(1);
      }
    '; then
      echo "[entrypoint] Database connection ready!"
      break
    fi
    i=$((i + 1))
    sleep 2
  done
fi

# Clear stale caches then warm config/views
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Run migrations idempotently when enabled
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  echo "[entrypoint] Running database migrations..."
  php artisan migrate --force || echo "[entrypoint] WARNING: migrate returned non-zero"
fi

# Seed ONLY if the database has no users yet (prevents duplicates on restarts or 2nd service)
if [ "${RUN_SEEDERS:-true}" = "true" ]; then
  USER_COUNT=$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    try {
        echo \App\Models\User::count();
    } catch (Throwable $e) {
        echo "err";
    }
  ' 2>/dev/null || echo "err")

  if [ "$USER_COUNT" = "0" ]; then
    echo "[entrypoint] Empty database detected — running DatabaseSeeder..."
    php artisan db:seed --force || echo "[entrypoint] WARNING: seed returned non-zero"
  else
    echo "[entrypoint] Database already initialized (users=${USER_COUNT}) — skipping seed."
  fi
fi

# Cache config & views for faster startup/runtime
php artisan config:cache || true
php artisan view:cache || true

PORT_NUM="${PORT:-8080}"
echo "[entrypoint] Starting ${APP_NAME:-Laravel} (APP_MODE=${APP_MODE:-prestasi}) on 0.0.0.0:${PORT_NUM}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT_NUM}"
