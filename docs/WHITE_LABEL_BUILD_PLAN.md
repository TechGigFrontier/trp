# White-Label Manufacturing Ops ERP — Scope & Build Plan

**Source:** `docs/Vimascope_ERP_SOW.pdf` (scope only)  
**Product positioning:** Generic white-label ERP for task/project ops + machine parts/repair with gate QR workflow  
**First client brand:** Vimascope (textile) — same codebase for future clients  
**Locked stack decision:** **Native PHP 8.2+ (no framework)** — custom MVC/router/PDO layer; works on shared hosting and VPS

---

## 1. Extracted project scope (what to build)

### 1.1 Product intent

One system of record connecting three audiences:

| Audience | Surface | Jobs |
|---|---|---|
| Management / HR / Store | Web dashboard | Plan, assign, oversee, approve, report |
| Employees / Supervisors | Mobile app | Today’s tasks, updates, comments, deep links |
| Gate Keeper | Dedicated mobile app (Android-first) | Scan out/in pass QR; no pass → no exit/entry |

Shared across all surfaces: auth, employees, departments, roles, inventory, tasks.

### 1.2 Module 1 — Task & Project Management

- **Web RBAC dashboard:** login, role-gated menus, overview (active projects, open/overdue tasks, performance snapshot), quick create, Kanban + List, filters/search.
- **Employee mobile:** same credentials; today’s / overdue / upcoming tasks; Kanban+list scoped to self; detail + comments + images; stage updates with timestamps; push; WhatsApp deep-link open; offline queue + sync.
- **Projects CRUD:** title, description, timeline, dates, assignees, status (Planning / In Progress / On Hold / Completed), progress %, attachments, WhatsApp on create/update.
- **Tasks:** Project / Regular / Repeat (configurable cadence); priority; assignee; due; stage timestamps; threaded comments; attachments; Kanban drag-drop (web); list with bulk actions.
- **WhatsApp:** BSP templates (assigned, comment, overdue, completed) + deep links; delivery/read log; fallback to push + in-app bell.
- **Directory:** Employees, Departments, Roles (Add/Update/View/Delete per module). Seed roles: Super Admin, Management, Supervisor, Employee, Store Keeper, Gate Keeper + custom roles.
- **Reports:** task / project / performance; filters; Excel/PDF export.

### 1.3 Module 2 — Machine, Parts & Repair

- **Hierarchy:** Department → Machine → Parts.
- **Parts lifecycle:** identity, purchase/warranty, status (Active / Under Repair / Damaged / Scrapped), service history, preferred vendor, service/warranty/overdue-return alerts.
- **Store:** store-keeper dashboard (due service, open out-passes, expected returns, pending invoices); start repair → out-pass flow.
- **Out Pass + In Pass + QR:** unique numbers, QR, printable challan/pass (A4/A5); person taking part; vendor; approx return; fault reason.
- **Gate Keeper app:** Out scan / In scan; QR primary + manual pass# fallback; immutable scan audit (device id, optional GPS); mismatch/overdue alerts.
- **In/Out register:** master log, filters, highlights (pending return, invoice pending), export.
- **Return verification:** after In scan → Pending Store Verification → inspect → restore inventory or log discrepancy + Super Admin alert; invoice now or “to follow”.
- **Vendors:** contacts, GSTIN, parts capability, invoices, pending, payment status, optional rating.
- **Reports:** parts / machine / vendor / department spend; Excel/PDF.

### 1.4 Explicit exclusions (keep out of v1)

Full accounting (GL/P&L), production BOM/scheduling, payroll/HR, part-level barcodes, Gate Keeper iOS, multi-factory, multi-language, hardware procurement, third-party subscription fees.

### 1.5 Non-functional / ops from SOW (still valid)

- Phase delivery with demos; UAT; store/gate dry-run; print testing; role verification; app store submission; training; short post-launch bug window.
- Client provides brand assets, seed CSVs, WhatsApp BSP, store/app accounts, printer specs, gate Android device.

---

## 2. White-label product design (do this regardless of stack)

Build **one product**, many **tenants/brands** — not a Vimascope-only fork.

### 2.1 Multi-tenant model (recommended)

| Approach | When |
|---|---|
| **A. Single DB, `tenant_id` on every row** (default) | Shared hosting / early stage / many small clients |
| **B. DB-per-tenant** | Larger clients needing isolation on VPS |
| **C. Hybrid** | Shared app + optional dedicated DB for premium |

Start with **A**; keep schema so B can be added later (tenant connection resolver).

### 2.2 Branding & config layer

Per tenant (admin UI + config files / env):

- App name, logo, favicon, primary/secondary colors, login wallpaper
- Domain / subdomain (`client.yoursaas.com` or custom domain)
- Feature flags (WhatsApp on/off, cost tracking, GPS on gate scans, offline sync)
- Notification copy / WhatsApp template IDs
- Pass/challan PDF templates (paper size, header, legal lines)
- Default roles + module permissions
- Mobile deep-link scheme / store package IDs (or white-label app builds)

### 2.3 Shared domain model (technology-agnostic)

