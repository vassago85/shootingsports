#!/usr/bin/env bash
set -euo pipefail

ROLE="${1:-app}"
APP_DIR="/var/www/html"

cd "$APP_DIR"

mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/testing \
    storage/logs \
    storage/app/media \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

wait_for_host() {
    local host="$1" port="$2" label="$3" tries=60
    echo "[entrypoint] Waiting for ${label} at ${host}:${port}..."
    until php -r "exit(@fsockopen('${host}', ${port}) ? 0 : 1);" >/dev/null 2>&1; do
        tries=$((tries - 1))
        if [ "$tries" -le 0 ]; then
            echo "[entrypoint] ERROR: ${label} did not become reachable at ${host}:${port}" >&2
            exit 1
        fi
        sleep 1
    done
    echo "[entrypoint] ${label} is up."
}

wait_for_host "${DB_HOST:-shootingsports-pgsql}" "${DB_PORT:-5432}" "PostgreSQL"
wait_for_host "${REDIS_HOST:-shootingsports-redis}" "${REDIS_PORT:-6379}" "Redis"

if [ "$ROLE" = "app" ]; then
    if [ "${APP_RUN_MIGRATIONS_ON_BOOT:-true}" = "true" ]; then
        echo "[entrypoint] Running migrations..."
        php artisan migrate --force --no-interaction || true
        echo "[entrypoint] Upserting disciplines catalogue..."
        php artisan db:seed --force --no-interaction --class=DisciplineSeeder || true
        echo "[entrypoint] Publishing On Target Africa issues..."
        php artisan db:seed --force --no-interaction --class=OnTargetAfricaSeeder || true
        echo "[entrypoint] Publishing PPRC December 2026 year-end matches..."
        php artisan db:seed --force --no-interaction --class=PprcDecember2026Seeder || true
        echo "[entrypoint] Publishing the Trident SADPA Tier 2 match..."
        php artisan db:seed --force --no-interaction --class=TridentSadpaTier2Seeder || true
        echo "[entrypoint] Publishing Port Elizabeth Rifle and Pistol Club..."
        php artisan db:seed --force --no-interaction --class=PortElizabethRiflePistolClubSeeder || true
        echo "[entrypoint] Publishing SAARA and SAFTAA air rifle associations..."
        php artisan db:seed --force --no-interaction --class=SaaraAndSaftaaSeeder || true
        echo "[entrypoint] Publishing Pretoria East Airgun Club..."
        php artisan db:seed --force --no-interaction --class=PretoriaEastAirgunClubSeeder || true
        echo "[entrypoint] Publishing Northcliff Country Club Air Rifle..."
        php artisan db:seed --force --no-interaction --class=NorthcliffAirRifleSeeder || true
        echo "[entrypoint] Publishing Richards Bay Sport Shooting Club..."
        php artisan db:seed --force --no-interaction --class=RichardsBaySportShootingClubSeeder || true
        echo "[entrypoint] Publishing Falcon Firearm Academy..."
        php artisan db:seed --force --no-interaction --class=FalconFirearmAcademySeeder || true
        echo "[entrypoint] Publishing SAPSSF, FSBSA and Excalibur Shooting Club..."
        php artisan db:seed --force --no-interaction --class=PrecisionBenchrestSeeder || true
    fi

    echo "[entrypoint] Warming caches..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:clear || true
    php artisan view:cache || true
    php artisan storage:link || true
    php artisan filament:optimize || true
fi

case "$ROLE" in
    app)
        exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf
        ;;
    queue)
        exec php artisan queue:work --sleep=2 --tries=3 --max-time=3600 --timeout=180 --backoff=5
        ;;
    scheduler)
        exec php artisan schedule:work
        ;;
    artisan)
        shift || true
        exec php artisan "$@"
        ;;
    *)
        exec "$@"
        ;;
esac
