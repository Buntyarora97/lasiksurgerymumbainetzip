#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DATA_DIR="${TMPDIR:-/tmp}/sentra-mariadb-${UID}"
DB_SOCKET="$DATA_DIR/mysql.sock"
DB_NAME="lasik_website"
DB_USER="lasik_app"
DB_PASS="$(head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n')"
RUN_USER="$(id -un)"

mkdir -p "$DATA_DIR"
if [[ ! -d "$DATA_DIR/mysql" ]]; then
  mariadb-install-db \
    --auth-root-authentication-method=normal \
    --skip-test-db \
    --datadir="$DATA_DIR" \
    --user="$RUN_USER" >/dev/null
fi

mariadbd \
  --no-defaults \
  --datadir="$DATA_DIR" \
  --socket="$DB_SOCKET" \
  --pid-file="$DATA_DIR/mysql.pid" \
  --bind-address=127.0.0.1 \
  --port=3306 \
  --user="$RUN_USER" \
  --skip-log-error &
DB_PID=$!
PHP_PID=""
cleanup() {
  if [[ -n "$PHP_PID" ]]; then
    kill "$PHP_PID" 2>/dev/null || true
    wait "$PHP_PID" 2>/dev/null || true
  fi
  kill "$DB_PID" 2>/dev/null || true
  wait "$DB_PID" 2>/dev/null || true
}
trap cleanup EXIT INT TERM

for attempt in $(seq 1 45); do
  if mariadb-admin --no-defaults --socket="$DB_SOCKET" -uroot ping --silent 2>/dev/null; then
    break
  fi
  if [[ "$attempt" -eq 45 ]]; then
    echo "MariaDB did not start." >&2
    exit 1
  fi
  sleep 1
done

mariadb --no-defaults --socket="$DB_SOCKET" -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

if ! mariadb --no-defaults --socket="$DB_SOCKET" -uroot -N \
  -e "SELECT 1 FROM information_schema.tables WHERE table_schema='$DB_NAME' AND table_name='pages'" | grep -q 1; then
  mariadb --no-defaults --socket="$DB_SOCKET" -uroot "$DB_NAME" < "$ROOT/database/schema.sql"
  mariadb --no-defaults --socket="$DB_SOCKET" -uroot "$DB_NAME" < "$ROOT/database/seed.sql"
fi

export APP_ENV=development
# Keep canonical tags on the client-supplied production domain in preview.
# The preview itself remains noindex and is not a production deployment.
export BASE_URL="${CANONICAL_BASE_URL:-https://lasiksurgerymumbai.net}"
export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_NAME
export DB_USER
export DB_PASS
export FORCE_HTTPS=false

php "$ROOT/bin/seed-static-pages.php"
mariadb --no-defaults --socket="$DB_SOCKET" -uroot "$DB_NAME" < "$ROOT/database/migrate-seo-metadata.sql"
mariadb --no-defaults --socket="$DB_SOCKET" -uroot "$DB_NAME" < "$ROOT/database/migrate-review-controls.sql"
mariadb --no-defaults --socket="$DB_SOCKET" -uroot "$DB_NAME" < "$ROOT/database/migrate-article-seo-keywords.sql"
mariadb --no-defaults --socket="$DB_SOCKET" -uroot "$DB_NAME" < "$ROOT/database/seed-blueprint-drafts.sql"
mariadb --no-defaults --socket="$DB_SOCKET" -uroot "$DB_NAME" < "$ROOT/database/migrate-clinic-display-name.sql"
mariadb --no-defaults --socket="$DB_SOCKET" -uroot "$DB_NAME" < "$ROOT/database/migrate-official-contact-source.sql"

php -S 0.0.0.0:5000 -t "$ROOT/public" "$ROOT/bin/replit-router.php" &
PHP_PID=$!
wait "$PHP_PID"