Core entities: `tenants`, `users`, `roles`, `permissions`, `departments`, `employees`, `projects`, `tasks`, `task_comments`, `attachments`, `machines`, `parts`, `vendors`, `out_passes`, `in_passes`, `gate_scans`, `store_verifications`, `invoices`, `notifications`, `audit_logs`, `tenant_settings`.

Hard rules to encode early:

1. Every business row belongs to a tenant.
2. Gate scans are append-only for Gate Keeper role.
3. Part status transitions are state-machine driven (not free-form edits).
4. Out Pass generates paired In Pass atomically.
5. Return → Pending Verification → Active (or discrepancy).

### 2.4 App surfaces (keep SOW UX, open tech)

1. **Web admin / store dashboard** (responsive, desktop-first)
2. **Employee mobile** (Android + iOS)
3. **Gate Keeper mobile** (Android first; QR camera + manual fallback)

All talk to the **same REST (or RPC) API**.

### 2.5 Integrations (shared)

- WhatsApp Business API via BSP (Gupshup / Interakt / 360dialog)
- Push (FCM; APNs via FCM or native)
- PDF generation for passes/challans/reports
- Excel export
- SMTP / optional SMS fallback
- File storage (local disk on shared; local or S3-compatible on VPS)

---

## 3. Locked backend: native PHP (no framework)

**Decision:** Build the entire server side in **plain PHP 8.2+** — no Laravel, Symfony, CodeIgniter, CakePHP, or similar.

We still write a **small custom core** (router, PDO wrapper, auth, RBAC, tenant resolver, view helper). That is not a third-party framework; it is application code we own and can deploy anywhere PHP + MySQL runs.

### 3.1 What “native PHP” means here

| Allowed | Not used |
|---|---|
| PHP 8.2+ language features, Composer **only for optional libs** (PDF/QR/JWT) if you approve | Full app frameworks |
| Custom router + controllers + services + repositories | Eloquent / Doctrine as the app backbone |
| PDO + prepared statements | Raw query strings with concatenation |
| PHP sessions (web) + API tokens (mobile) | Framework auth packages as the core |
| Plain PHP views (`.php` templates) or JSON API for SPA/mobile | Blade / Twig as a required layer |

Optional Composer libraries (single-purpose, not frameworks) — use only if you want them later:

- PDF: TCPDF / FPDF / Dompdf  
- QR: endroid/qr-code or a tiny pure-PHP QR class vendored in-repo  
- JWT: firebase/php-jwt **or** our own HMAC token format  

If you prefer **zero Composer**, we can vendor minimal PDF/QR/token code under `app/Lib/`.

### 3.2 Recommended folder layout

```
/
├── public/                 # web root (point domain here)
│   ├── index.php           # front controller
│   ├── assets/             # css, js, tenant logos (public)
│   └── .htaccess           # rewrite → index.php
├── app/
│   ├── Config/             # env, db, app constants
│   ├── Core/               # Router, Request, Response, Database, Auth, Tenant, Validator
│   ├── Controllers/
│   │   ├── Web/            # HTML dashboard pages
│   │   └── Api/            # JSON for mobile + SPA bits
│   ├── Models/             # thin data access (or Repositories/)
│   ├── Services/           # TaskService, PassService, WhatsAppService, PdfService…
│   ├── Middleware/         # Auth, Tenant, Role, Csrf
│   ├── Views/              # PHP templates (layouts, modules)
│   └── Lib/                # vendored helpers (QR, PDF, JWT) if no Composer
├── storage/                # uploads, generated PDFs, logs (not public)
├── cron/                   # queue_worker.php, reminders.php
├── sql/                    # schema.sql, seeds, migrations (numbered .sql files)
├── scripts/                # one-off install / tenant create CLI
└── docs/
```

Request flow:

```
HTTP → public/index.php → Router → Middleware (tenant, auth, role)
     → Controller → Service → Model/PDO → Response (HTML or JSON)
```

### 3.3 Hosting Option 1 — ServerByt Blaze (PHP shared)

| Layer | Choice |
|---|---|
| Runtime | PHP 8.2/8.3 + Apache/LiteSpeed + `.htaccess` |
| App | Native PHP custom core (above) |
| Web UI | Server-rendered PHP views + light vanilla JS / Alpine-free or minimal JS |
| API | Same app, `/api/v1/...` JSON routes |
| Mobile | Flutter (or native Android gate) calling API |
| DB | MySQL via PDO (**~1 GB/DB** — archive strategy) |
| Auth | Session cookies (web); opaque API tokens or HMAC JWT (mobile) |
| Jobs | Cron every minute → `cron/queue_worker.php` |
| Files | `storage/` on account disk |
| PDF/QR | Pure PHP libs (no Chromium) |
| Deploy | Upload / git pull; document root = `public/` |

**Blaze notes:** no Supervisor/Redis assumed; DB queue + cron; keep attachments out of MySQL; tenant resolve by Host header / subdomain.

### 3.4 Hosting Option 2 — VPS with cPanel

Same **native PHP codebase** as Option 1. Differences are ops only:

