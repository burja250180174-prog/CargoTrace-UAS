# CargoTrace Production Deployment & Readiness Guide

This guide covers production deployment preparation for **CargoTrace** based strictly on `composer.json`, `package.json`, `vite.config.js`, `.env.example`, `config/`, and `routes/`.

> **Important Note on Current Status:** CargoTrace is prepared and verified locally for deployment (`APP_ENV=local` in local development). It has **not** yet been deployed to a public hosting server. Do **not** deploy publicly before reviewing the security checklist in Section 2.

---

## 1. Server & Toolchain Requirements

- **OS:** Linux (Ubuntu 22.04/24.04 LTS recommended for hosting) or Windows Server
- **PHP:** `>= 8.3` with `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `tokenizer`, `xml`
- **Composer:** `2.x`
- **Node.js & npm:** Node.js `20 LTS+` / npm `10+` (used to build `public/build/` assets via Vite 8)
- **Database:** MySQL `8.0+`
- **Web Server:** Nginx + PHP-FPM 8.3 (or Apache with `mod_rewrite` / PHP-FPM)
- **TLS/HTTPS:** Valid SSL certificate (Let's Encrypt / managed TLS) required before enabling `SESSION_SECURE_COOKIE=true`

---

## 2. Production Security & Configuration Checklist

| Setting | Local / Current | Production Target | Notes |
|---------|----------------|-------------------|-------|
| `APP_ENV` | `local` | `production` | Enables encrypted/secure cookie defaults (`config/session.php`) |
| `APP_DEBUG` | `true` | `false` | Prevents stack trace leakage |
| `APP_KEY` | Generated locally | Fresh secret in hosting `.env` | Never commit `.env` to Git |
| `APP_URL` | `http://localhost:8000` | `https://your-domain.com` | Used for password reset links and Sanctum stateful domains |
| `APP_LOCALE` | `id` (enforced in `AppServiceProvider`) | `id` | Keeps UI & validation in Bahasa Indonesia |
| `SESSION_ENCRYPT` | `false` | `true` | Encrypts session payload at rest in `sessions` |
| `SESSION_SECURE_COOKIE` | `false` | `true` | Requires HTTPS |
| `SANCTUM_TOKEN_EXPIRATION` | `1440` | `1440` (or shorter) | 24-hour default API token TTL |
| `MAIL_MAILER` | `log` | `smtp` | Required so `/forgot-password` delivers real reset emails |
| Demo Seeded Passwords | Active in `UserSeeder` | Rotate or remove demo users | Never leave demo credentials active on public hosting |

---

## 3. Application Build & Setup Steps

```bash
# 1. Deploy source code (without .env, vendor, or node_modules)
git clone https://github.com/burja250180174-prog/CargoTrace-UAS.git /var/www/cargotrace
cd /var/www/cargotrace

# 2. Install production PHP dependencies
composer install --no-dev --optimize-autoloader

# 3. Install Node packages & build Tailwind CSS v4 + Vite 8 assets into public/build/
npm ci
npm run build

# 4. Prepare production environment file (never commit this file)
cp .env.example .env
php artisan key:generate
# Edit .env with production DB, APP_URL=https://..., MAIL_* SMTP, SESSION_SECURE_COOKIE=true, SESSION_ENCRYPT=true

# 5. Run database migrations
php artisan migrate --force

# 6. Optional: Seed initial Admin user / settings only (avoid demo customer passwords in public prod)
#    Or if deploying for UAS demo evaluation: php artisan db:seed --force

# 7. Link public storage (if public disk assets are used)
php artisan storage:link
```

---

## 4. Storage Permissions (Linux)

Ensure the web server / PHP-FPM user (`www-data`) owns or has write access to `storage/` and `bootstrap/cache/`:

```bash
chown -R www-data:www-data /var/www/cargotrace/storage /var/www/cargotrace/bootstrap/cache
chmod -R 775 /var/www/cargotrace/storage /var/www/cargotrace/bootstrap/cache
chmod 600 /var/www/cargotrace/.env
```

---

## 5. Web Server (Nginx + HTTPS) & Trusted Proxies

Configure Nginx root to `/var/www/cargotrace/public` with TLS 1.2/1.3:

```nginx
server {
    listen 80;
    server_name your-domain.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name your-domain.com;

    root /var/www/cargotrace/public;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/your-domain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/your-domain.com/privkey.pem;

    # CargoTrace SecurityHeaders middleware already emits X-Frame-Options: DENY,
    # X-Content-Type-Options, Referrer-Policy, CSP nonces, and HSTS (when HTTPS).

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

If CargoTrace runs behind a reverse proxy or load balancer (Cloudflare, AWS ALB, Nginx Proxy Manager), configure `trustProxies` in `bootstrap/app.php` (`$middleware->trustProxies(at: '...')`) so `$request->isSecure()` and rate-limiting `$request->ip()` evaluate the client protocol and IP accurately.

---

## 6. Mail, Queue Worker & Scheduler

- **Mail (`MAIL_MAILER=smtp`):** Configure `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` in `.env` so `POST /forgot-password` sends real reset links over TLS.
- **Queue (`QUEUE_CONNECTION=database`):** If switching notifications or mail to queued delivery, run a Supervisor/systemd worker executing `php artisan queue:work --sleep=3 --tries=3 --max-time=3600`.
- **Scheduler / Token Pruning:** Add a cron job for `* * * * * cd /var/www/cargotrace && php artisan schedule:run >> /dev/null 2>&1`, and periodically prune expired Sanctum tokens via `php artisan sanctum:prune-expired --hours=24`.
- **Backfill Utility (if migrating legacy data):** `php artisan cargotrace:backfill-initial-tracking --dry-run` previews shipments missing initial `CREATED` events.

---

## 7. Laravel Production Optimization Commands

Run after finalizing `.env` and migrations:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Note: clear caches cleanly before updating `.env` or routes (`php artisan optimize:clear`).

---

## 8. External API Notes (`config/cargotrace.php`)

- Ensure outbound HTTPS (port 443) is permitted from the application server to:
  - `https://nominatim.openstreetmap.org/search` (`GEOCODING_API_URL`)
  - `https://api.open-meteo.com/v1/forecast` (`WEATHER_API_URL`)
- Set a descriptive `GEOCODING_USER_AGENT` containing your domain/contact per Nominatim's usage policy.
- If TLS CA verification fails on custom environments, configure `EXTERNAL_API_CA_BUNDLE` in `.env`.

---

## 9. Database Backups & Rollback Recommendations

```bash
# Non-destructive MySQL dump
mysqldump -u cargotrace_user -p --single-transaction --quick cargotrace | gzip > cargotrace_$(date +%F).sql.gz
```

Retain daily backups off-server for at least 14–30 days. Never execute `migrate:fresh` or `db:wipe` against a live database.
