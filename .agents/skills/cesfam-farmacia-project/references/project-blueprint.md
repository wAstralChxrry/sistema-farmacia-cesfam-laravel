# Evaluation 2 project blueprint

This is a concise navigation and traceability aid to the 80-page report `Eva2_Proyectointegrado.pdf`; use the cited pages and diagrams in that PDF as the authoritative source. The report is approved design, not proof that code exists or is implemented. Distinguish decisions stated as defined from proposals marked “se propone” or “por confirmar”.

## Document map

| PDF pages | Contents |
| --- | --- |
| 4–9 | Scope, objective, methodology, HU priorities and sprint plan |
| 10–23 | 4+1 architecture; logical, development, process, physical, and scenario views |
| 24–27 | Technologies and proposed vs. defined tooling/infrastructure; quality plan and demo sizing |
| 28–32 | Figma prototype flows, visual system, responsive behavior, and heuristic findings |
| 33–40 | ER model, tables/keys, referential integrity, RDS/S3/JSON storage |
| 41–46 | Authentication, authorization, role matrix, threats, secure coding diagram |
| 47–53 | CP-01–CP-20 plan; prototype results and pending code-level results |
| 54–55 | Conclusions and references |
| 56 | Annexes and clickable Figma-site prototype link |
| 57–76 | Desktop captures by role (some pages show two screens) |
| 77–79 | Tablet login, dashboard, and reports captures |
| 80 | Gantt chart |

The embedded UI set contains 26 screens: Administrator (8), Technician (6), Seller (2), Químico Farmacéutico (7), and tablet responsive views (3). Screen map:

- p. 57 Dashboard Administrador; p. 58 Usuarios; p. 59 Productos; p. 60 Inventario; p. 61 Pedidos; p. 62 Libro de Controlados; p. 63 Reportes; p. 64 Auditoría.
- p. 65 Dashboard Técnico; p. 66 Mostrador; p. 67 Recepción de remesas; p. 68 Inventario; p. 69 Entrega a terceros; p. 70 Carro Paro y Unidosis.
- p. 71 Dashboard Vendedor; p. 72 Mostrador Vendedor; p. 73 Dashboard Químico Farmacéutico; p. 74 Autorizaciones and Mostrador QF; p. 75 Libro de Controlados and Inventario QF; p. 76 Carro Paro/Unidosis and Reportes QF.
- p. 77 Login Tablet; p. 78 Dashboard Tablet; p. 79 Reportes Tablet.

Inspect rendered PDF images for layout details; extracted text alone misses the diagrams and screenshots. The login screenshot contains demo credentials and the reports/table screenshots contain fictional names: do not copy those values into real credentials or patient datasets.

## User stories and planned order

Priority and sprint are from page 7; HU-08 follows HU-07 in the risk-driven dependency chain on page 9.

| HU | Approved scope | Priority / sprint |
| --- | --- | --- |
| HU-01 | Manage users, roles, and views | Must / S1 |
| HU-02 | Maintain products, categories, and locations | Must / S2 |
| HU-03 | Control batch-level inventory (FEFO) | Must / S2 |
| HU-04 | Receive CENABAST shipments | Should / S3 |
| HU-05 | Generate orders and print the order | Should / S3 |
| HU-07 | Dispense at counter and issue receipt | Must / S4 |
| HU-09 | Record handoff to a third party | Should / S4 |
| HU-08 | Authorize controlled-drug issue | Must / S5 |
| HU-10 | Manage crash cart and unit-dose | Should / S5 |
| HU-06 | Receive stock and expiry alerts | Should / S6 |
| HU-11 | View real-time dashboard | Should / S6 |
| HU-12 | Consult histories and export reports | Could / S6 |

## Architecture and domain invariants

