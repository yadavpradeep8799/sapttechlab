#!/usr/bin/env bash
# Upload the site to an Ubuntu server and serve it with nginx.
# Run on the Mac:  bash deploy/deploy.sh ubuntu@SERVER_IP [address]
# "address" is the IP or domain visitors will type. It defaults to the server's IP.
# Each run is a new release, and other sites on the server are left alone.
set -euo pipefail
[ $# -ge 1 ] || { echo "Usage: bash deploy/deploy.sh ubuntu@SERVER_IP [address]"; exit 1; }
TARGET=$1
NAME=${2:-${TARGET#*@}}
[[ $NAME =~ ^[A-Za-z0-9.-]+$ ]] || { echo "Address can only be an IP or a domain name"; exit 1; }
cd "$(dirname "$0")/.."
TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT

NOINDEX='add_header X-Robots-Tag "noindex" always;'
NAMES=$NAME
if [ "$NAME" = sapttechlabs.com ]; then NOINDEX='# live domain'; NAMES='sapttechlabs.com www.sapttechlabs.com'; fi
sed -e "s/__NAME__/$NAMES/" -e "s/__NOINDEX__/$NOINDEX/" deploy/nginx.conf.template > "$TMP/site.conf"
COPYFILE_DISABLE=1 tar czf "$TMP/site.tgz" --exclude '.DS_Store' ./*.html css js fonts images
cp deploy/server.sh "$TMP/server.sh"

DIR=/tmp/sapttech-deploy-$(date +%Y%m%d%H%M%S)
echo "Uploading to $TARGET ..."
tar cf - -C "$TMP" site.tgz site.conf server.sh | ssh "$TARGET" "mkdir -m 700 $DIR && tar xf - -C $DIR"
ssh -t "$TARGET" "sudo bash $DIR/server.sh $DIR; code=\$?; rm -rf $DIR; exit \$code"
echo "Open: http://$NAME/"
