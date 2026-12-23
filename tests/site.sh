#!/usr/bin/env bash
# A new WordPress to test on: site.sh NAME PORT [ZIP]. Log in as admin / admin-pass-local. See README.md for the settings.
set -euo pipefail
name=$1 port=$2 zip=${3:-}
here=$(cd "$(dirname "$0")" && pwd)
root=${BOPAL_TESTS:-${TMPDIR:-/tmp}/bopal-tests} dir=$root/$name
user=${DB_USER:-wp} pass=${DB_PASSWORD:-wp} host=${DB_HOST:-localhost}

[ -f "$root/$name.pid" ] && kill "$(cat "$root/$name.pid")" 2>/dev/null || true
rm -rf "$dir"; mkdir -p "$dir"; cd "$dir"
wp core download --version="${WP_VERSION:-latest}" --quiet
wp config create --dbname="bopal_$name" --dbuser="$user" --dbpass="$pass" --dbhost="$host" --skip-check --quiet --extra-php <<'PHP'
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'FS_METHOD', 'direct' );
PHP
wp db reset --yes --quiet 2>/dev/null || wp db create --quiet
wp core install --url="http://localhost:$port" --title="Fresh Site" --admin_user=admin --admin_password=admin-pass-local --admin_email=owner@sitemail.test --skip-email --quiet
mkdir -p wp-content/mu-plugins
# Mail goes to wp-content/mail.log.
cat > wp-content/mu-plugins/mail-log.php <<'PHP'
<?php
add_filter( 'bp_email_use_wp_mail', '__return_true' );
add_filter( 'pre_wp_mail', function ( $r, $a ) { file_put_contents( WP_CONTENT_DIR . '/mail.log', wp_json_encode( array( 'to' => $a['to'], 'subject' => $a['subject'], 'message' => $a['message'] ) ) . "\n", FILE_APPEND ); return true; }, 10, 2 );
PHP
[ -z "$zip" ] || wp plugin install "$zip" --quiet
PHP_CLI_SERVER_WORKERS=6 nohup php -d upload_max_filesize=32M -d post_max_size=32M -S "localhost:$port" -t "$dir" "$here/router.php" > "$root/$name-server.log" 2>&1 &
echo $! > "$root/$name.pid"
sleep 1
kill -0 "$(cat "$root/$name.pid")" 2>/dev/null || { cat "$root/$name-server.log"; rm "$root/$name.pid"; echo "The server didn't start. Is port $port taken? Pick another."; exit 1; }
echo "$name is ready on http://localhost:$port"
