# ProjectWorlds Multi-School ERP — Update Guide

| | |
|---|---|
| **Update** | v3.5.0-beta → **v3.6.0-beta** |
| **Document Date** | 04-08-2026 |
| **Base Version** | 3.5.0-beta |
| **Target Version** | 3.6.0-beta |
| **Priority** | 🟠 **Major release — schedule during off-hours** |
| **Downtime** | ~5–10 minutes |

> **Pre-built bundle.** The v3.6.0-beta package ships with `vendor/` already built.
> You do **not** run `composer install` or `npm install` — just upload the files,
> run the migrations, and run the **new** seeders listed below.

---

## What's New in v3.6.0-beta

This is a large feature release. Highlights:

- **Surveys & Feedback** — survey builder, reporting/NPS, feedback triage board, recurring cycles, public links; respond in the parent & staff apps
- **Student–Teacher Chat** — 1-to-1 teacher ↔ student/parent messaging (parent & staff apps)
- **Gate Pass** — student early-exit / staff short-leave passes, QR gate terminal, attendance write-back
- **Campus Workers** — register + badge for contract/daily workers, with gate scanning
- **Compliance & Governance** — compliance packs, document vault + expiry, pre-export validation, inspection checklists
- **Engagement & Creatives** — birthday cards, festival banners, auto-greetings, home feed
- **Online Exam Pro** — 9 question types, sections, practice mode, topic mastery, full staff-app builder
- **Biometric ADMS** — real ZKTeco/eSSL push (`iclock`/`cdata`), device catalog, allowed-IPs
- **QR Attendance scanner** in the staff app + evidence-grade scan audit
- **Datesheet Manager** — build & publish exam datesheets with parent notifications
- **ID Cards** — dedicated Student/Staff ID Card module
- **PDF engine** — renders via Chrome-from-PHP; **Node.js/Puppeteer no longer required** on the server
- **Per-school white-label push** + **per-app mobile branding** (Driver / Parent / Staff)
- **Per-school off-site backup** — bring-your-own Cloudflare R2 / Backblaze B2 / Telegram

See `CHANGELOG-v3.6.0-beta.md` for the complete list.

---

## Update Procedure

### Step 0 — Backup (mandatory)

```bash
mysqldump -u root -p your_database_name > backup_pre_v360_$(date +%Y%m%d_%H%M%S).sql
```

> ⚠️ Do not skip this. This update includes **60+ migrations**.

### Step 1 — Maintenance mode ON

```bash
php artisan down --message="System update in progress. Back in a few minutes."
```

### Step 2 — Upload the new files

Replace the entire application codebase with the v3.6.0-beta bundle (it already
contains `vendor/`). **Do NOT overwrite these:**

| Keep untouched | Reason |
|---|---|
| `.env` | Your environment configuration |
| `storage/` | Uploaded files, logs, cache |

### Step 3 — Run migrations

```bash
php artisan migrate --force
```

This runs **only the new** migrations (existing ones are skipped). They cover all
new tables/columns **and create every new permission, menu item and plan-feature
key for this release** — so no permission/menu re-seed is needed. Let it complete
fully — do not interrupt.

### Step 4 — Run the NEW seeders only

Run **only these new content seeders**, one by one. Do **not** run a full
`db:seed` or the old menu/permission seeders — the migrations above already added
all menus and permissions, and re-running old seeders is unnecessary.

```bash
php artisan db:seed --class=ChatModuleSeeder --force
php artisan db:seed --class=EngagementGalleryTemplateSeeder --force
php artisan db:seed --class=FestivalCalendarSeeder --force
php artisan db:seed --class=AdmitCardTemplateSeeder --force
```

| Seeder | What it does | Required? |
|---|---|---|
| `ChatModuleSeeder` | Creates the `chat.moderate` permission and grants it to school admins (only defined here, not in a migration) | ✅ Yes |
| `EngagementGalleryTemplateSeeder` | Seeds birthday-card & festival-banner designs for the Engagement gallery | ✅ Yes |
| `FestivalCalendarSeeder` | Seeds the master festival calendar (dates for auto-greetings) | ✅ Yes |

All three are **idempotent** (`updateOrCreate` / `firstOrCreate`) — safe to re-run.

> **Demo data (optional — skip on production).** `SurveyDemoSeeder` and
> `ParentTodayDemoSeeder` only populate sample content for QA/demo builds. Run
> them **only** on a demo server, never on a live school database.

### Step 5 — PDF engine note (usually nothing to do)

