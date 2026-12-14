# BEACON OSAS Portal — Deployment Guide

The application is a server-rendered PHP 8.3+ / PostgreSQL application. The web
document root must be the `public/` directory, never the repository root.

## Requirements

- PHP 8.3 or newer (PHP 8.4 recommended)
- PHP extensions: `pdo_pgsql`, `mbstring`, `fileinfo`, `json`, `openssl`
- PostgreSQL 14 or newer
- Apache with `mod_rewrite` (or Nginx with an equivalent front-controller rule)
- Write access for the web-server user to:
  - `storage/logs/`
  - `storage/framework/sessions/`
  - `storage/uploads/`

## 1. Create the database

Using PostgreSQL CLI:

```sql
CREATE ROLE beacon_app LOGIN PASSWORD 'change-this-password';
CREATE DATABASE osas_beacon OWNER beacon_app;
```

The database owner has all privileges on `osas_beacon` and cannot touch any
other database — no extra `GRANT`s are needed. You can run
`scripts/create-db-user.sql` (edit the password first) to create both at once.

## 2. Configure the environment

Copy `.env.example` to `.env` and update the values:

```dotenv
APP_NAME="BEACON OSAS Portal"
APP_URL=https://portal.example.edu
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Asia/Manila
APP_DEMO_MODE=false

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=osas_beacon
DB_USERNAME=beacon_app
DB_PASSWORD=change-this-password

SESSION_NAME=beacon_session
SESSION_SECURE=true

MAIL_MAILER=mail
MAIL_FROM_ADDRESS=osas.support@uc.edu.ph
MAIL_FROM_NAME="BEACON OSAS Portal"
```

Notes:

- `APP_DEMO_MODE=true` shows demo login hints. Turn it off in production.
- `APP_DEBUG=false` must be used in production so stack traces are not exposed.
- `SESSION_SECURE=true` requires HTTPS.
- Keep `MAIL_MAILER=log` during local development. Mail is written to
  `storage/logs/mail.log`; use `mail` or an SMTP relay on real hosting.
- The `.env` file is gitignored and must never be committed.

## 3. Install and seed

From the project root:

```bash
php artisan migrate
php database/seed.php
```

Use `php database/seed.php --fresh` only for demo environments; it clears the
existing portal data before re-importing the seeded accounts.

Accounts after reseeding (password `Beacon@2026`):

| Role          | Email                       |
| ------------- | --------------------------- |
| Coordinator   | `josefina.reyes@uc.edu.ph`  |
| Administrator | `technical.admin@uc.edu.ph` |
| Student       | `ryan.delacruz@uc.edu.ph`   |

## 4. Laragon virtual host

1. Start Apache and PostgreSQL in Laragon.
2. Create the site with **Menu → Apache → sites-enabled → Add site**.
3. Set the document root to:

   ```text
   C:\path\to\osas_beacon\public
   ```

4. Use a host such as `osas-beacon.test`.
5. Open `http://osas-beacon.test/login`.

Laragon's `public/.htaccess` already sends non-file requests to `index.php`.

## 5. XAMPP / Apache virtual host

Add a virtual host in `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName osas-beacon.test
    DocumentRoot "C:/xampp/htdocs/osas_beacon/public"

    <Directory "C:/xampp/htdocs/osas_beacon/public">
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog "logs/osas-beacon-error.log"
    CustomLog "logs/osas-beacon-access.log" combined
</VirtualHost>
```

Add the host entry to `C:\Windows\System32\drivers\etc\hosts`:

```text
127.0.0.1 osas-beacon.test
```

Restart Apache and open `http://osas-beacon.test/login`.

## 6. Local development server (no Apache)

```powershell
C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe -S 127.0.0.1:8081 -t public public/router.php
```

Then open `http://127.0.0.1:8081/login`.

## 7. Nginx equivalent

