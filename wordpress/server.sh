#!/usr/bin/env bash
# Installs or updates the WordPress site. Run on the Ubuntu or Debian server, from the repository:
#   sudo bash wordpress/server.sh dev.sapttechlabs.com          first install, or update after "git pull"
#   sudo bash wordpress/server.sh dev.sapttechlabs.com https    also adds the HTTPS certificate
#   sudo bash wordpress/server.sh dev.sapttechlabs.com content  also brings the pages and case studies to the texts in the repository
# Later runs update only the theme and the core plugin. Content and leads stay as they are.
# "content" saves the database in /root first, and skips pages that were changed in WordPress.
set -euo pipefail
NAME=${1:-}; shift || true
TLS=; CONTENT=; BADARG=
for a in "$@"; do case $a in https) TLS=https;; content) CONTENT=1;; *) BADARG=1;; esac; done
DIR=$(cd "$(dirname "$0")" && pwd)
TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT
WEB=/var/www/sapttechlabs-wp
CONF=/etc/nginx/sites-available/sapttechlabs
LOGIN=/root/sapttech-wp-login.txt
stop() { echo "STOPPED: $1"; exit 1; }
wp() { sudo -u www-data -H env WP_CLI_CACHE_DIR=/tmp/wp-cli-cache php -d memory_limit=512M /usr/local/bin/wp --path="$WEB" "$@"; }

[[ $NAME =~ ^[A-Za-z0-9.-]+$ && -z $BADARG ]] || stop "use: sudo bash wordpress/server.sh ADDRESS [https] [content]"
[ "$(id -u)" = 0 ] || stop "run this with sudo."
[ -f /etc/debian_version ] || stop "this script is for Ubuntu or Debian."
USED=$(ss -ltnpH 'sport = :80' || true)
if [ -n "$USED" ] && ! grep -q nginx <<<"$USED"; then echo "$USED"; stop "another program already uses port 80. Nothing was changed."; fi

echo "== Installing nginx, PHP and MariaDB"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
PKGS="nginx php-fpm php-mysql php-curl php-gd php-mbstring php-xml php-zip php-intl curl ca-certificates sudo"
# Use the database server that is already here. Only a server without one gets MariaDB.
if ! command -v mysqld >/dev/null && ! command -v mariadbd >/dev/null && [ -z "$(ls -A /var/lib/mysql 2>/dev/null)" ] && ! ls -d /var/lib/mysql-* >/dev/null 2>&1; then PKGS="$PKGS mariadb-server"; fi
# Never remove anything that is installed.
GONE=$(apt-get install -s $PKGS | awk '/^Remv/{print $2}')
[ -z "$GONE" ] || stop "this would remove installed programs: $(echo $GONE). Nothing was changed."
apt-get install -y -q --no-remove $PKGS
mysql -e 'SELECT 1' >/dev/null || stop "cannot open the database server as root."
if [ ! -x /usr/local/bin/wp ]; then
  B=https://github.com/wp-cli/wp-cli/releases/download/v2.12.0/wp-cli-2.12.0.phar
  curl -fsSL -o "$TMP/wp" $B; curl -fsSL -o "$TMP/wp.sha512" $B.sha512
  [ "$(sha512sum < "$TMP/wp" | cut -d' ' -f1)" = "$(cut -d' ' -f1 < "$TMP/wp.sha512")" ] || stop "WP-CLI download is damaged. Run this again."
  install -m 755 "$TMP/wp" /usr/local/bin/wp
fi
PHPV=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
SOCK=/run/php/php$PHPV-fpm.sock
rm -f "/etc/php/$PHPV/fpm/conf.d/99-sapttech.ini" # an earlier version changed the limits for every site
systemctl enable -q --now "php$PHPV-fpm" nginx
systemctl reload "php$PHPV-fpm"

put() { # put SOURCE TARGET: replace one folder
  rm -rf "$2.new"; cp -r "$DIR/$1" "$2.new"; chown -R www-data:www-data "$2.new"
  rm -rf "$2"; mv "$2.new" "$2"
}

if [ ! -f "$WEB/wp-config.php" ] || ! wp core is-installed 2>/dev/null; then
  echo "== Installing WordPress"
  install -d -o www-data -g www-data "$WEB"
  [ -f "$WEB/wp-load.php" ] || wp core download
  if [ ! -f "$WEB/wp-config.php" ]; then
    DBP=$(openssl rand -hex 20)
    mysql <<SQL
CREATE DATABASE IF NOT EXISTS sapttech_wp CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'sapttech_wp'@'localhost' IDENTIFIED BY '$DBP';
ALTER USER 'sapttech_wp'@'localhost' IDENTIFIED BY '$DBP';
GRANT ALL PRIVILEGES ON sapttech_wp.* TO 'sapttech_wp'@'localhost';
SQL
    wp config create --dbname=sapttech_wp --dbuser=sapttech_wp --prompt=dbpass <<<"$DBP" >/dev/null
    chmod 640 "$WEB/wp-config.php"
  fi
  PASS=$(openssl rand -hex 10)
  wp core install --url="http://$NAME" --title="SaptTech Labs" --admin_user=sapttech --admin_password="$PASS" --admin_email=info@sapttechlabs.com --skip-email
  ( umask 077; printf 'User: sapttech\nPassword: %s\n' "$PASS" > "$LOGIN" )
  wp post delete 1 2 --force || true
  wp option update blog_public 0
