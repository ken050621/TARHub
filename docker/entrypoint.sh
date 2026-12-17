#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/var/www/html/TARHub"

# 1. Install Composer dependencies if bind-mount hid vendor/
if [ ! -f "${APP_DIR}/vendor/autoload.php" ]; then
    echo "[TARHub] Installing Composer dependencies..."
    composer install --working-dir="${APP_DIR}" --no-interaction --prefer-dist
fi

# 2. Ensure storage directories exist & are writable by Apache
mkdir -p "${APP_DIR}/storage/receipts" "${APP_DIR}/storage/uploads" "${APP_DIR}/storage/proxies"
mkdir -p "${APP_DIR}/public/uploads/covers"
chown www-data:www-data "${APP_DIR}/public/uploads/covers"
chown -R www-data:www-data "${APP_DIR}/storage"

# 3. Auto-generate 'base64:<32-byte-key>' AES-256-GCM encryption key if missing or invalid
php -r '
$f = $argv[1];
$txt = is_file($f) ? trim((string) file_get_contents($f)) : "";
$valid = str_starts_with($txt, "base64:") && ($raw = base64_decode(substr($txt, 7), true)) !== false && strlen($raw) === 32;
if (!$valid) {
    echo "[TARHub] Generating base64:-prefixed 32-byte AES-256-GCM encryption key...\n";
    file_put_contents($f, "base64:" . base64_encode(random_bytes(32)));
}
' "${APP_DIR}/config/encryption.key"
chmod 640 "${APP_DIR}/config/encryption.key"
chown root:www-data "${APP_DIR}/config/encryption.key"

# 4. Wait for MySQL to accept connections
echo "[TARHub] Waiting for MySQL (${TARHUB_DB_HOST:-db}:${TARHUB_DB_PORT:-3306})..."
php -r '
$host = getenv("TARHUB_DB_HOST") ?: "db";
$port = getenv("TARHUB_DB_PORT") ?: "3306";
$db   = getenv("TARHUB_DB_NAME") ?: "tarhub";
$user = getenv("TARHUB_DB_USER") ?: "tarhub";
$pass = getenv("TARHUB_DB_PASS") ?: "";
for ($i = 0; $i < 40; $i++) {
    try {
        new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass);
        exit(0);
    } catch (Throwable $e) {
        sleep(2);
    }
}
fwrite(STDERR, "[TARHub] Timed out waiting for MySQL.\n");
exit(1);
'

# 5. Sync Doctrine ORM schema automatically (creates all 22 tables if missing)
echo "[TARHub] Syncing Doctrine ORM schema..."
php "${APP_DIR}/bin/doctrine.php" orm:schema-tool:update --force

# 6. Normalize legacy society quotas, then seed demo data only on first boot.
USER_COUNT=$(php -r '
$c = require "/var/www/html/TARHub/config/bootstrap.php";
$db = $c["em"]->getConnection();
$db->executeStatement(file_get_contents("/var/www/html/TARHub/database/migrations/20261212_normalize_society_role_quotas.sql"));
echo (int) $db->fetchOne("SELECT COUNT(*) FROM users");
')
if [ "${USER_COUNT}" = "0" ]; then
    echo "[TARHub] Fresh database detected — running seed.php, sync_categories.php & seed_catalog.php..."
    php "${APP_DIR}/scripts/seed.php"
    php "${APP_DIR}/scripts/sync_categories.php"
    php "${APP_DIR}/scripts/seed_catalog.php"
fi

echo "[TARHub] Ready on http://localhost:8000"
exec "$@"