```nginx
server {
    listen 80;
    server_name osas-beacon.test;
    root /var/www/osas_beacon/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## 8. Render + Neon (cloud)

The repository ships a `render.yaml` blueprint and a `Dockerfile`, so the cloud
deployment is: **GitHub → Render (Docker) → Neon (PostgreSQL)**.

### 8.1 Database: Neon

1. Create a Neon project; the default branch is used for production.
2. Take the connection details from the Neon console:
   - **Host**: the **direct** endpoint — `ep-xxxxx.ap-southeast-1.aws.neon.tech`.
     Do **not** use the `-pooler` host (see §8.3).
   - **Database**: `neondb`
   - **Role**: `neondb_owner` (or a dedicated role)
3. SSL is mandatory: `DB_SSLMODE=require`.

The schema and the three bootstrap accounts were already migrated/seeded
against this database:

```powershell
$env:DB_HOST='ep-xxxxx.ap-southeast-1.aws.neon.tech'
$env:DB_DATABASE='neondb'; $env:DB_USERNAME='neondb_owner'
$env:DB_PASSWORD='...'; $env:DB_SSLMODE='require'
php artisan migrate --force
$env:SEED_COORDINATOR_PASSWORD='...'; $env:SEED_STUDENT_PASSWORD='...'; $env:SEED_ADMIN_PASSWORD='...'
php database/seed.php --minimal
```

`--minimal` seeds only the three accounts (passwords ≥ 12 characters) and no
demo content. `docker/start.sh` re-runs `migrate --force` on every boot, so
migrations stay current automatically.

### 8.2 Hosting: Render

1. Push `main` to GitHub.
2. In Render: **New → Blueprint**, connect the repository. Render reads
   `render.yaml` and creates the `osas-beacon` web service (Docker, free,
   singapore, health check `/up`, `autoDeploy: true`).
3. Fill in the `sync: false` environment variables:

   | Key | Value |
   | --- | --- |
   | `APP_URL` | `https://osas-beacon.onrender.com` (your service URL) |
   | `APP_KEY` | `php artisan key:generate --show` |
   | `DB_HOST` | Neon **direct** host (no `-pooler`) |
   | `DB_DATABASE` | `neondb` |
   | `DB_USERNAME` | `neondb_owner` |
   | `DB_PASSWORD` | Neon password |
   | `NVIDIA_API_KEY` | optional; AI features only |

4. Deploy. On boot, `docker/start.sh` rewrites Apache's listen port to
   `PORT`, runs migrations, caches config/routes/views, then starts Apache.

Because `autoDeploy` is on, every push to `main` redeploys. The health check
path is `/up`.

### 8.3 Why the direct endpoint

Neon's pooler (`-pooler` host) is a PgBouncer-style proxy intended for
serverless clients with many short-lived connections. Under PDO **prepared
statements** — which Laravel uses for every query — statements inside a
transaction can be silently aborted server-side while still reporting success
client-side; the next statement then fails with
`SQLSTATE[25P02] In failed sql transaction`, masking the original error.

Render runs a persistent Apache/PHP-FPM server with a small, steady set of
connections, which is exactly what the **direct** endpoint is for. Use it.

### 8.4 `DB_HOST` is managed by the blueprint

`render.yaml` sets `DB_HOST` with an explicit `value:` rather than
`sync: false`, and this is deliberate. A hand-typed value in Render's
Environment tab once carried a stray copy-paste annotation
(`ep-...neon.tech <- no -pooler`), so libpq could not parse the DSN:
`SQLSTATE[08006] missing "=" after "<-" in connection info string`.
Every query then failed — including the session read — so **all pages
returned 500** while `/up` (no DB, no session) stayed 200.

Blueprint-managed values are reviewable in git and reproducible;
dashboard-only values are not. If you must override something in the
dashboard, mirror it back into `render.yaml`.

`docker/start.sh` also runs `php artisan db:monitor` before migrating
and aborts the boot (non-zero exit) when the database is unreachable,
because `artisan` historically returned failure statuses without
calling `exit()`, which let `set -e` pass a broken deploy.

### 8.5 Keep-alive (free plan)

The free plan sleeps after ~15 minutes without HTTP traffic, so the first
visitor after an idle period waits for a cold start (roughly 30–60 seconds).
`.github/workflows/keep-awake.yml` pings `https://osas-beacon.onrender.com/up`
every 10 minutes via a scheduled GitHub Actions run — the repository is
public, so those runs are free. It retries transient failures, allows 90
seconds for a wake-up, and can be fired manually from the Actions tab
(`workflow_dispatch`). GitHub disables scheduled workflows after 60 days
without repository activity, so re-enable it if the repo goes quiet.

Prefer an external monitor? Point any free uptime service (UptimeRobot,
cron-job.org, an Uptime Kuma probe) at `/up` on a 10-minute interval and
delete the workflow.

`/up` is only Laravel's stock health route (`bootstrap/app.php`) and does
**not** touch the database, so the ping alone stays green while every image
in the portal 404s. The same workflow therefore runs a `data` job on the same
10-minute schedule that queries PostgreSQL directly (`files` and `users`
counts) and lists the bucket's objects with the R2 credentials. Either failing
turns the run red, which emails you.

### 8.6 Backups and restore

**Why not rely on Aiven's own backups:** they are encrypted and *not
downloadable* (you must supply your own `pg_dump`), and they are deleted
30 days after the service is deleted. A powered-off service is deleted
automatically after 180 days. A dump we control is the only restore path
that survives losing the service.

