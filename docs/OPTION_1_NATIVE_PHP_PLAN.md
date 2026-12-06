---
name: Option 1 Native PHP
overview: "Build the white-label manufacturing ops ERP as native PHP 8.2+ (no framework) on ServerByt Blaze: web dashboard + JSON API first, then Flutter Employee and Gate Keeper apps. Composer only for PDF/QR/JWT."
todos:
  - id: phase-0-skeleton
    content: Scaffold native PHP core, schema, auth, tenant, cron, Blaze deploy notes
    status: completed
  - id: phase-1-foundations
    content: Full schema, branding, PDF/QR, WhatsApp job interface, docs/api-v1.md
    status: pending
  - id: phase-2a-module1
    content: "Web+API: employees/roles, projects/tasks, notifications, reports"
    status: pending
  - id: phase-2b-module2
    content: "Web+API: machines/parts, passes/QR, gate API + temp web gate, store/vendors"
    status: pending
  - id: phase-3-harden
    content: E2E on Blaze, RBAC/print/cron, UAT, launch checklist
    status: pending
  - id: phase-4-flutter
    content: Flutter Employee + Gate Keeper against /api/v1
    status: pending
  - id: phase-5-whitelabel
    content: Tenant wizard, CSV imports, second demo tenant
    status: pending
isProject: true
---

# Option 1 — Native PHP on ServerByt Blaze

## Locked decisions

- **Hosting:** ServerByt Blaze (PHP shared) — docroot = `public/`
- **Backend:** Native PHP 8.2+, custom core only (no Laravel/CI/Symfony)
- **Composer:** Allowed **only** for single-purpose libs: Dompdf/TCPDF, endroid/qr-code (or similar), firebase/php-jwt
- **Web UI:** Server-rendered PHP views + minimal vanilla JS (Kanban drag-drop)
- **Mobile sequence:** **B then A** — ship web + versioned JSON API first; then Flutter for Employee + Gate Keeper against the same API
- **Tenancy:** Shared MySQL + `tenant_id` on every business row (Blaze-friendly; ~1 GB/DB — files on disk, archive gate logs)
- **First tenant:** Vimascope branding pack

Existing scope reference: [docs/WHITE_LABEL_BUILD_PLAN.md](docs/WHITE_LABEL_BUILD_PLAN.md) and [docs/Vimascope_ERP_SOW.pdf](docs/Vimascope_ERP_SOW.pdf).

## Architecture

```mermaid
flowchart LR
  subgraph clients [Clients]
    Web[WebDashboard_PHPViews]
    EmpApp[FlutterEmployee_Later]
    GateApp[FlutterGate_Later]
  end
  subgraph blaze [ServerByt_Blaze]
    Pub[public_index.php]
    Core[Custom_Core]
    Svc[Services]
    Cron[cron_queue_worker]
    DB[(MySQL)]
    Store[storage_files]
  end
  Ext[WhatsApp_BSP_FCM_SMTP]
  Web --> Pub
  EmpApp --> Pub
  GateApp --> Pub
  Pub --> Core --> Svc --> DB
  Svc --> Store
  Cron --> Svc
  Svc --> Ext
```

**Pass lifecycle (encode as state machine in services):**

```mermaid
stateDiagram-v2
  [*] --> Active
  Active --> OutPassCreated: StoreCreatesOutAndInPass
  OutPassCreated --> UnderRepair: GateOutScan
  UnderRepair --> PendingVerification: GateInScan
  PendingVerification --> Active: StoreVerified
  PendingVerification --> Discrepancy: MismatchLogged
  Discrepancy --> Active: AdminResolved
```

## Repo layout (to create)

```
public/          # index.php, .htaccess, assets/
app/Config|Core|Controllers/{Web,Api}|Models|Services|Middleware|Views/
storage/         # uploads, pdfs, logs (blocked from web)
cron/            # queue_worker.php, reminders.php
sql/             # numbered .sql migrations + seeds
composer.json    # pdf, qr, jwt only
docs/            # existing plans + API contract later
```

Request path: `HTTP → public/index.php → Router → Middleware(tenant, auth, role, csrf) → Controller → Service → PDO → HTML|JSON`.

