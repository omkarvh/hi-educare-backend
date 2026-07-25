# Changelog — v3.5.0-beta

**Release Date:** 23 July 2026  
**Previous Version:** 3.0.0-beta3  
**Total Files Changed:** 1,282

---

## 🚀 New Modules

- **Lead Management (CRM)** — Full pipeline with sources, stages, scoring, kanban board, document collection, entrance tests, activity timeline, and bulk import
- **Support Ticket System** — School-to-superadmin ticketing with threaded replies and status tracking
- **School Website Builder** — Per-school customizable website with pages, sections, navigation, slides, testimonials, and template blueprints (Modern / Elegant / Heritage)
- **Export Hub** — Centralized data export tool across modules
- **Storage Center** — Disk usage analytics, orphan file detection, and cleanup tools

---

## 🎨 Landing Page & Marketing

- 8 new landing section types: Hero Slider, AI Showcase, Apps Ecosystem, Awards Strip, Blog Feed, CTA, Ratings Bar, Why Us Split
- Section registry architecture for plug-and-play landing blocks
- Preview shell for live section previewing
- Repeater-based form builder for landing section content

---

## 💬 Communication

- **30+ SMS gateways** added — Beem, BulkSMS, BulkSMSBD, ClickSend, Fast2SMS, Hubtel, Infobip, Kaleyra, MessageBird, Msegat, NotifyLk, Plivo, SMSAPI, Semaphore, Sinch, SparrowSMS, Telnyx, Termii, TwoFactor, Unifonic, Vonage, Zenvia, Zenziva, and more
- Abstract SMS gateway architecture with delivery-report tracking
- WhatsApp gateway layer — Gupshup, Meta Cloud, SendWapi, 360Dialog, Twilio, UltraMsg, Wati
- Manual WhatsApp button (FAB) for schools
- Comms wallet country-based rate cards

---

## 🆔 ID Card & Certificate Designer

- Canvas-based card designer with JSON content storage
- Front + back side support for ID cards
- Card imposition service for duplex printing
- Card asset management
- Template blueprints and ready-template system

---

## 📚 Academics & Exams

- Academic session context switching with scoped data isolation
- Assessment analytics service
- Exam grade and exam type form improvements
- Co-curricular grade management
- Student report remarks
- CBC (Competency-Based Curriculum) controller updates

---

## 💰 Fees

- Fee session scoping — isolate fee data per academic session
- Fee integrity audit system
- Receipt number series by date
- Collect-fee PIN guard
- Cascade-delete protection for fee payment records
- Due-fees query and due-slip service improvements

---

## 👨‍🎓 Students & Parents

- Dedicated parent management module (CRUD + linking)
- Student bulk upload with themed form UI
- Admission form settings and checkout flow
- Admission status tracking page
- Public admission pages with design tokens

---

## 👩‍💼 HR & Staff

- Payroll holiday calendar support
- Payroll days-worked switched to decimal precision
- Bulk staff upload improvements

---

## 🏫 School Admin

- Settings Hub with terminology customization (rename labels system-wide)
- Onboarding wizard with dismissible state
- Command Center warm dashboard
- Class sort-order support
- Guide pages for Academics, Front Office, Hostel, Library, and Transport modules

---

## 🔐 Auth & Security

- OTP login service with visibility controls
- Login identifier resolver (email / phone / username flexibility)
- Registration friction controls
- Login hardening and custom login page builder
- Custom login style picker per school

---

## 📹 Live Classes & Meetings

- Meeting provider abstraction (Jitsi, Zoom, External Link)
- Live class promoted to standalone module with top-level menu
- Meeting link made optional

---

## 🛠️ Super Admin

- Branch dashboard with capabilities, comparison, and sign-in views
- Storage center and orphan file management
- FCM push notification setup guide modal
- SMS gateway admin with gateway-specific field rendering
- Notification type management improvements
- System health page enhancements
- API documentation catalog page
- Team management UI refresh
- Dashboard redesign with new widgets
- Template designer page for school templates

---

## 🏷️ Terminology Engine

- System-wide label customization service
- Branding payload integration
- Verification sweep script

---

## 📖 Documentation

- Full VitePress documentation site added under `/docs`
- Covers superadmin, school, installation, and configuration guides

---

## 🧪 Tests Added

- Academic context & session scope tests
- Fee session scope & receipt series tests
- Login hardening, OTP visibility, and registration friction tests
- Student bulk upload and HR payroll holiday tests
- Onboarding wizard tests
- Card imposition and fabric card data tests
- Terminology service and branding payload tests
- Landing section registry tests

---

## 🔧 Infrastructure

- Platform notification template backfill migration
- Menu seeder updates for new modules
- Route file expansions (school, superadmin, API, apps, auth, web)
- AdminLTE page layout and navbar updates
- TPL design system CSS and datatable JS utilities
- Vite config updates
