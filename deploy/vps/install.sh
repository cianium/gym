#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
fail(){ echo "ERROR: $*" >&2; exit 1; }
[[ $EUID -eq 0 ]] || fail "Run as sudo."
[[ "$#" -eq 1 && "$1" == "--publish" ]] || fail "Explicit --publish required. First installation only."
domain=gym.shayran.ir
base=/srv/gym
repo=$base/repo
state=$base/state
source_repo=$(cd "$(dirname "$0")/../.." && pwd)
url=https://github.com/cianium/gym.git
for cmd in git docker nginx certbot curl openssl flock ss systemctl gzip tar; do command -v "$cmd" >/dev/null || fail "Missing $cmd"; done
docker compose version >/dev/null
docker info >/dev/null
nginx -t
exec 9>/run/lock/gym-install.lock
flock -n 9 || fail "Another installation is running."
[[ ! -e "$base" ]] || fail "$base exists. No overwrite or automatic reset."
[[ -z "$(docker ps -aq --filter label=com.docker.compose.project=gym)" && -z "$(docker volume ls -q --filter label=com.docker.compose.project=gym)" && -z "$(docker network ls -q --filter label=com.docker.compose.project=gym)" ]] || fail "An existing Gym Docker project was found; do not overwrite."
[[ ! -e /etc/systemd/system/gym-backup.service && ! -e /etc/systemd/system/gym-backup.timer ]] || fail "Existing Gym backup units found."
[[ -z "$(ss -H -ltn 'sport = :9310')" ]] || fail "TCP 9310 already occupied."
nginx_dump=$(nginx -T 2>/dev/null)
if grep -Eq 'server_name[[:space:]]+.*gym\.shayran\.ir([[:space:];]|$)' <<<"$nginx_dump"; then fail "Existing gym virtual host; review it first."; fi
conf=/etc/nginx/sites-available/gym.shayran.ir
enabled=/etc/nginx/sites-enabled/gym.shayran.ir
[[ ! -e "$conf" && ! -L "$conf" && ! -e "$enabled" && ! -L "$enabled" ]] || fail "Nginx site file already exists."
[[ "$(git -C "$source_repo" branch --show-current)" == main ]] || fail "Run this script from a main checkout."
sha=$(git -C "$source_repo" rev-parse HEAD)
remote=$(git ls-remote "$url" refs/heads/main | cut -f1)
[[ "$sha" == "$remote" && -n "$remote" ]] || fail "Local main is not the remote main; fetch and review first."
git -C "$source_repo" diff --quiet HEAD -- || fail "Tracked changes in source checkout."
read -r -p 'Brand [ARASH FITNESS]: ' brand
if [[ -z "$brand" ]]; then brand='ARASH FITNESS'; fi
read -r -p 'Coach full name: ' coach
read -r -p 'Admin username: ' admin
read -r -p 'Admin email (also used for TLS notices): ' email
read -r -p 'Admin Iranian mobile (09xxxxxxxxx): ' phone
read -rs -p 'Admin password (16+ characters): ' password; echo
read -rs -p 'Repeat password: ' confirmation; echo
[[ "$password" == "$confirmation" && ${#password} -ge 16 ]] || fail "Password mismatch or too short."
[[ -n "$coach" && "$admin" =~ ^[a-zA-Z0-9_.-]{3,40}$ && "$email" == *@*.* && "$phone" =~ ^09[0-9]{9}$ ]] || fail "Invalid owner details."
unset confirmation
install -d -m 0755 "$base"
install -d -m 0700 "$state" "$base/backups"
(umask 022; git clone --single-branch --branch main "$url" "$repo")
[[ "$(git -C "$repo" rev-parse HEAD)" == "$sha" ]] || fail "main changed during clone."
# Nginx must traverse only the public tree; secrets remain inaccessible.
chmod 0755 "$repo"
find "$repo/public_html" -type d -exec chmod 0755 {} +
find "$repo/public_html" -type f -exec chmod 0644 {} +
compose(){ docker compose -f "$repo/deploy/vps/compose.yml" "$@"; }
qa=$base/qa
net=gym-qa-$$
qdb=gym-qa-db-$$
qa_created=0
qdb_created=0
site_created=0
published=0
cleanup(){
  code=$?
  if [[ "$qdb_created" == 1 ]]; then docker rm -fv "$qdb" >/dev/null 2>&1 || true; fi
  if [[ "$qa_created" == 1 ]]; then docker network rm "$net" >/dev/null 2>&1 || true; fi
  if [[ "$code" != 0 && "$published" == 0 ]]; then
    if [[ "$site_created" == 1 ]]; then rm -f "$enabled" "$conf"; nginx -t && systemctl reload nginx || true; fi
    compose stop php scheduler >/dev/null 2>&1 || true
    echo "Installation halted; no public app activation. Inspect /srv/gym and logs; do not delete data or rerun blindly." >&2
  fi
}
trap cleanup EXIT
echo '=== Build isolated PHP runtime ==='
docker build -t gym-php:local "$repo/deploy/vps"
docker pull mysql:8.0
docker pull node:22-bookworm-slim
echo '=== Disposable QA (never uses production DB) ==='
mkdir -p "$qa"
git -C "$repo" archive HEAD | tar -xf - -C "$qa"
mkdir -p "$qa/laravel_core/bootstrap/cache" "$qa/laravel_core/storage/framework/cache/data" "$qa/laravel_core/storage/framework/sessions" "$qa/laravel_core/storage/framework/views" "$qa/laravel_core/storage/logs"
chown -R 33:33 "$qa"
docker network create "$net" >/dev/null
qa_created=1
docker run -d --name "$qdb" --network "$net" --network-alias qa-db -e MYSQL_ROOT_PASSWORD=disposable-gym-qa-only -e MYSQL_DATABASE=test_arash_fitness -e MYSQL_USER=qa -e MYSQL_PASSWORD=disposable-gym-test-only mysql:8.0 >/dev/null
qdb_created=1
ready=0
for i in $(seq 1 90); do
  if docker exec "$qdb" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -h127.0.0.1 -e "SELECT 1" >/dev/null' 2>/dev/null; then ready=1; break; fi
  sleep 2
done
[[ "$ready" == 1 ]] || fail "QA database not ready."
qphp(){ docker run --rm --network "$net" --user 33:33 -e COMPOSER_HOME=/tmp/composer -e APP_ENV=testing -e DB_CONNECTION=mysql -e DB_HOST=qa-db -e DB_PORT=3306 -e DB_DATABASE=test_arash_fitness -e DB_USERNAME=qa -e DB_PASSWORD=disposable-gym-test-only -e ARASH_ALLOW_DESTRUCTIVE_TESTS=YES_DISPOSABLE_DATABASE -v "$qa:/app" gym-php:local "$@"; }
qphp composer install --no-interaction --prefer-dist --no-progress
qphp composer check-platform-reqs
qphp sh -ec 'find app bootstrap config database routes tests -type f -name "*.php" -print0 | xargs -0 -n1 php -l'
qphp php tests/static_runtime_regressions.php
qphp php tests/route_security_smoke.php
docker run --rm -v "$qa:/app:ro" -w /app node:22-bookworm-slim sh -ec 'find public_html/assets -type f -name "*.js" -print0 | xargs -0 -n1 node --check; cd laravel_core; node tests/client_checkout_gate.mjs'
qphp php vendor/bin/phpunit --configuration phpunit.mysql.xml --fail-on-skipped --fail-on-risky
docker rm -fv "$qdb" >/dev/null; qdb_created=0
docker network rm "$net" >/dev/null; qa_created=0
rm -rf -- "$qa"
echo '=== Provision independent database and persistent secrets ==='
mkdir -p "$repo/laravel_core/bootstrap/cache" "$repo/laravel_core/storage"
mkdir -p "$state/cache" "$state/storage/app/private_downloads" "$state/storage/app/public/media" "$state/storage/app/backups" "$state/storage/framework/cache/data" "$state/storage/framework/sessions" "$state/storage/framework/views" "$state/storage/logs"
chown -R 33:33 "$state/cache" "$state/storage"
# The bind-mounted leaf paths are accessible in containers without exposing the parent state directory.
dbpass=$(openssl rand -hex 32)
rootpass=$(openssl rand -hex 32)
appkey=$(openssl rand -base64 32)
vaultkey=$(openssl rand -base64 32)
printf 'MYSQL_DATABASE=gym\nMYSQL_USER=gym\nMYSQL_PASSWORD=%s\nMYSQL_ROOT_PASSWORD=%s\n' "$dbpass" "$rootpass" > "$state/mysql.env"
cat > "$repo/laravel_core/.env" <<ENV
APP_NAME="ARASH FITNESS"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$appkey
APP_URL=https://$domain
APP_TIMEZONE=Asia/Tehran
APP_LOCALE=fa
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=gym
DB_USERNAME=gym
DB_PASSWORD=$dbpass
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
PAYMENT_SANDBOX=false
ZARINPAL_SANDBOX=false
SEP_SANDBOX=false
BACKUP_ENCRYPTION_KEY=base64:$vaultkey
LOG_LEVEL=error
MAIL_MAILER=log
ATHLETE_MELIPAYAMAK_TOKEN=
ATHLETE_MELIPAYAMAK_BODY_ID=
BOOKING_MELIPAYAMAK_TOKEN=
BOOKING_MELIPAYAMAK_BODY_ID=
ENV
openssl rand -hex 32 > "$state/storage/installer_setup.token"
chown 33:33 "$repo/laravel_core/.env" "$state/storage/installer_setup.token"
chmod 0600 "$repo/laravel_core/.env" "$state/storage/installer_setup.token" "$state/mysql.env"
unset dbpass rootpass appkey vaultkey
compose up -d --wait db
runtime(){ docker run --rm --network gym_default -v "$repo:/app" -v "$state/storage:/app/laravel_core/storage" -v "$state/cache:/app/laravel_core/bootstrap/cache" "$@"; }
runtime -e COMPOSER_ALLOW_SUPERUSER=1 gym-php:local composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader
chown -R 33:33 "$state/cache"
runtime gym-php:local composer check-platform-reqs --no-dev
# Grant installer temporary write access to the core directory for its atomic .env update.
chgrp 33 "$repo/laravel_core"; chmod 0775 "$repo/laravel_core"
printf '%s\n' "$brand" "$coach" "$admin" "$email" "$phone" "$password" | docker run --rm -i --network gym_default --user 33:33 -v "$repo:/app" -v "$state/storage:/app/laravel_core/storage" -v "$state/cache:/app/laravel_core/bootstrap/cache" gym-php:local php /app/deploy/vps/setup.php
unset password
chmod 0755 "$repo/laravel_core"
chown -R 33:33 "$state/cache"
runtime --user 33:33 gym-php:local php installer/release_preflight.php
runtime --user 33:33 gym-php:local php artisan migrate:status
[[ -f "$state/storage/installed.lock" && ! -e "$state/storage/installer_setup.token" ]] || fail "Installer did not lock securely."
echo "$sha" > "$state/release.commit"
bash "$repo/deploy/vps/backup.sh"
echo '=== HTTPS and virtual host ==='
install -d -m 0755 "$base/acme"
cat > "$conf" <<'NGINX'
server {
    listen 80;
    server_name gym.shayran.ir;
    location ^~ /.well-known/acme-challenge/ { root /srv/gym/acme; try_files $uri =404; }
    location / { return 503; }
}
NGINX
site_created=1
ln -s "$conf" "$enabled"
nginx -t; systemctl reload nginx
certbot certonly --webroot -w "$base/acme" -d "$domain" --non-interactive --agree-tos --email "$email" --keep-until-expiring
[[ -r /etc/letsencrypt/live/gym.shayran.ir/fullchain.pem && -r /etc/letsencrypt/live/gym.shayran.ir/privkey.pem ]] || fail "TLS certificate not found under expected name."
cat > "$conf" <<'NGINX'
server {
    listen 80;
    server_name gym.shayran.ir;
    location ^~ /.well-known/acme-challenge/ { root /srv/gym/acme; try_files $uri =404; }
    location / { return 301 https://gym.shayran.ir$request_uri; }
}
server {
    listen 443 ssl;
    server_name gym.shayran.ir;
    ssl_certificate /etc/letsencrypt/live/gym.shayran.ir/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/gym.shayran.ir/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    root /srv/gym/repo/public_html;
    index index.php;
    client_max_body_size 36m;
    add_header Strict-Transport-Security "max-age=31536000" always;
    add_header X-Content-Type-Options nosniff always;
    location ~ /\. { deny all; }
    location = /api/v1/install/run { return 403; }
    location = /spa-shell.html { return 404; }
    location ^~ /laravel_core/ { return 404; }
    location ^~ /deploy/ { return 404; }
    location / { try_files $uri /index.php?$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /app/public_html/index.php;
        fastcgi_param HTTPS on;
        fastcgi_pass 127.0.0.1:9310;
        fastcgi_read_timeout 60s;
    }
    location ~ \.php(?:/|$) { return 404; }
}
NGINX
compose up -d php
nginx -t; systemctl reload nginx
# Direct origin checks bypass any CDN; TLS and hostname remain verified.
check(){ curl --fail --silent --show-error --max-time 15 --resolve "$domain:443:127.0.0.1" "https://$domain$1"; }
for i in $(seq 1 30); do if check /up >/dev/null 2>&1; then break; fi; sleep 2; done
check /up >/dev/null
check / >/dev/null
check /athlete >/dev/null
check /api/v1/bootstrap >/dev/null
for path in /.env /.git/config /laravel_core/.env /api/v1/install/run; do
  status=$(curl -sS -o /dev/null -w '%{http_code}' --resolve "$domain:443:127.0.0.1" "https://$domain$path")
  [[ "$status" == 403 || "$status" == 404 ]] || fail "Unexpected response for protected path: $path ($status)"
done
compose up -d scheduler
cat > /etc/systemd/system/gym-backup.service <<'UNIT'
[Unit]
Description=Gym database and private storage backup
After=docker.service
Requires=docker.service
[Service]
Type=oneshot
ExecStart=/bin/bash /srv/gym/repo/deploy/vps/backup.sh
UNIT
cat > /etc/systemd/system/gym-backup.timer <<'UNIT'
[Unit]
Description=Daily Gym backup
[Timer]
OnCalendar=daily
Persistent=true
RandomizedDelaySec=15m
[Install]
WantedBy=timers.target
UNIT
systemctl daemon-reload
systemctl enable --now gym-backup.timer
published=1
echo "GYM RELEASE INSTALLED: $sha"
echo "Origin: https://$domain"
echo 'SMS, real payments, CDN behavior and browser acceptance still need operator verification.'
echo 'No automatic pull/deploy is enabled.'
compose ps
