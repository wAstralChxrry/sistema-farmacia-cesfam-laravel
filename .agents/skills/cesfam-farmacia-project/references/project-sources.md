# Project source discovery

Recheck only the current project root and paths the user explicitly provides; do not search parent or sibling directories unless the user asks. Discovery notes distinguish the initial inspection from the current project state; recheck listed files before making implementation claims.

## Found at creation

- `Eva2_Proyectointegrado.pdf` — Evaluation 2 report, 80 pages. This is the primary approved design reference for requirements/HU-01–HU-12, planning, 4+1 architecture, diagrams, data model, security policies, test plan, and prototype documentation. It contains a 26-screen set of UI captures in pages 57–79, including tablet responsive examples in pages 77–79, and a clickable Figma-site prototype link in page 56. Use [project-blueprint.md](project-blueprint.md) to find relevant sections, then inspect the source PDF for exact details.
- `Informe Proyecto Integrado CESFAM Eva 1.docx` — earlier Evaluation 1 report. Use only for relevant background or decisions carried forward; check Evaluation 2 and the current repository before relying on it.

## Added during local setup

- `PROYECTO CESFAM - CONTEXTO COMPLETO.md` — MarkItDown extraction of Evaluation 1 and Evaluation 2 text/tables combined into one project reference, preceded by a short objective/source-precedence guide and followed by the visual page map. Use it for quick orientation and search. MarkItDown does not embed rasterized PDF figures in the Markdown; inspect the original Evaluation 2 PDF for diagrams, prototype screens, and exact visual details.
- `farmacia-app/` — Laravel 13 application root inside the authorized `Eva 3` workspace. Local runtime tools and caches reside in `.tools/`; do not move them to the user profile or install them globally.
- Local installed packages include Laravel Boost, Breeze (Blade scaffolding), DomPDF, Laravel Dusk, Larastan, Laravel Excel, and the Flysystem S3 adapter. PHPUnit and Pint are part of the Laravel skeleton. Frontend dependencies and Playwright CLI are in `farmacia-app/node_modules`.
- Project-local assistant skills are available in both workspace `.agents/skills/` and application `farmacia-app/.agents/skills/`. Impeccable hooks/configuration are project-local.
- PHP 8.4.26 and Composer 2.10.3 are project-local under `.tools/`; use `.tools/php.cmd` and `.tools/composer.cmd` (from the app root, prefix with `..\`). Node dependencies are in `farmacia-app/node_modules`; Playwright browsers stay in workspace `.playwright/browsers`.
- Local quality/design utilities include PHPUnit 12.5.40, Pint 1.32.1, Larastan 3.13.0, Dusk 8.7.2, k6 1.8.2, PlantUML 1.2026.8 and ZAP. ZAP and PlantUML use the Temurin JDK 21 under `.tools/java21/`; use `.tools/zap/zap-local.cmd` so ZAP stores its user data locally.
- Git was initialized at the `Eva 3` workspace root; a proposed GitHub Actions quality workflow is at `.github/workflows/quality.yml`. No remote or GitHub Projects board has been configured.
- A project-local MySQL 8.4.11 development server is configured on `127.0.0.1:3307`; it is an implementation convenience and does not settle the report's proposed Amazon RDS/MySQL deployment choice. No AWS resources have been created.
- **Current implementation snapshot (2026-10-19):** HU-01 is implemented in code but has not completed functional/browser/acceptance verification. It includes RUT/password login, roles and role-aware navigation, administrative user management, deactivation/reactivation history, audit events, and access denial for inactive accounts. The report specifies a 15-minute lockout after five failed attempts and 15-minute idle session expiry with warning at minute 14; verify both in functional testing. `/controlados` is only a protected placeholder, not the HU-08 controlled-drug ledger. HU-02–HU-12 remain pending. See the project skill and `farmacia-app/README.md` for current scope and bootstrap steps.
- Functional tests, browser acceptance, ZAP and k6 were not run. Recorded checks were Pint, frontend build, route listing, view cache, migration status, and HTTP 200 from `/login`; these do not establish HU acceptance. A first admin account must be bootstrapped using local `CESFAM_ADMIN_*` environment values and the project seeder; no default credential is shipped.

## Not found at creation

**Historical discovery note:** the initial inspection was limited and reported no Laravel source tree in `Eva 3`; that finding was superseded when `farmacia-app/` was created and populated inside the authorized workspace. It is not a statement about current state. No standalone image exports or Figma source file were found in that discovery; the Evaluation 2 PDF's embedded images remain available and page 56 includes an interactive prototype link. Do not describe embedded screenshots/diagrams as missing. Do not look in neighboring folders unless the user explicitly provides those paths.

## Source precedence

Use Evaluation 2 as the approved design baseline, checking Evaluation 1 only where applicable. Use repository code and configuration as evidence of current implementation, not proof the design was updated. When they conflict, document the exact conflict and relevant report section/page and code location; do not silently choose or invent a rule. Ask for a decision only when the conflict blocks safe or correct implementation.

Evaluation 2 explicitly says at its design stage that application code and automated test results did not yet exist (pp. 52–53). This is historical context, not a current implementation claim: inspect the present workspace on each task. The embedded prototype's test outcomes are prototype evidence only.

## Project-local assistant tools

At this update, the requested assistant skills are installed within this `Eva 3` folder: UI/UX Pro Max, Impeccable, Playwright CLI, and Cloudflare Security Audit. Project-local Codex skill paths are `.agents/skills/ui-ux-pro-max`, `.agents/skills/impeccable`, `.agents/skills/playwright-cli`, and `.agents/skills/security-audit`. Laravel Boost was not installed because this folder has no Laravel `composer.json` or `artisan`; do not create a placeholder app to install it.

