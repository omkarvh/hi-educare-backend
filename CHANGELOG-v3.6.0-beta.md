# Changelog — v3.6.0-beta

**Release Date:** 4 August 2026
**Last updated:** 9 August 2026 — the *Transport & Driver App* section below post-dates the 4 August build and landed during beta iteration.
**Previous Version:** 3.5.0-beta (23 July 2026)
**Scope:** ~490 files changed at the 4 August build — backend (425), Parent/Student app (37), Staff app (28), Driver app (3) — plus the transport & driver-app work added during beta iteration (7–9 August), which rewrote the driver app.

> A big release. Where 3.5.0 was about breadth (CRM, website builder, SMS gateways, ID-card designer),
> 3.6.0 is about **daily-visibility features schools see in a demo** (engagement, chat, surveys, gate
> pass, CCTV) and **assessment/attendance depth** (Online Exam Pro, biometric ADMS, QR scanner), plus a
> quiet but important **infrastructure win**: PDFs no longer need Node.js on the server.
>
> Beta iteration then added the other daily-visibility surface the module never had: **transport became a
> record of what actually happened** — real driver accounts, trips, boarding, and an escalation ladder for
> a run nobody started — rather than a boolean on a bus.

---

## 🚀 New Modules

- **Surveys & Feedback Engine** — One survey engine for the whole platform: builder (9 question shapes), publish to student/parent/staff audiences, reporting with averages/distribution/NPS/trend sparklines, a feedback **triage board** (assign, prioritise, tag, resolve), **recurring cycles**, **public share links** (`/sv/{token}`, anonymous + throttled), a 6-template gallery, and an important-survey **launch pop-up**. Full respond parity in the **parent app and staff app**.
- **Student–Teacher Chat** — 1-to-1 teacher ↔ student/parent messaging built on **MySQL as the single source of truth with FCM used only as the free "wake up" signal** (no Firestore, no per-message cost). Threads, participants, moderation/reporting, and push delivery; surfaced in both the parent and staff apps.
- **Gate Pass Management** (inside Front Office) — Records every *non-routine* gate crossing: student early-exit and staff short-leave/out-duty passes, an approval chain, QR verification at the gate, a **gate terminal**, automatic attendance write-back (a student who left at 11 AM is no longer counted Present all day), and parent notifications on exit. Distinct from the existing visitor pass.
- **Campus Workers Register** (inside Front Office) — A home for the third campus population — contract/daily third-party workers (housekeeping, canteen, security, gardeners). One CRUD screen, a printable badge, and a hook into the gate scanner. *One idea keeps it small: a one-day electrician and a six-month contract are the same record — only `valid_to` differs.*
- **Compliance & Governance** — A thin governance layer over existing modules (not a rebuild): country-specific **Compliance Packs** (India-CBSE / India-State / Kenya-CBC / Generic, one-click install per school), a statutory **document vault** with expiry tracking, **validation rules** that check data before government export, inspection **checklists**, rule runs/results/waivers, and a compliance readiness dashboard.
- **Engagement & Creatives** — The demo-critical "daily delight" module: one publishable entity with a `kind` (birthday card, festival banner, thought of the day, ticker, home slider, story, pop-up) rather than nine separate features. Design gallery + render pipeline, **automatic birthday and festival greetings** with per-school timezone handling, idempotency, push image support, and a run log.
- **Datesheet Manager** (inside Exams) — Build and publish exam datesheets against an `exam_classes` scope; parents see nothing until an unscheduled subject is given a date/time and the sheet is published, with a parent notification on publish.
- **CCTV / Live Surveillance** — The school's existing IP cameras, promoted out of the biometric device list into a badged module: a **control-room Camera Wall** (2×2 / 3×3 / 4×4, fullscreen, live auto-reconnecting tiles), cameras **assigned to a class/section**, a class-scoped wall for teachers, and — where the school opts in — **parent live-view of their own child's classroom**. Pure streaming: no recognition, no attendance writes, and no new camera hardware. *One idea keeps it honest: a camera is one device with several duties, not three device rows.* See "Parent CCTV governance" below for how the parent path is fenced.

---

## 📝 Online Exam — "Basic → Pro" upgrade

