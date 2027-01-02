#!/usr/bin/env bash
# Rebuild docs/ from the WordPress draft in ab-assets/. This replaces everything
# in docs/ except CNAME, including edits made there by hand.
# Needs: bash, curl, PHP 8 with pdo_sqlite, Python 3 with beautifulsoup4 and pillow.
# Working files stay in a new temporary folder, printed at the start.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"; ROOT="$(cd "$HERE/../.." && pwd)"
export AB_HOST="127.0.0.1:${PORT:-8899}"
WORK="$(mktemp -d)"; export WP="$WORK/wp"
echo "Working in $WORK"
SQ="$WP/wp-content/plugins/sqlite-database-integration"
mkdir -p "$SQ" "$WP/wp-content/mu-plugins" "$WP/wp-content/database"
curl -fsSL https://codeload.github.com/WordPress/WordPress/tar.gz/refs/tags/7.2 | tar xz -C "$WP" --strip-components=1
curl -fsSL https://codeload.github.com/WordPress/sqlite-database-integration/tar.gz/refs/heads/main | tar xz -C "$SQ" --strip-components=1
sed "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$SQ#;s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" "$SQ/db.copy" > "$WP/wp-content/db.php"
cp -r "$ROOT/ab-assets" "$WP/wp-content/"; cp "$ROOT"/mu-plugins/*.php "$WP/wp-content/mu-plugins/"
# The setup scripts expect WordPress at /wordpress; point the copies at this folder.
for f in setup.php v2.php; do
  sed "s#'/wordpress/#'$WP/#g" "$ROOT/ab-assets/$f" > "$WP/wp-content/ab-assets/$f"
done

cat > "$WP/wp-config.php" <<'PHP'
<?php
define( 'DB_NAME', 'wp' ); define( 'DB_USER', '' ); define( 'DB_PASSWORD', '' ); define( 'DB_HOST', '' );
define( 'DB_CHARSET', 'utf8mb4' ); define( 'DB_COLLATE', '' );
$table_prefix = 'wp_';
define( 'WP_HTTP_BLOCK_EXTERNAL', true ); define( 'DISABLE_WP_CRON', true );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
PHP
cat > "$WORK/install.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST'] = getenv( 'AB_HOST' ); $_SERVER['REQUEST_URI'] = '/'; $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
define( 'WP_INSTALLING', true ); define( 'WP_SITEURL', 'http://' . getenv( 'AB_HOST' ) );
require getenv( 'WP' ) . '/wp-load.php'; require ABSPATH . 'wp-admin/includes/upgrade.php';
add_filter( 'pre_wp_mail', '__return_true' );
wp_install( 'artificial.black', 'admin', 'admin@example.com', true, '', bin2hex( random_bytes( 12 ) ) );
update_option( 'permalink_structure', '/%postname%/' );
PHP
cat > "$WORK/setup.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST'] = getenv( 'AB_HOST' ); $_SERVER['REQUEST_URI'] = '/'; $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
require getenv( 'WP' ) . '/wp-load.php'; require getenv( 'WP' ) . '/wp-content/ab-assets/setup.php';
PHP
cat > "$WORK/router.php" <<'PHP'
<?php
if ( is_file( getenv( 'WP' ) . parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) ) ) { return false; }
chdir( getenv( 'WP' ) ); require getenv( 'WP' ) . '/index.php';
PHP
php "$WORK/install.php"
php "$WORK/setup.php"
php -S "$AB_HOST" -t "$WP" "$WORK/router.php" > "$WORK/php.log" 2>&1 & PID=$!
trap 'kill "$PID"' EXIT
sleep 2
python3 "$HERE/fetch-images.py" "$WORK/images"
python3 "$HERE/export.py" "http://$AB_HOST" "$WORK/images"