**Nightly.** `.github/workflows/backup-db.yml` runs at 18:15 UTC
(02:15 Asia/Manila) and:

1. `pg_dump --format=custom` into a `postgres:18-alpine` container, then
   `pg_restore --list` to prove the archive is readable before uploading;
2. uploads to `s3://<bucket>/backups/osas-YYYY-MM-DD.dump` on R2;
3. downloads it back and compares SHA-256, so a truncated upload fails the
   run instead of looking like protection;
4. prunes anything in `backups/` older than 14 days.

`pg_dump` refuses to dump from a server with a **higher** major version than
itself, so the `container.image` tag must stay at or above the Aiven server
major (currently 18). Bump it when Aiven is upgraded.

**Required repository secrets** (both workflows share this set):

| Secret | Value |
| --- | --- |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Aiven console → service → Overview → Connection Information |
| `R2_ACCOUNT_ID`, `R2_BUCKET` | Cloudflare dashboard → R2 |
| `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY` | R2 → Manage → API Tokens (Object Read & Write) |

**Manual backup:**

```powershell
$env:PGSSLMODE = 'require'
$env:PGPASSWORD = '<DB_PASSWORD>'
pg_dump -h <DB_HOST> -p <DB_PORT> -U <DB_USER> -d <DB_NAME> -Fc -f osas-$(Get-Date -Format yyyy-MM-dd).dump
```

**Restore:**

```powershell
pg_restore -h <DB_HOST> -p <DB_PORT> -U <DB_USER> -d <DB_NAME> --clean --if-exists osas-2026-12-14.dump
```

**Where media lives.** Uploaded files are **not** in the dump — they are
Cloudflare R2 objects referenced by `files.stored_name` (`r2:<key>`). The
bucket must stay **private**: every download is a presigned redirect issued
by `FileStorage::download()` *after* the `files` row is read, so the
database is the index for all media. That also means a database outage makes
every image 404 even though the objects are intact, and why the `data` job
watches both services.

## 9. Post-deployment checks

Security assessment findings, applied fixes and re-runnable probes are
recorded in [`docs/SECURITY.md`](SECURITY.md).

- Visit `/login` and sign in as each role.
- Confirm the student portal only exposes that student's records.
- Confirm an Administrator can manage Student and Coordinator accounts but
  cannot edit, deactivate or change the role of an Administrator account.
- Confirm a Coordinator can view an Administrator account but cannot edit,
  deactivate or change its role (action buttons hidden; direct URL returns 403).
- Confirm an Administrator's My Profile page offers only email and password
  editing (name, role and username read-only; no photo or department fields).
- Download a report CSV and open its print view.
- Submit a support reply and confirm the student bell updates.
- Upload a school ID or announcement attachment and download it through the
  authorised route.
- Check `storage/logs/mail.log` if `MAIL_MAILER=log`.
- Confirm `APP_DEBUG=false`, `APP_DEMO_MODE=false`, and HTTPS redirects.
- `curl -I /login` and confirm `x-content-type-options`, `referrer-policy`,
  `x-frame-options`, `content-security-policy: frame-ancestors 'self'`,
  `strict-transport-security` (HTTPS only) and **no** `x-powered-by`.

## 10. Common problems

**`database "osas_beacon" does not exist`**

Create the database first (see §1), then run `php artisan migrate` against the
same PostgreSQL instance configured in `.env`. If Laragon was upgraded, check
that its data directory and port match `DB_PORT`.

**`SQLSTATE[25P02] In failed sql transaction` during `migrate`**

The reported statement is only a cascade — an earlier statement in the same
transaction already failed. The usual cause on Neon is connecting through the
`-pooler` host: switch `DB_HOST` to the **direct** endpoint (§8.3).

**`SQLSTATE[08006] ... missing "=" after ... in connection info string`**

`DB_HOST` is not a bare hostname — something extra is glued onto it (a
copy-paste note, an arrow, trailing text). Fix it in `render.yaml`, not only
in the Render dashboard (§8.4). Note the boot symptom: `/up` stays 200 while
every other page 500s, because the health check touches neither the database
nor the session store.

**404 for every route**

Apache `mod_rewrite` is disabled, `AllowOverride` is off, or the document root
is the repository root instead of `public/`.

**500 after upload or storage actions**

Check that `storage/uploads/` and `storage/logs/` are writable by the web user.
Also inspect `storage/logs/php-error.log`.

**Users cannot stay signed in**

Check `SESSION_NAME`, cookie permissions, `APP_URL`, and set
`SESSION_SECURE=true` only when the site is served over HTTPS.

## 10. Legacy URLs

Requests for old `.html` URLs are redirected by `LegacyRedirectController`
after login. The original static pages were removed from the repository;
they existed only as a reference archive.