- The 4+1 views share one system model (pp. 10–23). The Laravel design separates presentation (Blade), application (routes, middleware, thin controllers, Form Requests), domain services/policies, and persistence (Eloquent, migrations, seeders). Keep business rules in services and authorization in policies/gates; Blade does not call models directly (p. 14).
- Inventory is tracked per product batch, establishment, and location (`BODEGA` or `VITRINA`). Every quantity change creates a stock movement with type, quantity, actor, location, timestamp, and origin reference. FEFO proposes the earliest-expiring unexpired batch with available stock; expired batches are blocked. Transfers reduce one location and increase the other while checking sufficient quantity (pp. 11, 17, 34, 39, CP-20 p. 49).
- Shipment receipt requires batch and expiry; compare dispatched and received quantities and require an observation for a difference. Confirmation adds stock to bodega and writes movement/history (p. 15, CP-04 p. 47).
- A dispensing validates prescription type and validity, patient program/quota, quantities and batch availability. Over-quota dispensing needs a justification and QF authorization. A controlled or retention dispensing stays pending until authorized. The authorizer must be a different QF from the registrar. On confirmation, update stock, movements, quota, receipt, and controlled-drug ledger consistently (pp. 12, 17, CP-07/08 p. 47).
- A controlled-drug ledger is append-only: no UPDATE/DELETE. Corrections are new `CORRECCION` rows that point to the original entry. Record product, batch, quantity, resulting balance, responsible QF, and time (pp. 10, 12, 36–38).
- For third-party handoff, record RUT, name, relationship and, where required, supporting document. The design limits attachments to PDF/PNG, MIME validation, 5 MB, random name, and non-public storage (pp. 30, 40, 44; CP-09 p. 48). Never store real patient records in this academic simulation.
- Carro Paro alerts cover below-minimum quantity or expiry; unit-dose traces the batch and label. Stock/expiry alerts are establishment-specific; expiry threshold is 30 days or fewer and configurable (pp. 13, 15, CP-06/10 pp. 47–48).
- Keys and uniqueness matter: unique RUTs, barcodes, product+batch number, receipt guide, order number, patient/program/product/period quota, receipt folio when present, unit-dose label; composite key for existence. Referential integrity uses `RESTRICT` for histories, and users are deactivated instead of deleted (pp. 33–38).

## Roles and security baseline

See the full role matrix in the PDF pages 42–43. Key restrictions: Administrator configures users/catalog and orders; Vendedor works only in ordinary counter dispensing and cannot access controlled drugs; Técnico handles stock/receipts/third-party handoff and may register controlled dispensing pending approval; QF authorizes controlled issue, can consult histories, and cannot approve a transaction they registered. Deny by default and audit denied access.

Authentication design (pp. 41–45): RUT and password over HTTPS with CSRF; generic login errors; password minimum 12 characters hashed with bcrypt or Argon2; temporary lockout for exactly 15 minutes after 5 failed attempts; login throttle; idle session expiry at 15 minutes (warning at 14), regenerate session ID on login; `HttpOnly`, `Secure`, `SameSite` cookies; preserve deactivated-user history. Validate in backend/Form Requests, escape Blade output, require CSRF for mutations, keep secrets out of Git, and use `composer audit`. Functional verification and acceptance of the current implementation remain pending.

## Implementation snapshots

Architecture update 2026-11-02: HU-01 now has `roles`, `permisos`, `rol_permiso`, `users.role_id`, `failed_attempts` and `locked_until`. Permissions for the currently available dashboard, user management and controlled-ledger placeholder are enforced; add future-module permissions with their stories. Existing users and audit events were preserved through migration, after backup and restoration checks. Laravel table names `users` and `audit_events` differ from `usuarios` and `auditoria_log` in the MER; audit coverage for future modules remains pending. User-directory and audit-history queries reside in `UserDirectoryService`; Blade receives prepared user/navigation data. Vite, Tailwind and Alpine are implementation tooling, not technologies marked defined in the report.

This status describes code in `farmacia-app/`, not the report prototype. HU-01 is **implemented in code, technically verified, pending complete functional acceptance**. It provides RUT/password login, role-specific navigation, user administration, account activation/deactivation history, audit events, and access denial for inactive accounts. The report specifies a 15-minute lockout after five failures and 15-minute idle session expiry with warning at minute 14; verify both controls functionally.

`/controlados` currently serves only as a protected placeholder/access-control screen. It does not implement the append-only controlled-drug ledger or HU-08. HU-02–HU-12 are pending. The next planned work is HU-02 (products, categories, and locations), then HU-03 (batch inventory and FEFO), following Sprint 2. See `farmacia-app/README.md` for local startup and first-admin bootstrap instructions.

