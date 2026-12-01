# Gym VPS release candidate

Production source: main, Laravel 2.3.2, MySQL 8.0, PHP 8.3 FPM in Docker.
Target: gym.shayran.ir on the existing Debian/Nginx VPS. The one-time script requires a current main checkout, Docker Compose, Nginx, Certbot, DNS/ACME access and explicit --publish. It refuses to overwrite an existing /srv/gym or virtual host. Review scripts before running.

    git clone --single-branch --branch main https://github.com/cianium/gym.git gym-release
    sudo bash gym-release/deploy/vps/install.sh --publish

Before public activation the script builds an isolated runtime, runs PHP/JS regression tests and MySQL tests on a disposable DB, provisions an independent owner using the existing installer service, generates local secrets, and takes an initial backup. It configures a dedicated Nginx virtual host, HTTPS and localhost-only FPM, checks origin routes, and enables a daily local backup timer. No default admin password, shared database, public database port, GitHub Actions dependency or automatic deployment.

This is a release candidate, not a certification. Verify DNS/CDN origin routing, browser flows, SMS and actual gateway callbacks before commercial operation. Configure SMS/payment credentials privately; never enable mock checkout in production. Disable CDN caching for personalized/API pages. Existing projects are not intentionally modified. Use manual review and backup before future updates; the first-install script is not an updater. Backups are local, retained for 14 days; implement offsite copies and a restore drill. Keep GitHub Pages entirely separate from real data and credentials.