The single largest work item in this release (**175 backend tests passing**). The single-shape MCQ module became a professional assessment engine:

- **9 question types** with an abstract base, plus rich attachments (audio / video / image / equation / passage / table)
- **Three delivery modes** — Exam · Quiz · **Practice Set**
- **Sectioned papers**, multi-schedule targeting, blueprint + balance meter, draft/publish, and a **Quick Setup** that is now the only way to build a paper
- **Player + grading** — 9 renderers, autosave / resume / auto-submit, a **manual review queue** for subjective answers, re-grade, item analysis (distractor spread, heatmap, leaderboard, CSV), and a calibration engine
- **Practice mode** — a ladder engine, instant feedback, **topic-mastery** reporting, retakes, and ad-hoc "practise my weak topics" (guarded so self-practice can never leak an unsat paper)
- **Question topics & attachments**, a module dashboard, and an illustrated guide
- **All four surfaces built** — admin web, parent web portal, parent app, and staff app (including the full staff-app paper builder and per-answer marking queue)

---

## 🕒 Attendance & Biometric

- **Biometric ADMS overhaul** — Real ZKTeco/eSSL push protocol (`iclock`/`cdata`) so devices report in without polling, push-users to devices, a device brand catalog, per-device allowed-IP allowlisting, nullable device IP, a school-level punch mode, and a natural-unique index on logs. Dedup is punch-timestamp based. New maintenance commands: `biometric:prune-logs`, `biometric:requeue-stale-commands`.
- **QR Attendance — staff-app scanner ("Plan B")** — A phone/tablet scanner inside the staff app treated as a **security surface**: two scan modes (gate vs classroom) with scoped mark permissions, a self-mark block, a re-arm rule that prevents scan-loops, and an **evidence-grade scan-audit** viewer (`qr_scan_audits`). Teachers no longer get the kiosk permission implicitly.

---

## 📹 Parent CCTV governance

A parent watching a classroom is also watching **other families' children**, so the parent path is fenced deliberately rather than implicitly. Nothing about it is on by default.

- **Five independent gates, all required** — the school's master switch, the individual camera's opt-in, the camera's class matching the child's class, the parent's acknowledgement of the viewing policy, and the permitted-hours window (evaluated on the **school's** clock, not the server's). A refusal names its reason, so the app says "available 09:00 – 15:30" rather than a blank "unavailable".
- **Stream URLs are short-lived capabilities, not permanent links** — every view mints a 5-minute token pinned to one camera and one viewer, validated by the media server on each request. A URL copied out of the app dies within minutes; revoking a session stops playback **mid-stream**. Turning off a camera's parent flag — or the school-wide switch — ends sessions already running, not just future ones.
- **Every view is logged** (`cctv_view_logs`) — who, which camera, for how long, from where — for **all** viewer types including school admins. An audit that exempts the most privileged viewer is not an audit. Admins get a filterable Access Log with a live "watching right now" count.
- **Parents get live video only** — no recording, download, export or share affordance exists on the parent surface.
- **Split permissions** — `cctv.view` (whole school) · `cctv.view.own` (teacher, their classes only) · `cctv.manage` (camera settings + the parent policy) · `cctv.logs.view`. Being trusted to *watch* the cameras is not the same as being trusted to *open the school up to parents*.

---

## 🆔 ID Cards

- **Dedicated Student/Staff ID Card module** — Promoted out of the certificate engine into its own sidebar section over the existing designer, with a `certificates.category` split so ID cards and certificates no longer share one bucket. The old HR StaffIdCard controller/view were retired in favour of the unified engine.

---

## 🖨️ Infrastructure — PDF engine migration (no more Node.js on the server)

- **`chrome-php/chrome` replaces Browsershot** — Every PDF/PNG now renders by driving Chrome directly over the DevTools Protocol from PHP. **Node.js + npm + Puppeteer are no longer required** on a customer server. All 10 render call-sites funnel through one seam; output quality is unchanged.
- **Two run modes** — `launch` (one Chrome per render, default) or `persistent` (one shared Chrome, ~2× faster), managed with `php artisan pdf:chrome --status | --stop | --restart`.
- **Safe rollback** — `PDF_DRIVER=browsershot` keeps the old Node path working, and `PDF_CHROME_PATH` falls back to `BROWSERSHOT_CHROME_PATH` so existing servers need no edit. New `PdfEngineCheck` health check; `BrowsershotCheck` retired. See `docs/PDF_ENGINE_SETUP.md`.

