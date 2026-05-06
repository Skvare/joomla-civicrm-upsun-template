#!/usr/bin/env bash
#
# Bootstrap a Joomla site on an empty Upsun database.
#
# Idempotent: safe to run on every deploy. If the target schema already
# contains tables, this script is a no-op.
#
# On first run it:
#   1. Loads installation/sql/mysql/{base,supports,extensions}.sql, with
#      `#__` rewritten to the configured `dbprefix`.
#   2. Creates a Super User via `php cli/joomla.php user:add`.
#   3. Prints the admin URL plus the credentials used.
#
# Optional environment variables (typically set as Upsun project/env vars):
#   JOOMLA_ADMIN_USER   default: admin
#   JOOMLA_ADMIN_NAME   default: Site Administrator
#   JOOMLA_ADMIN_EMAIL  default: admin@example.com
#   JOOMLA_ADMIN_PASS   default: a freshly generated 24-char password
#                       (printed once at the end of the deploy log)
#
# Joomla core does not have a one-time-login token, so the printed
# "login link" is just the admin URL — username/password are required.

set -euo pipefail

cd "${PLATFORM_APP_DIR:-/app}"

if [ -z "${PLATFORM_RELATIONSHIPS:-}" ]; then
    echo "[install-joomla] PLATFORM_RELATIONSHIPS not set; not running on Upsun. Skipping."
    exit 0
fi

# Pull DB credentials and dbprefix into shell vars.
eval "$(php -r '
$rels = json_decode(base64_decode(getenv("PLATFORM_RELATIONSHIPS") ?: ""), true) ?: [];
$db = $rels["database"][0] ?? null;
if (!$db) { fwrite(STDERR, "[install-joomla] no database relationship\n"); exit(1); }

require __DIR__ . "/configuration.php";
$cfg = new JConfig();

printf("DB_HOST=%s\nDB_PORT=%s\nDB_USER=%s\nDB_PASS=%s\nDB_NAME=%s\nDB_PREFIX=%s\n",
    escapeshellarg($db["host"]),
    escapeshellarg((string) ($db["port"] ?? 3306)),
    escapeshellarg($db["username"]),
    escapeshellarg($db["password"]),
    escapeshellarg($db["path"]),
    escapeshellarg($cfg->dbprefix)
);
')"

mysql_cmd() {
    mysql --protocol=TCP \
          -h "$DB_HOST" -P "$DB_PORT" \
          -u "$DB_USER" -p"$DB_PASS" \
          -D "$DB_NAME" \
          --default-character-set=utf8mb4 "$@"
}

table_count=$(mysql_cmd -N -B -e \
    "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE();")

if [ "$table_count" -gt 0 ]; then
    echo "[install-joomla] DB '$DB_NAME' has $table_count tables; bootstrap not needed."
    exit 0
fi

echo "[install-joomla] DB '$DB_NAME' is empty. Bootstrapping Joomla schema..."

for sql in base.sql supports.sql extensions.sql; do
    path="installation/sql/mysql/$sql"
    if [ ! -f "$path" ]; then
        echo "[install-joomla] missing $path; aborting." >&2
        exit 1
    fi
    echo "[install-joomla] loading $sql (prefix=$DB_PREFIX)..."
    sed "s/#__/${DB_PREFIX}/g" "$path" | mysql_cmd
done

ADMIN_USER="${JOOMLA_ADMIN_USER:-admin}"
ADMIN_NAME="${JOOMLA_ADMIN_NAME:-Site Administrator}"
ADMIN_EMAIL="${JOOMLA_ADMIN_EMAIL:-admin@example.com}"
ADMIN_PASS_GENERATED=0
if [ -z "${JOOMLA_ADMIN_PASS:-}" ]; then
    ADMIN_PASS="$(php -r 'echo bin2hex(random_bytes(12));')"
    ADMIN_PASS_GENERATED=1
else
    ADMIN_PASS="$JOOMLA_ADMIN_PASS"
fi

echo "[install-joomla] creating Super User '$ADMIN_USER'..."
php cli/joomla.php user:add \
    --username="$ADMIN_USER" \
    --name="$ADMIN_NAME" \
    --password="$ADMIN_PASS" \
    --email="$ADMIN_EMAIL" \
    --usergroup="Super Users"

ADMIN_URL=$(php -r '
$routes = json_decode(base64_decode(getenv("PLATFORM_ROUTES") ?: ""), true) ?: [];
$primary = null;
foreach ($routes as $url => $cfg) {
    if (!empty($cfg["primary"])) { $primary = $url; break; }
}
if (!$primary) {
    foreach ($routes as $url => $cfg) {
        if (($cfg["type"] ?? "") === "upstream") { $primary = $url; break; }
    }
}
echo rtrim((string) $primary, "/") . "/administrator/";
')

echo
echo "================================================================"
echo " Joomla bootstrapped."
echo " Admin URL:  $ADMIN_URL"
echo " Username:   $ADMIN_USER"
if [ "$ADMIN_PASS_GENERATED" = "1" ]; then
    echo " Password:   $ADMIN_PASS   (generated; will not be printed again)"
    echo
    echo " Set JOOMLA_ADMIN_PASS as an Upsun env var to control this."
else
    echo " Password:   (from \$JOOMLA_ADMIN_PASS)"
fi
echo "================================================================"