Update 2026-11-02: fourteen HU-01 Feature tests passed (97 assertions) in isolated SQLite and MySQL, including role/permission denial, exact lockout timing with simulated time, account management and migration/reversal preserving users and audit events. Three JavaScript tests cover warning, renewal and expiry with simulated time. Chromium verified login and the user list after the migration; earlier it checked desktop/tablet/mobile navigation and session warning using simulated time. At that earlier checkpoint, real elapsed idle timing was still pending; see the final verification below. Complete functional acceptance, ZAP and k6 remain pending.

## Technology matrix: defined decisions vs. proposals

Use the six-layer technology diagram and its qualification in the report (technology section, pp. 24–27) as the decision baseline. A technology shown in an architecture view is not automatically approved for deployment: preserve the distinction below and confirm proposals before committing to them.

| Layer | Defined by the report | Proposal / confirmation needed |
| --- | --- | --- |
| Client | Chrome, Edge, Firefox (RNF-08); HTML, Blade, responsive CSS for PC/tablet (RNF-06). | USB barcode reader (RF-09). |
| Application | Laravel/PHP with MVC (RNF-07); Eloquent, Blade, CSRF protection and validation (RNF-01); scheduler for daily alerts (RF-08); DomPDF for order and report PDFs (RF-07, RF-16). | Excel export (RF-16). |
| AWS infrastructure and security | VPC, private subnet for database, Security Groups, HTTPS/TLS, AWS KMS encryption at rest (RNF-01), and automated daily RDS backups (RNF-05). | Linux EC2 with Nginx/PHP-FPM; CloudWatch logs and alarms. |
| Data | Relational database requirement and data model/integrity rules. | MySQL on Amazon RDS as the engine (the report requires a relational DB but does not settle its engine); private Amazon S3 for backup documents (RNF-03). |
| External integration | Test-environment electronic receipt API (RF-11), secrets in environment variables, outbound HTTPS. | Provider-specific production integration details remain to be confirmed. |
| Development, quality, and project management | Git with code review (RNF-07). | GitHub Actions; GitHub Projects; PHPUnit/Pest; Laravel Dusk; k6 or JMeter; OWASP ZAP; Larastan; Pint; `composer audit`; Figma; PlantUML. |

The physical-view diagram (p. 19) may depict components such as EC2, RDS, S3, IAM and CloudWatch as a target architecture while the technology decision table marks particular services as proposed. When the report's views differ in commitment level, describe them as architectural targets with implementation choice still pending; do not silently upgrade a proposal to a defined requirement. Do not spend AWS credits, deploy, or treat proposed sizing/cost/version data as authorization. Inspect the repository and verify compatibility before adopting tools or versions.

Page 27 records design-time versions/sizing (PHP 8.4, Laravel 13, MySQL 8.4 LTS, demo EC2/RDS sizing and ~USD 25/month estimate). These are report-era planning values; verify present-day compatibility and pricing before any change or cost-bearing action. The report does not by itself authorize those costs or settle a proposed service.

## Visual baseline

Use pages 31–32 and role screenshots in pages 57–79. The report specifies:

- Colors: primary `#0F6CBD`, secondary `#0F766E`, success `#15803D`, alert `#B45309`, error `#B91C1C`, text `#0F172A`, background `#F8FAFC`, border `#CBD5E1`; normal-text contrast at least 4.5:1 (WCAG AA), visible 3 px focus outline.
- Inter/system font; Lucide icons; 4 px spacing scale; 8 px form/button radius, 12 px cards/tables; minimum control height 40 px desktop and 44 px tablet/mobile.
- Desktop at 1200 px+: fixed 256 px labeled side navigation. Tablet 768–1199 px: 64 px icon rail, 1–3 column grids. Mobile below 640 px: one column; logout as icon. The report leaves 640–767 px unspecified; surface this as an open responsive decision rather than inventing a breakpoint.
- Role-specific navigation and dashboards; “Volver al Dashboard” on module pages; logout confirmation; inline field errors; tables with search/filters, loading/empty/error and retry; consistent status labels and confirmations. Counter dispensing must take at most five steps; barcode and manual search must produce the same result.
- Heuristic v2 corrections (p. 32): keep QF “Abrir” visible without horizontal scroll, show full controlled-ledger type column, start demo role selector closed, remove misleading “consulta” label from technician inventory, and make tablet quantity visible or indicate horizontal scrolling.