| Extra on VPS | Benefit |
|---|---|
| Larger MySQL / optional Postgres | Room for multi-tenant growth |
| Cron + optional long-running `php cron/queue_worker.php` loop | Faster WhatsApp retries |
| Redis (optional, not required) | Cache sessions / rate limits |
| Multiple PHP handlers / dedicated vhosts | One vhost per client domain |
| Better backup / isolation | Factory production |

cPanel still handles SSL, email, DNS, cron, backups. App remains framework-free PHP.

### 3.5 Capability comparison (native PHP on both)

| Concern | Option 1 Shared | Option 2 VPS + cPanel |
|---|---|---|
| Native PHP app | Same code | Same code |
| Web + REST API | Yes | Yes |
| Employee / Gate mobile | Via API | Via API |
| WhatsApp | Cron retries | Cron or worker loop |
| PDF/print passes | Pure PHP PDF | Same (Chromium optional later) |
| Multi-tenant | Yes; watch 1 GB DB | Yes; easier scale |
| Cost | Lowest | Medium |

---

## 5. Recommended phased build (native PHP)

Aligned to SOW’s 3 phases / ~55 working days, but sequenced for white-label reuse.

### Phase 0 — Native PHP skeleton (3–5 days)

- Folder layout + front controller + router + PDO wrapper
- Config via `.env.php` (not committed) + `Config/` defaults
- Tenant resolver (host → tenant) + branding settings
- Session auth (web) + API token auth (mobile)
- RBAC middleware + seed roles
- `sql/001_schema.sql` + install script
- Cron stub for DB queue
- Deploy notes for Blaze vs VPS (docroot = `public/`)

### Phase 1 — Design & foundations (SOW Days 1–8)

- UX for Web / Employee / Gate (tenant-neutral components + theme tokens)
- Canonical schema + state machines (task stages, part status, pass lifecycle)
- Pass/challan PDF templates (brandable)
- QR payload format (signed/tenant-scoped IDs)
- WhatsApp BSP shortlist + template drafts (placeholders for brand name)

### Phase 2 — Build (SOW Days 9–45)

**Slice A — Directory & Module 1**

1. Employees / departments / roles  
2. Projects + tasks (incl. repeat)  
3. Kanban/list web  
4. Employee mobile task flows + offline queue  
5. Notifications (in-app + push)  
6. WhatsApp templates + deep links  
7. Task/project reports  

**Slice B — Module 2**

1. Machine/parts hierarchy  
2. Store dashboard + repair request  
3. Out/In pass + QR + print  
4. Gate Keeper scan flows + audit  
5. In/Out register  
6. Store verification + vendor invoices  
7. Parts/vendor reports  

Ship demos after each slice; keep APIs versioned (`/api/v1`).

### Phase 3 — Harden & launch (SOW Days 46–55)

- E2E: assign → WhatsApp → mobile open → gate out → gate in → store verify  
- Print hardware dry-run  
- RBAC matrix test  
- Store listing (employee + gate)  
- Tenant “Vimascope” config + training  
- 15-day hypercare  

### Phase 4 — White-label packaging (can overlap late Phase 2/3)

- Tenant create wizard (brand, domain, admin user)
- Theme preview
- Feature flags
- Data import CSV templates
- Optional second demo tenant to prove cloneability

---

## 6. Suggested delivery architecture (logical)

```
[Web Dashboard]────┐
[Employee App]─────┼──► HTTPS API ──► DB
[Gate Keeper App]──┘       │
                           ├── File storage
                           ├── Cron/Workers (reminders, WhatsApp, overdue)
                           └── WhatsApp BSP / FCM / SMTP
```

Pass lifecycle:

```
Store creates Out+In Pass (QR)
  → Gate Out scan (append-only)
  → Part: Under Repair
  → Gate In scan
  → Pending Store Verification
  → Verified → Active (+ invoice optional)
  → Discrepancy → alert Super Admin
```

---

## 7. Locked decisions

| Item | Choice |
|---|---|
| Backend | Native PHP 8.2+, custom core (no framework) |
| Hosting start | Option 1 ServerByt Blaze (same code runs on VPS later) |
| Composer | Yes — PDF / QR / JWT only (`dompdf`, `endroid/qr-code`, `firebase/php-jwt`) |
| Web UI | Server-rendered PHP views + minimal vanilla JS |
| Mobile sequence | Web + `/api/v1` first, then Flutter Employee + Gate Keeper |
| Tenancy | Shared MySQL + `tenant_id` on every business row |
| First brand | Vimascope (tenant slug `vimascope`) |
| Workspace | `d:\xampp_win_x64_85120_VS17\htdocs\trp` only |

## 8. Phase 0 status

Scaffolded in-repo: `public/`, `app/Core|Controllers|Middleware|Views`, `sql/001–002`, `cron/`, `scripts/install.php`, `docs/DEPLOY_BLAZE.md`.

**Next build slice:** Phase 1 foundations (full Module 1+2 schema, branding CSS from settings, PDF/QR wrappers, WhatsApp job interface, `docs/api-v1.md`).
