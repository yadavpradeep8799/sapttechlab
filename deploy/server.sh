#!/usr/bin/env bash
# Runs on the server as root. Called by deploy.sh.
set -euo pipefail
DIR=$1
BASE=/var/www/sapttechlabs
CONF=/etc/nginx/sites-available/sapttechlabs
LINK=/etc/nginx/sites-enabled/sapttechlabs

USED=$(ss -ltnpH 'sport = :80' || true)
if [ -n "$USED" ] && ! grep -q nginx <<<"$USED"; then
  echo "STOPPED: another program already uses port 80. Nothing was changed."; echo "$USED"; exit 1
fi
if ! command -v nginx >/dev/null; then
  apt-get update -q && DEBIAN_FRONTEND=noninteractive apt-get install -y -q nginx
fi

REL=$BASE/releases/$(date +%Y%m%d%H%M%S)
mkdir -p "$REL"
tar xzf "$DIR/site.tgz" -C "$REL" --no-same-owner
chown -R root:root "$REL"
find "$REL" -type d -exec chmod 755 {} +
find "$REL" -type f -exec chmod 644 {} +

[ -f "$CONF" ] && cp "$CONF" "$DIR/old.conf"
cp "$DIR/site.conf" "$CONF"
ln -sfn "$CONF" "$LINK"
if ! nginx -t; then
  echo "STOPPED: nginx did not accept the config. Putting the old one back."
  if [ -f "$DIR/old.conf" ]; then cp "$DIR/old.conf" "$CONF"; else rm -f "$LINK" "$CONF"; fi
  exit 1
fi
ln -sfn "$REL" "$BASE/current"
systemctl enable -q nginx
systemctl is-active -q nginx && systemctl reload nginx || systemctl start nginx
if command -v ufw >/dev/null && ufw status | grep -q '^Status: active'; then ufw allow 80/tcp; fi
sleep 1
NAME=$(awk '$1=="server_name"{gsub(";","",$2);print $2;exit}' "$CONF")
CODE=$(curl -s -o /dev/null -w '%{http_code}' -H "Host: $NAME" http://127.0.0.1/ || true)
echo "Local check: HTTP $CODE"
[ "$CODE" = 200 ]
