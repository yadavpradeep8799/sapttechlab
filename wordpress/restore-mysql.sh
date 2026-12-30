#!/usr/bin/env bash
# Puts MySQL 8.0 and its original data back after MariaDB replaced it, and moves the
# SaptTech WordPress database into it. Nothing is deleted: every data folder is kept.
# Run on the server:  sudo bash restore-mysql.sh
set -euo pipefail
OLD=/var/lib/mysql-8.0; DATA=/var/lib/mysql; T=$(date +%Y%m%d%H%M%S)
SAFE=/var/lib/mysql-8.0-copy-$T; MARIA=/var/lib/mysql-mariadb-$T; DUMP=/root/sapttech_wp-$T.sql
stop() { echo "STOPPED: $1"; exit 1; }
[ "$(id -u)" = 0 ] || stop "run this with sudo."
[ -d "$OLD/mysql" ] && [ -f "$OLD/ibdata1" ] && [ -f "$OLD/mysql.ibd" ] || stop "$OLD is not a complete MySQL 8.0 data folder. Nothing was changed."
command -v mariadbd >/dev/null || stop "MariaDB is not installed, so there is nothing to undo."
[ ! -L "$DATA" ] && ! mountpoint -q "$DATA" || stop "$DATA is a link or a separate disk. Nothing was changed."
EXTRA=$(mariadb -N -e "SELECT schema_name FROM information_schema.schemata WHERE schema_name NOT IN ('mysql','sys','information_schema','performance_schema','sapttech_wp')")
[ -z "$EXTRA" ] || stop "MariaDB also has these new databases: $(echo $EXTRA). Nothing was changed."
NEED=$(du -sk "$OLD" | cut -f1); FREE=$(df -Pk /var/lib | awk 'NR==2{print $4}')
[ "$FREE" -gt $((NEED + 1048576)) ] || stop "not enough disk space for a safety copy (need $((NEED/1024+1024)) MB, free $((FREE/1024)) MB). Nothing was changed."

echo "== Downloading MySQL 8.0 before touching anything"
export DEBIAN_FRONTEND=noninteractive
SIM=$(apt-get install -s mysql-server-8.0 mysql-server)
BAD=$(awk '/^Remv/{print $2}' <<<"$SIM" | grep -v '^mariadb-' || true)
[ -z "$BAD" ] || stop "this would also remove: $(echo $BAD). Nothing was changed."
apt-get install -y -q --download-only mysql-server-8.0 mysql-server

echo "== Saving the SaptTech WordPress database"
( umask 077; mariadb-dump --single-transaction sapttech_wp > "$DUMP" )
tail -1 "$DUMP" | grep -q 'Dump completed' || stop "the WordPress database could not be saved. Nothing was changed."

echo "== Safety copy of the original data in $SAFE"
cp -a "$OLD" "$SAFE"

echo "== Switching back"
systemctl stop mariadb
mv "$DATA" "$MARIA"
mv "$OLD" "$DATA"
if ! apt-get install -y -q -o Dpkg::Options::=--force-confold mysql-server-8.0 mysql-server; then
  echo "MySQL did not install cleanly. Original data: $DATA and $SAFE"; journalctl -u mysql -n 40 --no-pager || true; exit 1
fi
systemctl enable -q mysql; systemctl start mysql
for _ in $(seq 30); do mysqladmin ping >/dev/null 2>&1 && break; sleep 1; done
systemctl is-active -q mysql || { journalctl -u mysql -n 40 --no-pager; stop "MySQL is not running. Original data: $SAFE"; }
echo "MySQL is running with the original data. The other websites should work now."

echo "== Moving the SaptTech WordPress database into MySQL"
Q=(mysql)
if ! mysql -e 'SELECT 1' >/dev/null 2>&1; then echo "Type the MySQL root password (the one used before today):"; Q=(mysql -u root -p"$(read -rs P; echo "$P")"); fi
"${Q[@]}" -e 'SHOW DATABASES'
if [ -n "$("${Q[@]}" -N -e "SHOW DATABASES LIKE 'sapttech_wp'")" ]; then stop "a sapttech_wp database is already in MySQL. It was left alone."; fi
C=/var/www/sapttechlabs-wp/wp-config.php
PW=$(php -r 'preg_match("/DB_PASSWORD.,\s*.([0-9a-f]{40})./", file_get_contents($argv[1]), $m); echo $m[1] ?? "";' "$C")
[ -n "$PW" ] || stop "could not read the WordPress database password. The dump is $DUMP"
"${Q[@]}" <<SQL
CREATE DATABASE sapttech_wp CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'sapttech_wp'@'localhost' IDENTIFIED BY '$PW';
ALTER USER 'sapttech_wp'@'localhost' IDENTIFIED BY '$PW';
GRANT ALL PRIVILEGES ON sapttech_wp.* TO 'sapttech_wp'@'localhost';
SQL
sed '/^\/\*M!999999/d' "$DUMP" | "${Q[@]}" sapttech_wp
echo; echo "Done. Kept for safety: $SAFE, $MARIA, $DUMP"
