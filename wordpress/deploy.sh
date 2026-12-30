#!/usr/bin/env bash
# Put the WordPress site on an Ubuntu server. Run on the Mac:
#   bash wordpress/deploy.sh ubuntu@SERVER_IP                         test site on the IP
#   bash wordpress/deploy.sh ubuntu@SERVER_IP sapttechlabs.com https  live, after DNS points to the server
# First run installs everything. Later runs only update the theme and the SaptTech Core plugin,
# so articles, pages and leads in WordPress are never overwritten.
set -euo pipefail
[ $# -ge 1 ] || { echo "Usage: bash wordpress/deploy.sh ubuntu@SERVER_IP [address] [https]"; exit 1; }
TARGET=$1; NAME=${2:-${TARGET#*@}}; TLS=${3:-}
[[ $NAME =~ ^[A-Za-z0-9.-]+$ ]] || { echo "Address can only be an IP or a domain name"; exit 1; }
[[ $TLS =~ ^(https)?$ ]] || { echo "The third option can only be: https"; exit 1; }
cd "$(dirname "$0")"
DIR=/tmp/sapttech-wp-$(date +%Y%m%d%H%M%S)
echo "Uploading to $TARGET ..."
COPYFILE_DISABLE=1 tar --no-xattrs -czf - --exclude .DS_Store sapttech sapttech-core sapttech-import server.sh | ssh "$TARGET" "mkdir -m 700 $DIR && tar xzf - -C $DIR"
ssh -t "$TARGET" "sudo bash $DIR/server.sh $DIR $NAME $TLS; code=\$?; sudo rm -rf $DIR; exit \$code"