fi

printf 'upload_max_filesize=32M\npost_max_size=34M\nmemory_limit=256M\n' > "$WEB/.user.ini" # this site only

echo "== Updating theme and plugin"
put sapttech "$WEB/wp-content/themes/sapttech"
put sapttech-core "$WEB/wp-content/plugins/sapttech-core"
wp plugin activate sapttech-core
wp theme activate sapttech
if [ -z "$(wp option get sapttech_imported 2>/dev/null || true)" ]; then
  echo "== Adding pages, case studies and articles (a few minutes)"
  put sapttech-import "$WEB/wp-content/plugins/sapttech-import"
  wp plugin activate sapttech-import
  wp sapttech import
  wp option update sapttech_imported 1
  wp plugin deactivate sapttech-import
  rm -rf "$WEB/wp-content/plugins/sapttech-import"
elif [ -n "$CONTENT" ]; then
  echo "== Updating pages and case studies"
  BACKUP=/root/sapttech-db-$(date +%Y%m%d%H%M%S).sql
  ( umask 077; wp db export - > "$BACKUP" ) && tail -n 5 "$BACKUP" | grep -q 'Dump completed' || stop "the database backup failed. The content was not changed."
  echo "Database backup: $BACKUP"
  put sapttech-import "$WEB/wp-content/plugins/sapttech-import"
  wp plugin activate sapttech-import
  wp sapttech update
  wp plugin deactivate sapttech-import
  rm -rf "$WEB/wp-content/plugins/sapttech-import"
fi

NAMES=$NAME; [ "$NAME" = sapttechlabs.com ] && NAMES="sapttechlabs.com www.sapttechlabs.com"
if ! grep -q "server_name $NAMES;" "$CONF" 2>/dev/null || ! grep -q "$WEB" "$CONF"; then
  [ -f "$CONF" ] && cp "$CONF" "/root/sapttechlabs-nginx-$(date +%s).bak"
  cat > "$CONF" <<NG
server {
    listen 80;
    listen [::]:80;
    server_name $NAMES;
    root $WEB;
    index index.php;
    client_max_body_size 32M;
    server_tokens off;
    gzip on;
    gzip_types text/css application/javascript text/javascript image/svg+xml;

    location ~ /\.(?!well-known) { return 404; }
    location = /xmlrpc.php { return 404; }
    location ~* ^/wp-content/uploads/.*\.php\$ { return 404; }
    location ~* \.(webp|png|jpe?g|gif|svg|woff2|css|js)\$ { expires 30d; try_files \$uri =404; }
    location / { try_files \$uri \$uri/ /index.php?\$args; }
    location ~ \.php\$ {
        try_files \$uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        fastcgi_pass unix:$SOCK;
        fastcgi_read_timeout 120s;
    }
}
NG
  ln -sfn "$CONF" /etc/nginx/sites-enabled/sapttechlabs
fi
nginx -t || stop "nginx did not accept the config. The old one is in /root."
systemctl reload nginx
if command -v ufw >/dev/null && ufw status | grep -q '^Status: active'; then ufw allow 80/tcp; ufw allow 443/tcp; fi

SCHEME=http
if [ "$TLS" = https ]; then
  apt-get install -y -q --no-remove certbot python3-certbot-nginx
  ARGS=(); for n in $NAMES; do ARGS+=(-d "$n"); done
  certbot --nginx "${ARGS[@]}" --redirect --agree-tos --register-unsafely-without-email --non-interactive || stop "no certificate. Check that DNS for $NAMES points to this server."
fi
grep -q 'listen 443' "$CONF" && SCHEME=https
OLD=$(wp option get home); NEW=$SCHEME://$NAME
if [ "$OLD" != "$NEW" ]; then
  wp search-replace "$OLD" "$NEW" --all-tables --skip-columns=guid --report-changed-only
  wp cache flush
fi
if [ "$NAME" = sapttechlabs.com ] && [ "$SCHEME" = https ]; then wp option update blog_public 1; fi
wp rewrite flush

for p in / /blog/ /case-study/ /crm/; do
  echo "Check $p: HTTP $(curl -ks -o /dev/null -w '%{http_code}' --resolve "$NAME:80:127.0.0.1" --resolve "$NAME:443:127.0.0.1" "$NEW$p")"
done
echo; echo "Website: $NEW/"; echo "WordPress login: $NEW/wp-admin/"
[ -f "$LOGIN" ] && { cat "$LOGIN"; echo "(Saved on the server in $LOGIN. Change the password after the first login.)"; }
exit 0
