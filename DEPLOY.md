# Deploying to hiideals (Docker + Cloudflare tunnel)

Three containers: **app** (Nginx + PHP-FPM + Chromium), **scheduler** (cron +
queue), **db** (MySQL 8.4, auto-imports the seed dump on first run).

## 1. Copy the project to hiideals
From your PC (over Tailscale SSH). Skip vendor/node_modules — the image rebuilds them.

```bash
rsync -az --delete \
  --exclude vendor --exclude node_modules --exclude .git \
  --exclude .env --exclude storage/logs \
  "D:/Own Softs/School Erp/extracted/backend-web/" \
  omkar@100.99.97.110:/DATA/school-erp/
```

## 2. Create the production .env  (on hiideals, in /DATA/school-erp)
```bash
cp .env.production.example .env.production
nano .env.production
```
Fill in:
- `APP_NAME` — your brand
- `APP_URL` — `https://your-domain` (exact, no trailing slash)
- `DB_PASSWORD` — must match `MYSQL_PASSWORD` in `docker-compose.yml`
- `MAIL_*` — your SMTP (or set later in Settings)

`APP_KEY` is already generated in the file — leave it.

## 3. Build & start
```bash
docker compose up -d --build
```
First boot: the image builds (~5 min) and MySQL imports `docker/db-init/01-schema.sql`
automatically. Check logs:
```bash
docker compose logs -f app
```

## 4. Point the Cloudflare tunnel at it
The app listens on host port **8091**. Add an ingress rule to your existing
cloudflared config (same tunnel that serves EventFlow):
```yaml
  - hostname: hi-educare.researcheducationsociety.in
    service: http://localhost:8091
```
Then restart cloudflared. In the Cloudflare dashboard add the matching DNS (CNAME → tunnel).

## 5. Set your super-admin password
The seed dump ships with the vendor's hashed password. Reset it:
```bash
docker compose exec app php artisan tinker --execute="\$u=App\Models\User::where('email','superadmin@example.com')->first();\$u->password=Illuminate\Support\Facades\Hash::make('YOUR_STRONG_PASSWORD');\$u->save();echo 'done';"
```

## Updating later (vendor patch)
1. `rsync` the new files up (same command).
2. `docker compose up -d --build`
3. If the update ships migrations: `docker compose exec -e RUN_MIGRATIONS=true app php artisan migrate --force`

## Backups
```bash
docker compose exec db mysqldump -u root -p'<root pw>' school_erp > backup_$(date +%F).sql
```

## Common issues
- **Blank page / assets 404** → the tunnel isn't pointing at :8091, or `APP_URL` is wrong.
- **"No application encryption key"** → `APP_KEY` empty in `.env.production`.
- **DB connection refused** → `DB_PASSWORD` in `.env.production` ≠ `MYSQL_PASSWORD` in compose.
- **Broken logos/uploads** → run `docker compose exec app php artisan storage:link`.
