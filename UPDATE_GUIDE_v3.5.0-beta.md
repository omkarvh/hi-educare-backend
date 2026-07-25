# ProjectWorlds Multi-School ERP — Update Guide

| | |
|---|---|
| **Update** | v3.0.0-beta2-hotfix1 → **v3.5.0-beta** |
| **Document Date** | 23-07-2026 |
| **Base Version** | 3.0.0-beta2-hotfix1 |
| **Target Version** | 3.5.0-beta |
| **Priority** | 🟠 **Major release — schedule during off-hours** |
| **Downtime** | ~5–10 minutes |

---

## What's New in v3.5.0-beta

This is a major feature release. Highlights:

- **Lead Management (CRM)** — pipeline, scoring, kanban, document collection, entrance tests
- **Support Ticket System** — school-to-superadmin ticketing with threaded replies
- **School Website Builder** — per-school website with pages, sections, slides, templates
- **Export Hub** — centralized data export tool
- **Storage Center** — disk analytics and orphan file cleanup
- **30+ SMS Gateways** — Beem, BulkSMS, ClickSend, Infobip, Vonage, Twilio, and more
- **WhatsApp Gateways** — Gupshup, Meta Cloud, 360Dialog, Wati, UltraMsg, and more
- **ID Card Designer** — canvas-based editor with front/back and duplex printing
- **Landing Page Sections** — 8 new section types with live preview
- **Meeting Providers** — Jitsi, Zoom, External Link abstraction
- **Terminology Engine** — rename system labels globally
- **Academic Session Scoping** — isolate data per session across modules
- **Fee Integrity Audit** — receipt protection and orphan voucher repair
- **OTP Login & Login Hardening** — flexible login identifiers, registration controls
- **Full Documentation Site** — VitePress docs at `/docs`

See `CHANGELOG-v3.5.0-beta.md` for the complete list.

---

## Update Procedure

### Step 0 — Backup (mandatory)

```bash
mysqldump -u root -p your_database_name > backup_pre_v350_$(date +%Y%m%d_%H%M%S).sql
```

> ⚠️ Do not skip this. This update includes 50+ migrations.

### Step 1 — Maintenance mode ON

```bash
php artisan down --message="System update in progress. Back in a few minutes."
```

### Step 2 — Upload the new files

Replace the entire application codebase with the v3.5.0-beta bundle.  
**Do NOT overwrite these:**

| Keep untouched | Reason |
|---|---|
| `.env` | Your environment configuration |
| `storage/` | Uploaded files, logs, cache |

### Step 3 — Run migrations

```bash
php artisan migrate --force
```

This will run ~50 new migrations covering new tables, columns, menu items,
permissions, and data backfills. Let it complete fully — do not interrupt.

### Step 4 — Run seeders

Run each seeder in this order:

```bash
php artisan db:seed --class=FeeAuditMenuSeeder --force
php artisan db:seed --class=AppsCenterMenuSeeder --force
php artisan db:seed --class=AppsToolsRegistrySeeder --force
php artisan db:seed --class=SchoolWebsiteSectionTemplateSeeder --force
php artisan db:seed --class=SchoolWebsiteMenuSeeder --force
```

| Seeder | What it does |
|---|---|
| `FeeAuditMenuSeeder` | Adds Finance → Fee Data Audit menu item |
| `AppsCenterMenuSeeder` | Adds the Apps Center sidebar menu |
| `AppsToolsRegistrySeeder` | Registers Export Hub and other app tools |
| `SchoolWebsiteSectionTemplateSeeder` | Seeds website section visual templates (hero, about, gallery, etc.) |
| `SchoolWebsiteMenuSeeder` | Adds School Website Builder menu items |

### Step 5 — Clear caches & go live

```bash
php artisan route:clear
php artisan config:clear
php artisan view:clear
php artisan cache:clear
php artisan up
```

*(If you normally run `route:cache` / `config:cache` in production, rebuild them after clearing.)*

---

## Post-Update Verification

Log in as **super admin** and check:

| Check | Where | Expected |
|---|---|---|
| Version number | Server Health / Dashboard footer | **3.5.0-beta** |
| SMS Gateways | Settings → SMS Gateways | Gateway list loads, logos display |
| Apps Center | Sidebar → Apps Center | Export Hub visible |
| Landing Sections | Landing Page → Create/Edit | New section types available in dropdown |
| Website Builder | School Admin → School Website | Builder page loads, templates listed |
| Support Tickets | Sidebar → Support | Ticket list page loads |
| Lead Management | School Admin → Lead Management | Pipeline board loads |
| Fee Data Audit | School Admin → Finance → Fee Data Audit | Protection shows ON (green) |

---

## Quick Reference — All Commands in Order

```bash
# Backup
mysqldump -u root -p your_database_name > backup_pre_v350_$(date +%Y%m%d_%H%M%S).sql

# Maintenance mode
php artisan down --message="System update in progress."

# Upload v3.5.0-beta files (keep .env, storage/)

# Migrations
php artisan migrate --force

# Seeders
php artisan db:seed --class=FeeAuditMenuSeeder --force
php artisan db:seed --class=AppsCenterMenuSeeder --force
php artisan db:seed --class=AppsToolsRegistrySeeder --force
php artisan db:seed --class=SchoolWebsiteSectionTemplateSeeder --force
php artisan db:seed --class=SchoolWebsiteMenuSeeder --force

# Clear caches & go live
php artisan route:clear
php artisan config:clear
php artisan view:clear
php artisan cache:clear
php artisan up
```

---

## Troubleshooting

| Problem | Solution |
|---|---|
| Migration fails midway | Do **not** retry. Share the full error output with support. |
| Seeder "class not found" | Run `composer dump-autoload` and retry. |
| Blank page after update | Run `php artisan config:clear` and `php artisan view:clear`. |
| 500 error on login | Check `storage/logs/laravel.log` for the actual error and share with support. |
| Missing sidebar items | Re-run the seeders above. Confirm the school's plan includes the feature. |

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