## Phase plan

### Phase 0 — Skeleton (first implementation slice)

- Composer project + `.gitignore`; `.env.php` (not committed) for DB/secrets
- Core: `Router`, `Request`, `Response`, `Database` (PDO), `Auth`, `Tenant`, `Validator`, `View`
- Middleware: tenant-from-host, session auth (web), Bearer API token (mobile-ready), RBAC, CSRF (web POSTs)
- Web login + empty role-gated dashboard shell
- `sql/001_schema.sql`: tenants, users, roles, permissions, role_permissions, api_tokens, tenant_settings, jobs queue, audit_logs
- Seed: Super Admin + 6 preset roles; demo tenant “Vimascope”
- `cron/queue_worker.php` stub + Blaze deploy notes (docroot, cron every minute)
- Update [docs/WHITE_LABEL_BUILD_PLAN.md](docs/WHITE_LABEL_BUILD_PLAN.md) decisions section to match this lock-in

### Phase 1 — Foundations

- Full schema for Module 1 + 2 entities (projects, tasks, machines, parts, passes, vendors, etc.)
- Branding CSS variables from `tenant_settings` (logo, colors, app name)
- PDF/QR service wrappers (Composer libs)
- Signed QR payload format: `tenant_id + pass_type + pass_id + hmac`
- Print templates for Out Pass / In Pass / Challan (A4/A5)
- WhatsApp service interface + DB job enqueue (BSP wired when credentials exist)
- OpenAPI-style markdown API contract under `docs/api-v1.md` (so Flutter phase has a stable surface)

### Phase 2A — Module 1 (web + API)

- Employees, departments, roles CRUD
- Projects + tasks (project / regular / repeat), Kanban + list, comments, attachments
- In-app notifications + push job stubs (FCM)
- WhatsApp templates for assign/comment/overdue/complete (deep-link URLs reserved for app)
- Task/project/performance reports + Excel/PDF export
- Parallel **Api** controllers mirroring web capabilities needed by employee app later

### Phase 2B — Module 2 (web + API)

- Dept → Machine → Parts hierarchy + lifecycle statuses
- Store dashboard; create Out+In Pass atomically; print + QR
- Gate scan **API** endpoints (Out/In, manual pass# fallback, append-only audit) — usable from a temporary web gate screen until Flutter
- In/Out register; store verification; vendor + invoices
- Parts/vendor/department reports
- Temporary **Web Gate Keeper** page (camera/manual) for factory dry-run before Flutter

### Phase 3 — Harden (web-first launch)

- E2E dry-run on Blaze: assign → notify → out → in → verify
- RBAC matrix tests; print hardware check; cron reliability
- DB size hygiene (attachment paths only; archive policy for `gate_scans`)
- UAT tenant config + training materials
- Deploy checklist for Blaze (SSL, cron, `storage/` perms, `public/` docroot)

### Phase 4 — Flutter (A): Employee + Gate Keeper

- Flutter apps consume `/api/v1` only (no business logic duplication)
- Employee: today’s tasks, updates, offline queue, WhatsApp deep links, push
- Gate: Out/In scan, QR + manual fallback, no delete of scans
- White-label: flavor/config per tenant (app name, icons, API base URL, deep-link scheme)

### Phase 5 — White-label packaging

- Tenant create wizard (brand, domain/subdomain, admin user, feature flags)
- CSV import templates for employees/machines/parts/vendors
- Second demo tenant to prove cloneability

## Blaze constraints baked into design

- Jobs = `jobs` table + cron (no Redis/Supervisor)
- Attachments/PDFs in `storage/`, not BLOB in MySQL
- No Node runtime; Kanban via small JS on PHP pages
- Tenant resolve: `Host` header → `tenants.domain` / subdomain
- API tokens issued at login for future Flutter; web stays on PHP sessions

## Out of scope for v1 (from SOW)

Full accounting, BOM/production scheduling, payroll, part barcodes, Gate iOS, multi-factory, multi-language.

## First execution step (after you approve this plan)

Scaffold Phase 0 in the repo: folder tree, Composer, core classes, schema, login shell, cron stub, Blaze deploy notes.