The default PDF driver is now `chrome` (Chrome driven from PHP — no Node needed).
Existing servers keep working automatically: if `PDF_CHROME_PATH` is unset it
falls back to your current `BROWSERSHOT_CHROME_PATH`. Nothing to change for a
normal update. Only if PDFs fail afterwards, either:

- point `PDF_CHROME_PATH` at your `chrome` / `chromium` / `chrome-headless-shell` binary in `.env`, **or**
- set `PDF_DRIVER=browsershot` in `.env` to keep the old Node/Puppeteer path.

(See `docs/PDF_ENGINE_SETUP.md`.)

### Step 6 — Clear caches & go live

```bash
php artisan route:clear
php artisan config:clear
php artisan view:clear
php artisan cache:clear
php artisan queue:restart
php artisan up
```

*(If you normally run `route:cache` / `config:cache` in production, rebuild them
after clearing. `queue:restart` makes your worker pick up the new code.)*

> **Scheduler:** no crontab change needed. New scheduled jobs (`surveys:open-due-cycles`,
> `engagement:send-festival-greetings`, `compliance:scan-documents`,
> `biometric:prune-logs`, `biometric:requeue-stale-commands`) are already wired and
> run under your existing `php artisan schedule:run` cron.

---

## Post-Update Verification

Log in as **super admin** / **school admin** and check:

| Check | Where | Expected |
|---|---|---|
| Version number | Server Health / Dashboard footer | **3.6.0-beta** |
| PDF engine | Server Health → PDF Engine | Status OK; a fee receipt / marksheet PDF renders |
| Surveys | Sidebar → Surveys & Feedback | Dashboard + builder load |
| Chat | Sidebar → Chat (moderation) | Page loads |
| Gate Pass | Front Office → Gate Pass | Pass list + gate terminal load |
| Campus Workers | Front Office → Campus Workers | Register + badge load |
| Compliance | Sidebar → Compliance | Dashboard loads; a pack can be installed |
| Engagement | Sidebar → Engagement | Gallery shows birthday/festival designs |
| Online Exam | Sidebar → Online Exam | Module dashboard + Quick Setup work |
| Biometric | Sidebar → Biometric | Devices list (top-level now) |
| ID Cards | Sidebar → ID Cards | Dedicated module loads |
| Backup | Sidebar → Backup Management | Top-level; off-site destination configurable |

---

## Mobile Apps (rebuild & republish)

The backend stays compatible with 3.5.0 app builds, but the new features need app updates:

| App | New in 3.6.0 |
|---|---|
| **Parent/Student** | Today home, pin/hide personalization, Chat, Surveys, Online Exam Pro, Datesheet |
| **Staff** | Chat, Gate Pass, QR scanner, Surveys, Online Exam + builder, Firebase push |
| **Driver** | Per-app branding + API alignment |

Per-app branding and per-school push are configured from the panel (no rebuild needed for those).

---

## Quick Reference — All Commands in Order

```bash
# Backup
mysqldump -u root -p your_database_name > backup_pre_v360_$(date +%Y%m%d_%H%M%S).sql

# Maintenance mode
php artisan down --message="System update in progress."

# Upload v3.6.0-beta files (pre-built; keep .env, storage/)

# Migrations (adds all new tables + permissions + menus)
php artisan migrate --force

# NEW seeders only (idempotent) — do NOT run a full db:seed
php artisan db:seed --class=ChatModuleSeeder --force
php artisan db:seed --class=EngagementGalleryTemplateSeeder --force
php artisan db:seed --class=FestivalCalendarSeeder --force

# Clear caches, restart worker & go live
php artisan route:clear
php artisan config:clear
php artisan view:clear
php artisan cache:clear
php artisan queue:restart
php artisan up
```

---

## Troubleshooting

| Problem | Solution |
|---|---|
| Migration fails midway | Do **not** retry. Share the full error output with support. |
| Seeder "class not found" | Run `php artisan optimize:clear` and retry. |
| PDF / marksheet fails | Set `PDF_DRIVER=browsershot` in `.env` (reverts to the old engine), or set `PDF_CHROME_PATH`. |
| Blank page after update | Run `php artisan config:clear` and `php artisan view:clear`. |
| 500 error on login | Check `storage/logs/laravel.log` for the actual error and share with support. |
| Missing sidebar items | Confirm migrations ran fully; confirm the role has the new permission and the school's plan includes the feature. |

---

## 📞 ProjectWorlds Support

| Channel | Details |
|---|---|
| WhatsApp | +91 62630 56779 |
| Email | contact@projectworlds.com |
| Website | https://projectworlds.com |

If any step fails, **stop immediately** and contact us with the full error output.
Do not retry migrations blindly.

— *ProjectWorlds Team*