---

## 📱 White-Label & Branding

- **Per-school white-label push (Tier B)** — Each school can supply its own Firebase **App ID + API Key** (`school_fcm_configs`); the four login endpoints return a per-school `firebase_config` merged over the global (blank keys inherit). Send path is unchanged — all packages live in one shared Firebase project.
- **Per-app mobile branding (P0–P4)** — Driver, Parent/Student and Staff apps each own their own brand (name, logo, colours) instead of one shared config; `?app=` resolution, per-app cache keys, both admin UIs and per-app previews. Blank fields inherit.

---

## ☁️ Backup

- **Per-school off-site backup (bring-your-own storage)** — Each school can connect **their own** off-site destination — Cloudflare **R2**, Backblaze **B2**, or a **Telegram bot** — so a copy of the nightly backup leaves the server to storage the school controls (3-2-1 rule). Credentials are encrypted per school. The existing one-click restore is untouched; off-site copies feed back into it for disaster recovery.
- **Backup Management promoted** to a top-level SYSTEM item (out of the Settings & Billing submenu).

---

## 👨‍👩‍👧 Parent App — home & personalization

- **"Today" home screen** — A server-decided, band-organised home surface (Today + All-features tabs); bands are ordered by the server and never re-sorted client-side.
- **Personalization** — Parents can **pin** features (`parent_pinned_features` on users) and schools can **hide** features per school (`parent_hidden_features`); capability gating is derived from the route table + a single feature catalogue rather than a hand-maintained list.
- **New parent-app features** — Chat, Surveys inbox/respond, Online Exam Pro (hub, mastery, practice with instant feedback, answer review, retakes, first-run explainer), Datesheet, and **CCTV** (camera list for the selected child, policy consent sheet, live player that renews and closes its own session).

---

## 👩‍🏫 Staff App

- New features: **Chat**, **Gate Pass**, **QR Attendance scanner**, **Surveys**, and **Online Exam** (paper list/detail/analytics, marking queue, and the full paper builder — 23 staff API routes).
- Firebase push parity added to the staff app (it previously had no `firebase_core`/`firebase_messaging`).
- Dashboard analytics widgets and permission map updates.

---

## 🚚 Transport & Driver App

*Added 7–9 August 2026, after the 4 August build.*

### The foundation — drivers, trips and the run record

The transport module previously had **no driver entity and no trip record**. A "driver" was two text columns on the bus (`driver_name`, `driver_phone`), sign-in exposed the *school's own admin email* plus a per-vehicle password, the session token was the permanent, non-revocable `vehicles.api_token` — which is also the hardware-GPS credential — and a trip was the boolean `vehicles.is_trip_active`. There was no record anywhere of a child having boarded.

- **Drivers are records** (`transport_drivers`) with a **globally unique 8-digit Driver ID + PIN**, so there is no school field to get wrong. QR enrolment lets the driver choose their own PIN — nobody reads one out. Sanctum tokens under a `driver` guard, and `driver_devices` binding so the office can sign out a lost handset without disturbing the driver's other phones. Legacy per-vehicle login still works, gated per school, so nobody is stranded on upgrade day.
- **A trip is a record** (`vehicle_trips`), opened and closed only through `TripService`, with GPS pings and stop arrivals bound to it — so breadcrumbs, distance and punctuality group per run. `transport:close-abandoned-trips` cleans up runs nobody ended.
- **Route timetables** (`transport_route_schedules`) say when a route actually runs, in each direction. Everything downstream — reminders, "this run is overdue", the adherence ladder — derives from them.
- **Boarding is recorded** (`trip_student_events`), per student per trip, with an offline queue on the handset and idempotent replay, so a bus that spends ten minutes in a dead zone produces a correct trail rather than a straight line on reconnect. Guardian calls are logged with the number masked (`driver_call_logs`).
- **Live Operations console** — today's runs, late starts, declined runs and buses that have gone quiet.
- **Trip adherence ladder** (`trip_adherence_events`, `transport:trip-adherence-scan`) — escalates a run nobody started, from driver reminders through the transport manager to the school admin. Skips holidays, weekly-off days and declined runs. On the handset: a readiness gate, on-device exact alarms, a motion failsafe and a two-minute liveness heartbeat, so a phone whose OS killed the app in the background is visible to the office *before* the morning run rather than after it.
- **SOS & incidents** (`trip_incidents`) — a hold-to-send emergency button (a tap-to-send button in a bus cradle fires by accident) plus a calmer "report a problem". An incident can be raised with **no trip open**, because the most urgent report — the bus will not start — happens before anyone sets off.
- **Vehicle documents** (`vehicle_documents`) — insurance, fitness, permit and PUC expiry with per-document lead times and one digest per school per day, not one push per document.
- **Trip history** for the driver, scoped to the **driver** rather than the bus, so a relief driver sees only their own runs on someone else's vehicle.

