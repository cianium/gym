#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd /srv/gym
mkdir -p backups
exec 8>/srv/gym/state/backup.lock
flock -n 8 || exit 0
stamp=$(date -u +%Y%m%dT%H%M%SZ)
tmp=$(mktemp -d /srv/gym/backups/.partial.XXXXXX)
trap 'rm -rf -- "$tmp"' EXIT
docker compose -f repo/deploy/vps/compose.yml exec -T db sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --quick --no-tablespaces gym' | gzip -c > "$tmp/database.sql.gz"
tar -czf "$tmp/runtime.tar.gz" state/storage state/mysql.env repo/laravel_core/.env
git -C repo rev-parse HEAD > "$tmp/commit.txt"
(cd "$tmp"; gzip -t database.sql.gz; tar -tzf runtime.tar.gz >/dev/null; sha256sum database.sql.gz runtime.tar.gz commit.txt > SHA256SUMS; sha256sum -c SHA256SUMS)
mv "$tmp" "backups/$stamp"
trap - EXIT
# Retain 14 days of completed local backups; never touch other products.
find /srv/gym/backups -mindepth 1 -maxdepth 1 -type d -name '20??????T??????Z' -mtime +14 -exec rm -rf -- {} +
echo "Backup complete: /srv/gym/backups/$stamp"