Do not copy example patient names or use the displayed mock credentials as secrets. Treat all prototype data as fictitious and replace only when the task explicitly changes prototype/demo content.

## Verification strategy and design-stage results

The report defines four test levels (pp. 47–53); preserve them alongside CP-01–CP-20 and do not renumber cases:

1. **Unit tests:** isolated rules including RUT, FEFO, quota, controlled-drug ledger balance, and order calculation. PHPUnit or Pest; run on each change and at sprint close.
2. **Integration tests:** complete flows using a test database: login, shipment, dispensing, QF authorization, role permissions, and receipt against a simulated API. Laravel Feature tests and Dusk; run on each change and at sprint close.
3. **System quality:** RNF-04 performance target is 95% of requests under 3 seconds at 20 users; security includes dependency audit, injection, XSS, CSRF, and file handling (RNF-01, RNF-03), using ZAP and `composer audit`; code quality uses Pint, Larastan, and security checklist review. Usability/responsive behavior and browser compatibility (RNF-06, RNF-08) require prototype review and a demonstration. The report schedules this stage in Sprint 6 with k6 and ZAP.
4. **Acceptance:** validate Given/When/Then criteria with the client at each sprint close.

The tools matrix (p. 50 in the supplied screenshot) separates automated checks from manual judgment. Automate repeatable regressions (rules, permissions, performance, backups and CI where adopted); retain manual exploratory, usability, normative, acceptance and third-party-provider checks. It names PHPUnit/Pest and Laravel Feature tests for rules/permissions; Dusk for flows; k6/JMeter for performance; ZAP, `composer audit`, and Larastan for security; Pint and a checklist for code quality; GitHub Actions per change as a proposal; and a manual RDS restore demonstration. Preserve the report's proposed status for tools not explicitly defined.

CP coverage remains: role denial/login lock/menu (CP-01–03), remesa/order/alerts (04–06), dispensing/separation/third party/crash cart/unit dose (07–10), dashboard/reports/load (11–13), responsive/usability/browser compatibility (14–15), receipt API errors and CSRF (16–17), ZAP (18), products (19), and FEFO/expiry/transfer (20). Verify actual case details against the PDF when working on a case; the mapping here is navigation, not replacement for the source.

The report states on page 52 that no application code existed at the design stage. Prototype-only results are CP-01 (403 simulated; server-side audit still needed in code), CP-02, CP-03, CP-08, and CP-14 approved on the prototype; CP-13 load test pending. These are not proof of working Laravel behavior. For each task, record actual code evidence and commands run; mark prototype-only evidence as such and never call a PDF assertion “implemented” or “tested”.

Update 2026-11-02: Eighteen Feature tests (124 assertions) passed on isolated SQLite; fourteen also passed previously on isolated MySQL. Five JavaScript tests passed with simulated time, including wheel activity and cross-tab synchronization. Client acceptance remains pending.

Final verification 2026-11-02: Chromium with an isolated database and real elapsed time displayed the warning at 840.1 seconds, redirected at 900.3 seconds, and rejected subsequent protected access. The user accepted the interface; complete functional acceptance remains pending. A denied controlled-ledger access was also seen in the user history in a browser. User forms now format RUT while typing and validate phone and password confirmation; the server remains authoritative.

Collaboration status 2026-11-02: private repository; branch `hu-01-usuarios-y-acceso`, PR #2 merged into `main`. User prefers branch names without `codex/` and Spanish commit messages. Review HU-01 and its PR with the collaborator; HU-02 is the next planned story and has not started.

Database update 2026-11-02: tables from all three MER diagrams are present locally; later user stories remain unimplemented. Audit entity identification and optional movement origin fields were added without inventing missing historical references. `farmacia-app/database/esquema_mysql.sql` is a tested empty-database schema export with triggers, migration history and baseline permissions, not operational data. Laravel table names and some field names/lengths differ from MER. SQLite and isolated MySQL: 33 tests, 380 assertions. AWS deployment and trigger privileges remain unverified.