### Boarding Register — and using it as attendance

- **New report: Transport → Boarding Register.** Until now every transport report described *configuration* (who is assigned to which route, which documents expire when). This is the first report on the **record of a day**: which runs went out, and who the driver marked on board, at which stop and at what time. Filter by date, route or vehicle; CSV export.
- **One-click "use this as attendance"**, for the day a teacher never took the register. It is deliberately **additive only**:

  | It does | It never does |
  | --- | --- |
  | Marks **Present** the students a driver recorded as boarded | Marks anybody **Absent**, for any reason |
  | Records the source as `method = transport`, so these stay identifiable | Changes attendance a teacher, biometric device or QR scan already saved |
  | Is safe to re-run — a second click writes nothing new | Touches students who do not travel by bus |

  *One fact drives the whole design: a bus manifest is not a class register.* Typically only a small minority of a school travels by bus, so marking non-boarders absent would mark most of the school absent on precisely the day nobody was checking. The never-overwrite rule is enforced by the existing unique index on `(student_id, attendance_date)` via `firstOrCreate`, so it is structural rather than a condition that can later be edited away. A driver-marked *absent* / *did not board* is **not** converted — a child who missed the bus is often dropped off by car.
- The shortcut also appears on **Reports → Attendance Submission Report** whenever classes are pending, which is where an admin actually notices a register was never taken.

### Transport navigation & Live Tracking

- **Live Operations**, **Drivers** and **Boarding Register** added to the transport tab bar; the first two previously had no tab bar at all. Drivers is gated on `transport.drivers.manage`, so a clerk holding only `transport.manage` sees the tab disappear rather than hitting a 403.
- **Live Tracking list rebuilt on the `tpl-*` design system** and turned into a table with row numbers, replacing the AdminLTE `card-outline` + `list-group` markup. Each bus now shows a **reporting status** (Live / *n*m ago / Never reported) from a single fleet-wide ping query, and whether a trip is open — so a bus flagged *On a trip* that has **never reported** is now visible instead of silently listed. It also now shows the **assigned driver record** rather than the legacy free-text `vehicles.driver_name`.

### Driver app

- **Brand logo on sign-in.** `logo_url` was already fetched and cached but no widget ever rendered it, and the bundled `assets/logo.png` was **never declared in `pubspec.yaml`**, so it did not ship either. Added a `BrandLogo` with the same network → bundled → icon fallback chain the parent and staff apps use.
- **School identity and contact.** Nothing in the app said which school it belonged to — a relief driver on a handed-over phone had no way to tell, and no way to reach the office from inside the app. The driver session payload now carries a `school` block (name, phone, email, address) on all three sign-in paths, and the home screen shows it with one-tap **Call school** / **Email**. Persisted to the handset, because the moment it is most needed is a breakdown with no signal.
- **Readability and colour** across Today and My Route — status tiles, shortcuts and the route timeline now carry their meaning in colour rather than reading as rows of white boxes, and an empty stop is distinguishable at a glance. Two darker palette tokens were added because the solid status colours measured **2.9–4.2:1** on their own pale fills, below the 4.5:1 minimum.
- **My Route ⇄ Students are now linked both ways**; reaching one from the other previously meant going back to the home screen.
- Flutter tests **52 → 56**.

### Fixes — all of which failed silently

- **GPS pings were filed 5h30m in the past.** The driver app sends `recorded_at` as UTC ISO-8601; `Carbon::parse` kept it in UTC and Eloquent wrote that wall-clock into a column every other writer fills with `now()` (app-timezone). On an Asia/Kolkata deployment this put pings on the **previous date**, so the Trip Timeline showed an empty day for a run that had just finished, Live Operations computed a ping age of 330+ minutes and flagged every healthy bus as **silent**, and parents saw a stale "last seen". Fixed in `ProcessGpsPing`; a naive local timestamp (hardware trackers) is still stored unchanged. **Existing ping rows are not back-filled.**
- **A driver could show "Running · Parents can see the bus" while the app uploaded nothing.** The background duty service picks trip/watch/idle from a `trip_active` preference that was written only by start, stop and sign-out — nothing ever reconciled it with the server. Any divergence (a reinstall, a process death between the server call and the preference write, `close-abandoned-trips` moving the trip, a trip started on another handset) was therefore permanent for the rest of the run, while the home screen kept reading the server and reporting all-clear. `/today` now reconciles it on every launch and refresh, and never treats a failed refresh as "no trip".
- **A restored session never refreshed until the app was backgrounded and reopened.** Profile refresh was wired only to app-resume, so anything the server learned to send since the last sign-in stayed missing on a phone left in a cradle all day — including a mode change made by the office. Now also runs on launch.
- **Demo sign-in bound no device.** The demo endpoint posted no `device` block, so no `driver_devices` row was created, the token was named `driver-device:unknown` (shared by every device-less session, so a second one silently revoked the first), and the two-minute liveness heartbeat short-circuited on the handset. Demo now binds a handset like every other sign-in path, and the server logs a warning when a session is issued without one.

### Documentation

- Transport **Guide** gained sections on the driver app and its three modes, **Drivers** (setup QR, PIN reset, per-device sign-out), **Live Operations** (what each flag means, and why *declined* is shown separately from *not started*) and the Boarding Register.
- Corrected a **materially wrong instruction in both guides**: the in-app Guide and `project-docs/school/transport.md` still told schools that drivers sign in with "the driver's phone number and password on the vehicle record" — the legacy scheme replaced by Driver ID + PIN. The client docs' troubleshooting table even advised fixing a failed login by setting a password that no longer exists.
- The Guide also claimed `transport.manage` was a *"single permission covering the whole module"*. It is not — `transport.drivers.manage` is separate.
- New verification scripts in `tests/Manual/Transport/`: `verify_boarding_attendance.php`, `verify_ping_timezone.php`, `verify_demo_login_device.php`.

### Earlier in this release

- Per-app branding wiring and API-service updates aligned with the new branding resolver.

---

## 🧭 Menu & Module promotions

- **Website Builder**, **Backup Management**, and **Biometric** promoted to top-level modules with their own permissions/menu groups.
- **Apps Center** presentation fixes — orphan-category guard, honest badge priority (Popular outranks New), coming-soon toggle, and correct placement under MODULES.

---

## 🔐 Security & Correctness fixes

- **Parent API IDOR closed** — a shared `AuthorizesParentStudent` trait replaces the unguarded `Student::findOrFail($request->student_id)` pattern across parent endpoints.
- **CCTV access has exactly one implementation** — every surface (admin wall, teacher wall, parent app, stream-token mint) asks the same service. Access rules for live video of children need one place to audit, not one per controller. Cameras are resolved by school-scoped query, never route-model binding.
- **CCTV module registered in the module registry** — `cctv` was previously granted through plan features alone, so it could not be disabled per school and did not appear in the module list. Now registered like every other module.
- Removed stray duplicate controllers left in the tree (`DashboardController copy.php`, `AttendanceController(1).php`).
- Numerous list/report `withSum`/`withCount` ordering fixes so aggregate columns render correctly.

---

## 🗄️ Data & Infrastructure

- **Transport & driver migrations** (2026-08-07 → 2026-08-08): `transport_drivers`, `driver_devices`, `transport_settings`, `transport_route_schedules`, `vehicle_trips`, `trip_student_events`, `driver_call_logs`, `trip_adherence_events`, `trip_incidents`, `vehicle_documents`, plus the `transport.drivers.manage` permission and the Drivers / Live Operations menu entries. The **Boarding Register and the attendance conversion needed no schema change** — they derive from `trip_student_events` and write to the existing `student_attendances`.
- New scheduled jobs for transport: `transport:trip-adherence-scan` (every minute, per-school timezone), `transport:close-abandoned-trips` (hourly), `transport:document-reminders` (07:15).
- **60+ new migrations** (2026-07-28 → 2026-08-04) covering all modules above — surveys, chat, online-exam pro, biometric ADMS, QR audit, gate pass, campus workers, compliance packs, engagement, datesheet, per-school FCM, off-site backup, parent personalization, and CCTV (camera metadata on `biometric_devices`, plus `cctv_view_logs` / `cctv_stream_tokens` / `cctv_parent_consents`).
- New config files: `pdf.php`, `online_exam.php`, `compliance.php`, `biometric_devices.php`, `app_branding.php`, `cctv.php`.
- New scheduled jobs (already wired in `routes/console.php`): `surveys:open-due-cycles` (06:15), `engagement:send-festival-greetings` (hourly), `compliance:scan-documents` (06:30), `biometric:prune-logs` (03:45), `biometric:requeue-stale-commands` (every 5 min), `cctv:reap-sessions` (every 5 min — closes live-view sessions whose viewer vanished, so the access log never claims someone is still watching).
- **Competitive Gap Register** added under `docs/gaps/` — all 104 Class ON brochure modules audited against the codebase (68 HAVE / 11 PARTIAL / 25 GAP), plus tiered build plans.

---

## ⚠️ Notes for operators

- Run the **upgrade guide** (`UPGRADE-3.5.0-to-3.6.0.md`) — this release adds a Composer dependency (`chrome-php/chrome`), 60+ migrations, and new permissions/menu items that are created by migration **and** seeder.
- The default PDF driver is now `chrome`. Existing servers keep working via the `BROWSERSHOT_CHROME_PATH` fallback, but confirm on **Server Health → PDF Engine** after upgrading.
- Mobile apps require a **rebuild/republish** to pick up the new parent/staff features and per-app branding.
- **CCTV is safe to leave alone.** Parent viewing is off at the school level by default, so upgrading cannot expose a classroom to anyone. Existing cameras keep appearing on the wall (they are opted **in** to the module by default and opted **out** of parent viewing). To offer parent live-view, a school assigns cameras to classes under **CCTV → CCTV Cameras**, then enables the policy there.
- **Restart the queue worker after upgrading.** The GPS ping fix lives in `ProcessGpsPing`, a queued job — a running `queue:work` holds the old code in memory and will keep filing pings at the wrong time until it is restarted (`php artisan queue:restart`).
- **Existing GPS ping rows are not corrected.** Pings recorded before this fix keep their shifted `recorded_at`, so a Trip Timeline for a past date may still show the trail under the previous day. New pings are correct from the restart onward. There is no backfill migration, because a device-supplied timestamp cannot be reliably distinguished from a server-stamped one after the fact.
- **Boarding → attendance writes `method = 'transport'`** into `student_attendances`. Any report or export that filters on `method` should treat it alongside `manual` and `biometric`. It only ever adds Present rows, so it cannot alter existing attendance figures.
- **Drivers permission.** `transport.drivers.manage` was introduced by migration and granted to every role already holding `transport.manage`, so nobody loses access. Take it away deliberately from clerks who should maintain routes and fares but not issue or revoke bus credentials.
- **CCTV per-segment stream enforcement is optional but recommended.** Set `CCTV_STREAM_AUTH_SECRET` and point MediaMTX's external-auth endpoint at `POST /api/cctv/stream-auth` (config in `docs/cctv-module-plan.md`). Without it the module still issues short-lived tokens and logs every view; it just cannot refuse an already-extracted manifest URL before the token expires.
