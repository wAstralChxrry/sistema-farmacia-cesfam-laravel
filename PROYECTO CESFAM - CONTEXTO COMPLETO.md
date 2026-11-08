# Sistema de Farmacia Asistencial CESFAM — contexto consolidado

Este documento reúne en un solo Markdown la extracción de texto de Evaluación N.º 1 (DOCX) y Evaluación N.º 2 (PDF), junto con un mapa de navegación y decisiones críticas para desarrollar el sistema sin perder el objetivo. Se generó con Microsoft MarkItDown a partir de los archivos fuente conservados en esta carpeta.

## Objetivo del proyecto

Construir una aplicación web académica de farmacia asistencial CESFAM para simular con datos ficticios la gestión de usuarios, catálogo, lotes y stock FEFO, abastecimiento/remesas CENABAST, dispensación, cuotas, medicamentos controlados y autorización separada del Químico Farmacéutico, entrega a terceros, Carro de Paro, unidosis, dashboard, historiales y reportes. Laravel/PHP y el patrón MVC están definidos en los informes; el sistema está destinado a AWS. El objetivo es implementar una solución segura, trazable y usable que respete las historias HU-01–HU-12 y las reglas del diseño aprobado.

## Estado actual del entorno local

- **Raíz del código:** `farmacia-app/`, dentro del workspace autorizado `Eva 3`. No usar directorios vecinos ni crear otra raíz para la aplicación.
- **Stack local:** Laravel Framework 13.37.0, PHP 8.4.26 y MySQL 8.4.11. PHP y Composer 2.10.3 son locales en `.tools/`; desde `farmacia-app/` usar `..\.tools\php.cmd` y `..\.tools\composer.cmd`. Laravel Boost 2.10.3 está instalado en el proyecto.
- **Paquetes locales:** DomPDF 3.1.2, Laravel Excel 4.0.4, Flysystem S3 3.35.3, Dusk 8.7.2, Larastan 3.13.0, PHPUnit 12.5.40 y Pint 1.32.1. Frontend: Vite 8.3.4, Tailwind 4.3.3 y Playwright CLI 0.1.22 en `farmacia-app/node_modules`.
- **Base local:** MySQL 8.4.11 escucha solo en `127.0.0.1:3307`; `cesfam_farmacia` está migrada. Credenciales en `farmacia-app/.env`, ignorado por Git.
- **Docker local:** Laravel/Nginx en `127.0.0.1:8010` y MySQL independiente en `127.0.0.1:3308`; las migraciones están aplicadas y existe un Administrador ficticio local. Vite es opcional mediante el perfil `frontend`; el arranque habitual usa los archivos compilados. Las credenciales de acceso no se documentan ni se versionan.
- **Arquitectura:** Eva 2 define Blade, Laravel MVC y la separación presentación/aplicación/dominio/persistencia. Vite, Tailwind y Alpine son herramientas añadidas por la implementación; Vite compila CSS/JS y no es un servicio de negocio. Las consultas de usuarios e historial están en `UserDirectoryService`. HU-01 usa `roles`, `permisos`, `rol_permiso`, `users.role_id`, `failed_attempts` y `locked_until`. Se mantienen los nombres Laravel `users` y `audit_events` en vez de los nombres del MER; la auditoría de futuros módulos se revisará con sus historias.
- **HU-01 — usuarios, roles y vistas:** implementada en código; interfaz aceptada por el usuario el 2 de noviembre de 2026, aceptación funcional completa pendiente. El bloqueo por RUT tras cinco intentos dura 15 minutos; la sesión usa 15 minutos y presenta aviso al minuto 14. Se exige contraseña de al menos 12 caracteres. Solo están configurados los permisos necesarios para los módulos actuales; se añadirán los demás según las historias. La interfaz usa iconos SVG sin emojis y tiene favicon SVG.
- `/controlados` es solo una pantalla protegida/placeholder; **no** implementa el libro de controlados ni HU-08. HU-02 tiene implementación y pruebas técnicas completas; falta aceptación funcional: catálogo inicial con creación y edición de productos, creación y edición de categorías y validación de código único; incluye registro inicial de existencias por lote, establecimiento y ubicación, con movimiento y consulta por categoría. Cada combinación tiene un solo registro inicial y admite correcciones con motivo, movimiento y auditoría. Se revisó el flujo visual con datos ficticios; falta la aceptación funcional. HU-03 está implementada y verificada técnicamente; HU-04 a HU-12 siguen pendientes.
- **Revisión HU-02:** 28 pruebas y 243 aserciones en SQLite y MySQL aislados; flujo completo y totales de bodega/vitrina comprobados en Chromium con datos ficticios. El lector se simuló como teclado, sin pistola física. Los errores de stock no controlado se corrigen mediante movimientos con motivo y auditoría. Las correcciones de medicamentos controlados quedan bloqueadas hasta HU-08; se impide cambiar su clasificación si hay lotes. El usuario pospuso la prueba física del lector.
- **Presentación de productos:** HU-02 permite guardar opcionalmente la forma farmacéutica con sugerencias o texto libre y la concentración tal como figura en el envase, incluida su unidad; se muestran en el catálogo y al seleccionar existencias. No hay conversión automática ni validación clínica.
- **Primer Administrador:** existe un Administrador ficticio en la base Docker local. Cada base nueva requiere su propio usuario inicial mediante el seeder; no guardar credenciales en Git.
- **Comprobaciones registradas:** dieciocho pruebas Feature de HU-01 (124 aserciones) en SQLite aislado, catorce de ellas también en MySQL aislado; cinco pruebas JavaScript con tiempo simulado, incluido desplazamiento y sincronización de pestañas; Pint y compilación frontend. La migración y reversión se probaron en bases aisladas y se restauraron respaldos antes de migrar la base Docker. Chromium confirmó el acceso del administrador y la pantalla de usuarios tras la migración. Chromium con reloj real y base aislada mostró el aviso a los 840,1 s, redirigió a los 900,3 s y rechazó después la ruta protegida. La interfaz fue aceptada por el usuario; siguen pendientes la aceptación funcional completa, Dusk, ZAP y k6.
- **Git y colaboración (2 de noviembre de 2026):** repositorio privado `wAstralChxrry/sistema-farmacia-cesfam-laravel`; rama actual `hu-01-usuarios-y-acceso`; pull request [#2](https://github.com/wAstralChxrry/sistema-farmacia-cesfam-laravel/pull/2) fusionado en `main`. La documentación posterior a HU-01 se registra en un commit adicional. No usar el prefijo `codex/` en nombres de ramas; escribir mensajes de commit en español y relacionados con el cambio. Mantener `.env`, claves y respaldos fuera de Git. GitHub Actions está desactivado; no reactivarlo sin instrucción del usuario.
- **Estado HU-03 (8 de noviembre):** consulta por lote y resumen por producto, FEFO en bodega/vitrina, traspasos con bloqueo de vencidos y stock insuficiente, permisos y auditoría. CP-20 verificado con pruebas SQLite/MySQL y un caso de concurrencia real en MySQL; aceptación funcional pendiente. La dispensación FEFO corresponde a integrar y verificar con HU-07. El archivo SQL actualizado se importó en MySQL aislado. La suite PHPUnit completa contiene 17 fallas y 2 errores en pruebas genéricas antiguas de autenticación/perfil y ejemplo, que esperan rutas ajenas a la implementación actual; no se corrigieron como parte de HU-03.
- **Esquema MER (2026-11-02):** las tablas de las tres capturas están creadas en MySQL local; su existencia por sí sola no implementa HU-03 a HU-12. Auditoría identifica entidad cuando se conoce y movimientos incluyen referencias opcionales al origen. `users`/`audit_events` y algunos nombres y longitudes difieren del MER. `farmacia-app/database/esquema_mysql.sql` contiene estructura, triggers, migraciones y roles/permisos iniciales sin datos operacionales; se importó en MySQL aislado y solo debe usarse sobre una base vacía. SQLite y MySQL aislados: 33 pruebas, 380 aserciones. AWS sigue sin desplegar y requiere validar privilegios y configuración de triggers.
- **AWS:** no hay recursos aprovisionados. EC2, CloudWatch, RDS/MySQL, S3 y otras opciones marcadas como propuestas siguen pendientes de confirmación. Desarrollo local primero; no desplegar ni generar costos desde este trabajo.

### Arranque local

1. Desde `Eva 3`, iniciar MySQL: `.\.tools\mysql\start.ps1`.
2. Desde `farmacia-app/`, iniciar Laravel: `..\.tools\php.cmd artisan serve --host=127.0.0.1 --port=8000`.
3. Abrir `http://127.0.0.1:8000/login`. Para cambios frontend en caliente, iniciar también `npm run dev` desde `farmacia-app/`.
4. Detener Laravel/Vite con Ctrl+C y MySQL con `.\.tools\mysql\stop.ps1` desde `Eva 3`.

La guía operativa breve está en [`farmacia-app/README.md`](farmacia-app/README.md). El índice de fuentes y el mapa del informe están en `.agents/skills/cesfam-farmacia-project/references/`.

## Cómo usar esta referencia

- Evaluación N.º 2 es la línea base de diseño vigente; Evaluación N.º 1 aporta antecedentes, necesidades e historias originales. Si discrepan, documentar la diferencia y dar precedencia a la decisión explícita posterior de Evaluación N.º 2, sin borrar el contexto anterior.
- Distinguir requisitos definidos de propuestas “por confirmar”. El capítulo tecnológico del informe separa explícitamente estos estados; revisar el mapa de decisión más abajo antes de elegir servicios, proveedores o herramientas.
- Este archivo conserva el texto y tablas que MarkItDown pudo extraer. La conversión no inserta las imágenes rasterizadas del PDF como contenido Markdown; los diagramas y capturas originales siguen en el PDF enlazado y su mapa de páginas se conserva en la guía visual más abajo.
- Los prototipos y los resultados marcados como prototipo no prueban que exista código implementado ni que pasaran pruebas de la aplicación. Confirmar el estado en el código y con comandos ejecutados.
- Usar datos estrictamente ficticios. No desplegar, crear recursos con costo, ni tratar ejemplos de credenciales como secretos autorizados.

## Fuentes originales

- Evaluación N.º 1 (DOCX): [Informe Proyecto Integrado CESFAM Eva 1.docx](<Informe Proyecto Integrado CESFAM Eva 1.docx>).
- Evaluación N.º 2 (PDF, 80 páginas): [Eva2_Proyectointegrado.pdf](<Eva2_Proyectointegrado.pdf>).
- La skill de trabajo y su blueprint están en `.agents/skills/cesfam-farmacia-project/`; la aplicación Laravel está en `farmacia-app/`.

## Mapa de decisiones y contexto para desarrollo asistido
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

Authentication design (pp. 41–45): RUT and password over HTTPS with CSRF; generic login errors; password minimum 12 characters hashed with bcrypt or Argon2; lock exactly 15 minutes after 5 failed attempts; login throttle; idle session expiry at 15 minutes (warning at 14), regenerate session ID on login; `HttpOnly`, `Secure`, `SameSite` cookies; preserve deactivated-user history. Validate in backend/Form Requests, escape Blade output, require CSRF for mutations, keep secrets out of Git, and use `composer audit`. Current implementation still must be checked; this summary does not certify controls.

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

## Guía de diagramas y capturas visuales de Evaluación N.º 2

MarkItDown preserva el texto, encabezados y tablas extraíbles, pero no incrusta los diagramas y capturas rasterizados. Consulta siempre las páginas correspondientes del PDF fuente al implementar interfaz o arquitectura:

- pp. 10–23: vistas lógica, desarrollo, procesos, física y escenarios del modelo 4+1.
- pp. 24–27: matriz de seis capas tecnológicas, estrategia de pruebas, herramientas automatizadas/manuales y planificación de versiones/costos.
- pp. 28–32: flujos del prototipo, guía visual, responsive y evaluación heurística.
- pp. 33–40: MER, tablas/relaciones, claves e integridad, documentos y almacenamiento.
- pp. 41–46: autenticación, matriz de permisos, amenazas y codificación segura.
- pp. 47–53: CP-01–CP-20, niveles y resultados del plan de pruebas.
- p. 56: anexos y enlace al sitio del prototipo.
- pp. 57–76: 26 capturas de escritorio por rol. Mapa: p. 57 dashboard administrador; 58 usuarios; 59 productos; 60 inventario; 61 pedidos; 62 libro de controlados; 63 reportes; 64 auditoría; 65 dashboard técnico; 66 mostrador; 67 recepción remesas; 68 inventario; 69 entrega a terceros; 70 Carro de Paro/unidosis; 71 dashboard vendedor; 72 mostrador vendedor; 73 dashboard QF; 74 autorizaciones/mostrador QF; 75 libro de controlados/inventario QF; 76 Carro de Paro/unidosis/reportes QF.
- pp. 77–79: tres capturas tablet: login, dashboard y reportes.
- p. 80: cronograma Gantt.

Las credenciales mostradas en el prototipo y los nombres de las tablas son datos demostrativos ficticios; nunca copiarlos a secretos o datos de pacientes reales.

## Extracción de MarkItDown — Evaluación N.º 1
**Evaluación N°1**

**SISTEMA DE FARMACIA ASISTENCIAL CESFAM**

Análisis de necesidades, requerimientos, metodología y seguridad

**NOMBRES:**

* MÁXIMO AGUSTO ALDEA GARRIDO.
* GABRIEL IGNACIO MARTEL CARCAMO.

**CARRERA:** INGENIERIA EN CIBERSEGURIDAD.

**ASIGNATURA:** PROYECTO INTEGRADO.

**DOCENTE:** ROBERTO ALEXIS ALVEAL ORTEGA

**FECHA:** 01 SEPTIEMBRE 2026.

Contenido

[1. INTRODUCCIÓN 3](#_Toc242050455)

[2. RESUMEN EJECUTIVO 3](#_Toc242050456)

[3. IDENTIFICACIÓN DE ANTECEDENTES 4](#_Toc242050457)

[4. IDENTIFICACIÓN DE NECESIDADES TI RELEVANTES 5](#_Toc242050458)

[4.1 Necesidades TI identificadas e integración de buenas prácticas 5](#_Toc242050459)

[4.2 Tendencias TI actuales aplicables 7](#_Toc242050460)

[4.3 Priorización de necesidades TI 9](#_Toc242050461)

[5. PLANIFICACIÓN DE LEVANTAMIENTO DE DATOS 11](#_Toc242050462)

[6. ESPECIFICACIONES DE LAS NECESIDADES 12](#_Toc242050463)

[7. HISTORIAS DE USUARIO 14](#_Toc242050464)

[8. CLASIFICACIÓN DE REQUERIMIENTOS 26](#_Toc242050465)

# INTRODUCCIÓN

Este informe corresponde a la Evaluación N°1 de Proyecto Integrado y recoge el análisis previo al desarrollo del Sistema de Farmacia Asistencial. El sistema será una aplicación web que permite a la institución de educación superior simular y gestionar una farmacia asistencial de la red de salud pública (CESFAM), con un estricto cumplimiento normativo. De esta forma, los estudiantes podrán practicar la recepción, el almacenamiento y la entrega de medicamentos aplicando las mismas reglas que se usan en un establecimiento real.

Aunque es una herramienta formativa, los procesos que simula manejan información que en la práctica es sensible: datos de pacientes, recetas y medicamentos controlados. Por eso el análisis considera desde el comienzo la normativa sanitaria (incluidas las exigencias del ISP sobre medicamentos controlados) y la de protección de datos. El informe identifica y prioriza las necesidades TI, redacta las historias de usuario, clasifica los requerimientos, selecciona y justifica la metodología de trabajo y analiza las necesidades de seguridad junto con su impacto ético y profesional.

**Alcance:** Los procesos y reglas se replican en el sistema, pero este funcionará con datos ficticios y no reemplaza un registro oficial.

# RESUMEN EJECUTIVO

El proyecto consiste en construir una plataforma que optimice la entrega gratuita de medicamentos asociados a programas de salud pública (GES/AUGE y pacientes crónicos). El sistema controlará el abastecimiento y las remesas de CENABAST, el stock por lote en vitrina y bodega, las cuotas por paciente y el registro de recetas estándar y de retención. Incluye además el libro digital de medicamentos controlados, la gestión de insumos especiales (Carro Paro y unidosis), un dashboard con indicadores en tiempo real y reportes exportables.

Se desarrollará en Laravel con el patrón Modelo-Vista-Controlador y se alojará en Amazon Web Services. Se trabajará con Scrum adaptado a un equipo de dos personas, tomando como referencia ISO/IEC 12207 para el ciclo de vida, ISO/IEC 25010 para la calidad y ISO/IEC 27034 para la seguridad de la aplicación.

# IDENTIFICACIÓN DE ANTECEDENTES

El requerimiento lo plantea la Dirección de Carrera, con Nataly Caamaño como contraparte. La necesidad de fondo es que no existe una herramienta informática que reúna en un solo lugar los procesos de una farmacia asistencial pública, desde que llegan los insumos hasta que se entregan al paciente. Sin una herramienta así, la práctica formativa no puede reproducir con fidelidad el trabajo real de una farmacia de CESFAM.

A partir de los objetivos que definió el cliente se establecieron cuatro objetivos de trabajo, que se usan más adelante para relacionar los requerimientos con el negocio:

| **ID** | **Objetivo del proyecto** |
| --- | --- |
| O1 | Controlar el abastecimiento y el inventario con trazabilidad por lote, evitando el desabastecimiento y las pérdidas por caducidad. |
| O2 | Optimizar la entrega gratuita de fármacos a pacientes de programas GES/AUGE y crónicos, respetando cuotas y tipo de receta. |
| O3 | Cumplir en forma estricta la normativa sanitaria, en especial el control de estupefacientes y psicotrópicos supervisado por el Químico Farmacéutico. |
| O4 | Proteger la información y dar a la administración datos para gestionar (seguridad, trazabilidad, dashboard y reportes). |

# IDENTIFICACIÓN DE NECESIDADES TI RELEVANTES

## Necesidades TI identificadas e integración de buenas prácticas

Las necesidades salen del alcance entregado por la Dirección de Carrera y de la normativa que regula una farmacia. Cada una se asoció a una buena práctica o norma de referencia:

| **ID** | **Necesidad** | **Detalle** | **Buena práctica o norma asociada** |
| --- | --- | --- | --- |
| N-01 | Seguridad, usuarios y roles | Mantenedor de usuarios (RUT, nombre, teléfono) y de roles (Administrador, Vendedor, Técnico en Farmacia y Químico Farmacéutico). Vista de administrador con gestión completa y vista restringida para los demás usuarios. | Mínimo privilegio (ISO/IEC 27034, OWASP Top 10). |
| N-02 | Productos, categorías y ubicaciones | Mantenedor de stock con categorización de productos y mantenedor de vitrina y bodega. | Catálogo único de productos identificado por código de barras. |
| N-03 | Inventario por lote y vencimientos | Control por lote, validación de stock en vitrina y bodega, control de expiración y salida automática del lote que vence primero. | Método FEFO y trazabilidad por lote. |
| N-04 | Abastecimiento CENABAST | Recepción de remesas públicas con control de lotes y vencimientos, pedidos automatizados, orden imprimible con plantilla e historial de adquisiciones. | Verificación de lo recibido contra el despacho y reposición según stock mínimo. |
| N-05 | Dispensación y punto de venta | Atención en mostrador con lectura de código de barras, validación de receta estándar o de retención, verificación de programas GES/AUGE y crónicos con su cuota, e integración con boleta electrónica. | Verificación de la receta antes de entregar (Reglamento de Farmacias, DS 466). |
| N-06 | Medicamentos controlados | Libro oficial digital de estupefacientes y psicotrópicos, autorización del Químico Farmacéutico, perfiles restringidos y alertas ante descuadres. | Normativa sanitaria del ISP; DS 404 y DS 405; registro no modificable. |
| N-07 | Carro Paro, unidosis y entrega a terceros | Control por insumo del Carro Paro y del carro de unidosis, rotulación de unidosis y registro de quien retira (por ejemplo padre o familiar). | Trazabilidad de cada entrega y reposición. |
| N-08 | Alertas de stock y vencimiento | Aviso oportuno de stock crítico por establecimiento y de productos próximos a vencer. | Gestión de inventario con stock mínimo. |
| N-09 | Dashboard en tiempo real | Stock por categoría, indicadores por producto y categoría, recetas atendidas, productos más solicitados y quiebres de stock. | Indicadores de gestión de inventario. |
| N-10 | Reportes e historiales | Historial de entregas y de adquisiciones, y reportes exportables a PDF y Excel como respaldo administrativo. | Registro y auditoría de operaciones. |

Dos decisiones sobre los roles: se mantiene el perfil Vendedor porque fue solicitado, con permisos limitados al mostrador y sin acceso a medicamentos controlados. Además, se agregó el Químico Farmacéutico, porque el cliente pide una gestión supervisada por él y es quien autoriza la salida de controlados.

## Tendencias TI actuales aplicables

| **Tendencia** | **Cómo se aplica al proyecto** | **Impacto en el proyecto** |
| --- | --- | --- |
| Cloud computing | La aplicación y la base de datos se alojan en AWS, con la base de datos en una red privada. | No se compra ni mantiene hardware y la demostración se puede actualizar en cada sprint. Se debe cuidar el costo del servicio. |
| Documentos tributarios electrónicos | La entrega se respalda con una boleta electrónica integrada al sistema, como pide el cliente. | Exige trabajar con una API externa y proteger sus credenciales. Se hará en ambiente de pruebas. |
| Interoperabilidad en salud | Los CESFAM suelen usar fichas clínicas electrónicas (por ejemplo RAYEN) y estándares como HL7 FHIR para intercambiar datos. En esta versión no se integra con ellos, pero el RUT se usa como identificador único del paciente y las recetas se guardan en tablas propias. | Una integración futura sería más simple y no obligaría a rehacer el modelo de datos. |
| Seguridad desde el diseño (DevSecOps) | Se revisan las vulnerabilidades más comunes (OWASP Top 10) durante el desarrollo y se usa control de versiones con revisión de código entre los dos integrantes. | Los problemas de seguridad se detectan antes del despliegue y no al final. |
| Analítica de datos y reposición automatizada | El dashboard se actualiza con cada operación y los pedidos a CENABAST se generan a partir del stock mínimo y del consumo. | Permite anticipar quiebres de stock y reduce la revisión manual del inventario. |

Como referencia real, sistemas como RAYEN están en uso en varios establecimientos de atención primaria del país y la dispensación se registra contra la receta del paciente. El sistema replica ese flujo de manera simplificada, sin integrarse a ellos.

## Priorización de necesidades TI

Para priorizar se usó MoSCoW (Must, Should, Could) evaluando tres criterios: el riesgo normativo si la función falla, el impacto en la operación diaria y la dependencia técnica de otras funciones. La columna Orden indica la secuencia de desarrollo, que no siempre coincide con la prioridad porque algunas funciones dependen de otras.

| **Orden** | **Necesidad** | **Prioridad** | **Justificación** |
| --- | --- | --- | --- |
| 1 | N-01 Seguridad, usuarios y roles | Must | Todas las demás funciones dependen de saber quién es el usuario y qué puede hacer. Un fallo expone datos de pacientes (O4). |
| 2 | N-02 Productos, categorías y ubicaciones | Must | Sin productos, categorías y ubicaciones no se puede registrar stock. Es la base del inventario. |
| 3 | N-03 Inventario por lote y vencimientos | Must | Es el núcleo del negocio: sin stock por lote no se puede dispensar ni evitar pérdidas por caducidad (O1). |
| 4 | N-04 Abastecimiento CENABAST | Should | Alimenta el inventario y automatiza la reposición, pero el stock inicial puede cargarse a mano, por eso no es imprescindible en la primera versión. |
| 5 | N-05 Dispensación y punto de venta | Must | Es la función principal para el usuario y la que aplica la gratuidad a pacientes GES/AUGE y crónicos (O2). Depende de N-01 a N-03. |
| 6 | N-06 Medicamentos controlados | Must | Tiene el mayor riesgo normativo y se apoya en la dispensación (O3). |
| 7 | N-08 Alertas de stock y vencimiento | Should | Evita desabastecimiento y pérdidas, pero requiere que el inventario ya funcione. |
| 8 | N-07 Carro Paro, unidosis y terceros | Should | Es un requisito del cliente que complementa la dispensación, con menor riesgo normativo que los controlados. |
| 9 | N-09 Dashboard en tiempo real | Should | El cliente lo incluye en el alcance, pero consume datos de los módulos anteriores. |
| 10 | N-10 Reportes e historiales | Could | El cliente lo describe como un plus para la vista de administrador y no detiene la operación. |

**Conclusión del capítulo.** La seguridad, el inventario, la dispensación y los controlados se construyen primero porque concentran el riesgo normativo y la dependencia técnica. Los reportes quedan al final porque se alimentan de los demás módulos.

# PLANIFICACIÓN DE LEVANTAMIENTO DE DATOS

El levantamiento se centra en dos cosas: el flujo logístico de las remesas y pedidos de CENABAST, y la gestión técnica que supervisa el Químico Farmacéutico, incluido el libro oficial de control de estupefacientes y psicotrópicos. Las técnicas elegidas, y su estado actual, son las siguientes:

| **Técnica** | **Fuente** | **Qué se obtiene** | **Estado** |
| --- | --- | --- | --- |
| Análisis documental | DS 466, DS 404 y DS 405 y orientaciones sanitarias del ISP. | Reglas que el sistema debe cumplir: recetas, controlados, libro de registro. | Realizado |
| Revisión de los requerimientos del cliente | Documento de alcance entregado por la Dirección de Carrera. | Módulos solicitados, roles y funciones del sistema. | Realizado |
| Entrevista con el área solicitante | Nataly Caamaño, Dirección de Carrera. | Confirmar alcance, prioridades y los supuestos del capítulo 6. | Planificada |
| Consulta a un Químico Farmacéutico o docente del área | Docente con experiencia en farmacia asistencial. | Cómo se hace en la práctica el libro de controlados, el retiro por terceros, los pedidos a CENABAST y la rotulación de unidosis. | Planificada |
| Revisión de formatos reales | Recetas, libro de controlados, orden de pedido y rótulos de unidosis. | Campos y formatos que deben reproducir las pantallas, la orden con plantilla y los rótulos. | Planificada |
| Validación en cada sprint | Revisión del avance con el cliente. | Correcciones tempranas sobre lo ya construido. | Durante el desarrollo |

**Justificación.** El análisis documental es indispensable porque el sistema debe seguir reglas legales, y la norma dice qué se debe registrar. Las entrevistas complementan lo anterior, porque la norma no explica cómo se trabaja en el día a día. Al no tener todavía acceso a una farmacia real, las consultas con el cliente y con un profesional del área son la forma de confirmar que lo documentado se parece a la práctica.

# ESPECIFICACIONES DE LAS NECESIDADES

Además de los módulos principales, el cliente especificó lo siguiente:

* **Disponibilidad de stock:** validación de stock en vitrina y bodega, alertas oportunas y control de expiración.
* **Módulo de reportes:** exportables a PDF y Excel, útiles para la vista de administrador.
* **Seguridad mínima:** autenticación y autorización robustas y validación de los archivos subidos.
* **Programas de salud:** verificación de canastas GES/AUGE y de pacientes crónicos para dispensar sin costo.
* **Control por insumo:** Carro Paro, carro de unidosis (carro tratamiento) y seguimiento de las entregas, por ejemplo, cuando retira un familiar, además de la rotulación de unidosis.
* **Medicamentos controlados:** libro digital, alertas por descuadre, firmas de autorización y perfiles restringidos por rol técnico.

Algunos puntos del alcance admiten más de una interpretación, por lo que se tomaron los siguientes supuestos de trabajo, a confirmar con el cliente en la entrevista:

* La integración con boleta electrónica se hará mediante la API de un proveedor, en ambiente de pruebas. El proveedor se define con el cliente.
* La orden con plantilla determinada se interpreta como la orden de pedido a CENABAST y el comprobante de entrega. La plantilla la entrega el cliente.
* La firma de autorización del Químico Farmacéutico se hace con su usuario y clave (autorización electrónica simple), no con firma electrónica avanzada.
* Los establecimientos se manejan como una entidad del sistema, para poder alertar el stock crítico por establecimiento. En la demostración se usan uno o dos establecimientos ficticios.
* En medicamentos de retención, el retiro por un tercero exige adjuntar un documento de respaldo.
* Toda la información cargada es ficticia.

**Técnica de priorización.** Los requerimientos se priorizaron con MoSCoW (punto 4.3), separando lo indispensable para cumplir la normativa y operar la farmacia de lo administrativo, como los reportes.

# HISTORIAS DE USUARIO

Las historias cubren los distintos perfiles del sistema y los procesos principales de la farmacia. Cada una tiene un rol, un objetivo y criterios de aceptación escritos en formato Dado / Cuando / Entonces, además de su prioridad y su relación con las necesidades (N) y los requerimientos (RF y RNF) del capítulo 8.

|  |  |
| --- | --- |
| **HU-01** – Gestionar usuarios, roles y vistas | |
| **Rol** | Administrador |
| **Historia** | Como Administrador quiero registrar, editar y desactivar usuarios con su RUT, nombre, teléfono y rol, para que cada persona acceda solo a las funciones y a la vista que le corresponden. |
| **Criterios de aceptación** | 1. Dado un usuario nuevo, cuando se guarda, entonces el sistema valida el formato del RUT y que no esté repetido.  2. Dado un usuario con rol Vendedor, cuando intenta entrar al módulo de controlados, entonces el sistema le niega el acceso y registra el intento.  3. Dado un usuario que no es Administrador, cuando inicia sesión, entonces ve solo las opciones de su rol y no la gestión de usuarios ni los reportes globales.  4. Dado un usuario desactivado, cuando intenta iniciar sesión, entonces no puede ingresar, pero su historial se conserva. |
| **Prioridad y trazabilidad** | Must. Necesidad N-01. RF-01, RF-02, RNF-01. |

|  |  |
| --- | --- |
| **HU-02** – Mantener productos, categorías y ubicaciones | |
| **Rol** | Administrador |
| **Historia** | Como Administrador quiero registrar los productos con su categoría y su código de barras, y definir las ubicaciones de vitrina y bodega, para que el inventario se ordene y se pueda consultar por categoría. |
| **Criterios de aceptación** | 1. Dado un producto nuevo, cuando se guarda, entonces exige nombre, categoría y código de barras, y no permite repetir el código.  2. Dada una categoría, cuando se consulta el stock, entonces el sistema muestra el total por categoría.  3. Dado un producto, cuando se asigna a vitrina o bodega, entonces su stock queda registrado por separado en cada ubicación. |
| **Prioridad y trazabilidad** | Must. Necesidad N-02. RF-03, RF-04. |

|  |  |
| --- | --- |
| **HU-03** – Controlar inventario por lote con FEFO | |
| **Rol** | Administrador (consulta también el Técnico en Farmacia) |
| **Historia** | Como Administrador quiero que el sistema controle el stock por lote y ofrezca primero el lote con vencimiento más cercano, para evitar pérdidas por caducidad. |
| **Criterios de aceptación** | 1. Dado un producto con varios lotes, cuando se dispensa, entonces el sistema propone el lote que vence primero.  2. Dado un lote vencido, cuando se intenta dispensar, entonces el sistema lo bloquea.  3. Dado un traspaso de bodega a vitrina, cuando se confirma, entonces descuenta en bodega y suma en vitrina, y valida que haya stock suficiente. |
| **Prioridad y trazabilidad** | Must. Necesidad N-03. RF-05. |

|  |  |
| --- | --- |
| **HU-04** – Registrar la recepción de una remesa de CENABAST | |
| **Rol** | Técnico en Farmacia |
| **Historia** | Como Técnico en Farmacia quiero ingresar los productos recibidos de CENABAST con su lote, vencimiento y cantidad, para que el stock quede registrado por lote y pueda compararse con el despacho. |
| **Criterios de aceptación** | 1. Dado un producto recibido, cuando falta el lote o la fecha de vencimiento, entonces el sistema no permite guardarlo.  2. Dado que la cantidad recibida es distinta a la despachada, cuando se confirma la recepción, entonces el sistema marca la diferencia y pide una observación.  3. Dada una recepción confirmada, entonces el stock de bodega aumenta y la remesa queda en el historial de adquisiciones. |
| **Prioridad y trazabilidad** | Should. Necesidad N-04. RF-06, RF-16. |

|  |  |
| --- | --- |
| **HU-05** – Generar pedidos automatizados e imprimir la orden | |
| **Rol** | Administrador |
| **Historia** | Como Administrador quiero que el sistema proponga pedidos a CENABAST según el stock mínimo y el consumo, y que permita imprimir la orden con la plantilla definida, para reponer a tiempo sin revisar el inventario producto por producto. |
| **Criterios de aceptación** | 1. Dado un producto bajo su stock mínimo, cuando se genera el pedido, entonces el sistema lo incluye con una cantidad sugerida que el Administrador puede modificar.  2. Dado un pedido confirmado, cuando se imprime, entonces la orden sale con la plantilla definida por el cliente e incluye establecimiento, fecha, productos y cantidades.  3. Dado un pedido emitido, entonces queda en el historial de adquisiciones con su estado. |
| **Prioridad y trazabilidad** | Should. Necesidad N-04. RF-07, RF-16. |

|  |  |
| --- | --- |
| **HU-06** – Recibir alertas de stock crítico y de vencimiento | |
| **Rol** | Administrador |
| **Historia** | Como Administrador quiero recibir alertas oportunas cuando un producto esté en stock crítico en un establecimiento o próximo a vencer, para actuar antes de que haya desabastecimiento o pérdida. |
| **Criterios de aceptación** | 1. Dado un producto cuyo stock en un establecimiento llega al mínimo definido, entonces se genera una alerta indicando el establecimiento.  2. Dado un lote que vence en 30 días o menos (plazo configurable), entonces se genera una alerta de vencimiento.  3. Dada una alerta atendida, cuando el Administrador la marca como resuelta, entonces deja de mostrarse pero queda en el historial. |
| **Prioridad y trazabilidad** | Should. Necesidad N-08. RF-08. |

|  |  |
| --- | --- |
| **HU-07** – Dispensar un medicamento en mostrador | |
| **Rol** | Técnico en Farmacia |
| **Historia** | Como Técnico en Farmacia quiero registrar la entrega de un medicamento validando la receta y el programa de salud del paciente, y emitir la boleta electrónica, para entregarlo sin costo solo a quien corresponde. |
| **Criterios de aceptación** | 1. Dado el RUT del paciente, cuando se busca, entonces el sistema muestra si pertenece a un programa GES/AUGE o crónico y qué cuota le queda.  2. Dado un medicamento de retención, cuando se intenta entregar, entonces el sistema no continúa hasta tener la autorización del Químico Farmacéutico (HU-08).  3. Dado que la cantidad supera la cuota, entonces el sistema avisa y exige una justificación para continuar.  4. Dado que el producto se puede ingresar por código de barras o por búsqueda manual, entonces el resultado es el mismo.  5. Dada una entrega confirmada, entonces se descuenta el stock y se emite la boleta electrónica, con valor $0 cuando aplica la gratuidad. |
| **Prioridad y trazabilidad** | Must. Necesidad N-05. RF-09, RF-10, RF-11, RNF-04, RNF-06. |

|  |  |
| --- | --- |
| **HU-08** – Autorizar la salida de medicamentos controlados | |
| **Rol** | Químico Farmacéutico |
| **Historia** | Como Químico Farmacéutico quiero autorizar con mi usuario cada salida de estupefacientes y psicotrópicos y recibir alertas por descuadres, para que el movimiento quede registrado de forma verificable en el libro oficial digital. |
| **Criterios de aceptación** | 1. Dada la dispensación de un controlado, cuando el Técnico la registra, entonces queda pendiente hasta que el Químico Farmacéutico la autorice.  2. Dada una autorización, entonces se guardan fecha, hora, paciente, receta, lote y cantidad, y el registro no puede editarse ni eliminarse; una corrección se hace con un movimiento nuevo.  3. Dado que el saldo del libro no coincide con el stock registrado, entonces el sistema envía una alerta al Químico Farmacéutico. |
| **Prioridad y trazabilidad** | Must. Necesidad N-06. RF-12, RNF-02, RNF-09. |

|  |  |
| --- | --- |
| **HU-09** – Registrar la entrega a un tercero | |
| **Rol** | Técnico en Farmacia |
| **Historia** | Como Técnico en Farmacia quiero registrar los datos de quien retira el medicamento en nombre del paciente (por ejemplo padre o familiar), para dejar constancia de quién lo recibió. |
| **Criterios de aceptación** | 1. Dado un retiro por un tercero, cuando se confirma la entrega, entonces el sistema exige RUT, nombre y relación con el paciente.  2. Dado un medicamento de retención, cuando se registra el retiro, entonces el sistema pide adjuntar el documento de respaldo (PDF o PNG, máximo 5 MB).  3. Dada una entrega a tercero, entonces sus datos quedan asociados a la dispensación y se pueden consultar en el historial. |
| **Prioridad y trazabilidad** | Should. Necesidad N-07. RF-13, RNF-03. |

|  |  |
| --- | --- |
| **HU-10** – Gestionar el Carro Paro y las unidosis | |
| **Rol** | Técnico en Farmacia |
| **Historia** | Como Técnico en Farmacia quiero llevar el control de los insumos del Carro Paro y del carro de unidosis, incluida la rotulación, para reponer a tiempo y no usar insumos vencidos. |
| **Criterios de aceptación** | 1. Dado el listado de insumos del Carro Paro con su cantidad mínima y vencimiento, cuando un insumo vence o baja del mínimo, entonces el sistema genera una alerta.  2. Dada la preparación de una unidosis, cuando se confirma, entonces se descuenta del stock y se genera un rótulo imprimible con nombre, concentración, lote, vencimiento y fecha de preparación.  3. Dada una reposición o preparación, entonces queda registrada con el usuario y la fecha. |
| **Prioridad y trazabilidad** | Should. Necesidad N-07. RF-14. |

|  |  |
| --- | --- |
| **HU-11** – Ver el dashboard con indicadores en tiempo real | |
| **Rol** | Administrador |
| **Historia** | Como Administrador quiero ver en un dashboard los indicadores de la farmacia al momento, para tomar decisiones sin esperar un informe. |
| **Criterios de aceptación** | 1. Dado el dashboard, entonces muestra el stock por categoría, los indicadores por producto y categoría, las recetas atendidas, los productos más solicitados y los quiebres de stock.  2. Dada una entrega o recepción recién confirmada, entonces el dashboard refleja el cambio en no más de un minuto.  3. Dado un usuario que no es Administrador, cuando entra al sistema, entonces no ve los indicadores globales. |
| **Prioridad y trazabilidad** | Should. Necesidad N-09. RF-15, RNF-04. |

|  |  |
| --- | --- |
| **HU-12** – Consultar historiales y exportar reportes | |
| **Rol** | Administrador |
| **Historia** | Como Administrador quiero consultar el historial de entregas y de adquisiciones y exportarlo, para respaldar la gestión administrativa. |
| **Criterios de aceptación** | 1. Dado el historial, cuando se filtra por fecha, producto, usuario o tipo de movimiento, entonces se muestran solo los registros que cumplen el filtro.  2. Dado un listado filtrado, cuando se exporta, entonces se genera un PDF o un Excel con los mismos filtros.  3. Dado el historial de adquisiciones, entonces muestra las remesas recibidas y los pedidos emitidos. |
| **Prioridad y trazabilidad** | Could. Necesidad N-10. RF-16. |

**Adaptación al negocio y a los usuarios.** Las historias reflejan lo propio de una farmacia de CESFAM: la entrega gratuita según programa y cuota, la diferencia entre receta estándar y de retención, el abastecimiento desde CENABAST, la autorización del Químico Farmacéutico para controlados, el retiro por terceros y la rotulación de unidosis. Los usuarios directos son el Técnico en Farmacia (que necesita rapidez en el mostrador), el Químico Farmacéutico (que supervisa) y el Administrador (que gestiona). El paciente y quien retira en su nombre son usuarios indirectos: reciben la boleta y quedan registrados en la entrega.

**Conclusión del capítulo.** Las doce historias cubren los procesos del negocio y sus criterios de aceptación permiten comprobar cuándo cada función está terminada, lo que reduce las diferencias de interpretación entre el equipo y el cliente.

# CLASIFICACIÓN DE REQUERIMIENTOS

Un requerimiento funcional describe lo que el sistema hace (una operación o una regla del negocio). Un requerimiento no funcional describe cómo debe comportarse (seguridad, rendimiento, usabilidad y otros atributos de calidad). Para los no funcionales se usan las características de ISO/IEC 25010. Laravel y AWS se tratan aparte, como restricciones técnicas, porque son decisiones de diseño y no atributos de calidad.

## Requerimientos funcionales

| **ID** | **Requerimiento** | **Descripción y ejemplo** | **Relevancia** |
| --- | --- | --- | --- |
| RF-01 | Gestión de usuarios y roles | Crear, editar y desactivar usuarios con RUT, nombre, teléfono y rol. Ejemplo: al crear un Técnico en Farmacia, el sistema le asigna solo los permisos de ese rol. | Base del control de acceso. |
| RF-02 | Inicio de sesión y vistas por rol | Autenticación con RUT y contraseña, bloqueo temporal tras varios intentos fallidos y vista de administrador distinta de la de los demás usuarios. | Protege los datos de pacientes. |
| RF-03 | Productos y categorías | Mantenedor de productos con categoría y código de barras. Ejemplo: el stock se consulta agrupado por categoría. | Ordena el inventario. |
| RF-04 | Ubicaciones vitrina y bodega | Mantenedor de ubicaciones y validación de stock en cada una. Ejemplo: no se puede traspasar a vitrina más de lo que hay en bodega. | Evita descuadres entre ubicaciones. |
| RF-05 | Inventario por lote (FEFO) | Stock por lote con vencimiento, bloqueo de lotes vencidos y salida del lote que vence primero. | Evita pérdidas por caducidad. |
| RF-06 | Recepción de remesas | Registro de productos recibidos de CENABAST con lote, vencimiento y cantidad, comparados con el despacho. | Carga el inventario con trazabilidad. |
| RF-07 | Pedidos automatizados y orden imprimible | Propuesta de pedido según stock mínimo y consumo, e impresión de la orden con la plantilla definida. | Agiliza la reposición. |
| RF-08 | Alertas de stock y vencimiento | Una tarea programada de Laravel revisa cada día el stock mínimo por establecimiento y la fecha de vencimiento, y crea avisos. | Permite actuar antes del quiebre o la pérdida. |
| RF-09 | Dispensación en punto de venta | Registro de la entrega con lectura de código de barras y validación de receta estándar o de retención. | Es la función principal para el usuario. |
| RF-10 | Validación de programa y cuota | Consulta el RUT en la tabla de programas GES/AUGE y crónicos y, si hay cuota disponible, aplica el 100 % de descuento en el punto de venta. | Asegura la entrega gratuita solo a quien corresponde. |
| RF-11 | Boleta electrónica | Emisión de la boleta electrónica al confirmar la entrega, mediante integración con la API de un proveedor. | Respalda cada entrega y es parte del alcance del cliente. |
| RF-12 | Libro digital de controlados | Cada salida de controlados queda pendiente hasta la autorización del Químico Farmacéutico y se guarda en un registro que no se puede editar. Alerta si el saldo no coincide. | Cumple el control legal de estupefacientes y psicotrópicos. |
| RF-13 | Entrega a terceros | Registro de RUT, nombre y relación de quien retira, con documento adjunto cuando corresponde. | Deja constancia de quién recibió el medicamento. |
| RF-14 | Carro Paro y unidosis | Control de insumos con cantidad mínima y vencimiento, y generación de rótulos de unidosis. | Evita usar insumos vencidos en una emergencia. |
| RF-15 | Dashboard en tiempo real | Muestra stock por categoría, indicadores por producto y categoría, recetas atendidas, productos más solicitados y quiebres. | Apoya la toma de decisiones. |
| RF-16 | Historiales y reportes exportables | Historial filtrable de entregas y adquisiciones, exportable a PDF y a Excel. | Apoya la gestión y la auditoría. |

## Requerimientos no funcionales

| **ID** | **Atributo (ISO/IEC 25010)** | **Requerimiento** | **Relevancia** |
| --- | --- | --- | --- |
| RNF-01 | Seguridad (confidencialidad) | Acceso según rol, contraseñas almacenadas con hash, datos sensibles cifrados, registro de los accesos y comunicación por HTTPS. | Los datos de pacientes y de recetas son sensibles. |
| RNF-02 | Seguridad (integridad y no repudio) | Los registros del libro de controlados no se pueden editar ni borrar, y cada uno guarda usuario, fecha y hora. | Permite demostrar quién hizo qué y cuándo. |
| RNF-03 | Seguridad (archivos) | Los archivos subidos se validan por tipo MIME y solo se aceptan application/pdf e image/png, con máximo de 5 MB. Se bloquean .exe, .php y .js. | Evita que se cargue código malicioso al servidor. |
| RNF-04 | Eficiencia de desempeño | El 95 % de las operaciones de mostrador responde en menos de 3 segundos con hasta 20 usuarios conectados, y el dashboard refleja los cambios en no más de un minuto. | El mostrador no puede quedar esperando al sistema. |
| RNF-05 | Fiabilidad | Respaldo automático diario de la base de datos y disponibilidad del sistema durante el horario de uso académico. | Una pérdida de datos afecta el seguimiento de los pacientes. |
| RNF-06 | Usabilidad | Una dispensación debe poder completarse en no más de cinco pasos y la interfaz debe verse bien en computador y tablet. | Reduce errores y tiempo de atención. |
| RNF-07 | Mantenibilidad | Código ordenado según MVC, con control de versiones en Git y documentación básica. | Permite que otro equipo continúe el proyecto. |
| RNF-08 | Compatibilidad | Funciona en las versiones actuales de Chrome, Edge y Firefox. | Los equipos de la institución pueden usar distintos navegadores. |
| RNF-09 | Conformidad normativa | Los flujos de controlados siguen los DS 404 y 405 y las exigencias del ISP, y se validan con un Químico Farmacéutico. | El cliente pide un estricto cumplimiento normativo. |

**Restricciones técnicas.** El sistema se desarrolla en Laravel (PHP) con base de datos relacional, y se aloja en AWS con la base de datos en una red privada. No son requerimientos de calidad, pero limitan el diseño.

## Relación con las necesidades del negocio

La siguiente matriz de trazabilidad relaciona cada necesidad con sus historias de usuario, sus requerimientos y el objetivo del proyecto al que responde (objetivos del capítulo 3):

| **Necesidad** | **Historias** | **Requerimientos** | **Objetivo del proyecto** |
| --- | --- | --- | --- |
| N-01 Seguridad, usuarios y roles | HU-01 | RF-01, RF-02, RNF-01, RNF-03 | O4 Proteger la información |
| N-02 Productos, categorías y ubicaciones | HU-02 | RF-03, RF-04 | O1 Controlar el inventario |
| N-03 Inventario por lote y vencimientos | HU-03 | RF-05, RNF-04 | O1 Evitar pérdidas por caducidad |
| N-04 Abastecimiento CENABAST | HU-04, HU-05 | RF-06, RF-07, RF-16 | O1 Evitar desabastecimiento |
| N-05 Dispensación y punto de venta | HU-07 | RF-09, RF-10, RF-11, RNF-04, RNF-06 | O2 Optimizar la entrega gratuita |
| N-06 Medicamentos controlados | HU-08 | RF-12, RNF-02, RNF-09 | O3 Cumplimiento normativo |
| N-07 Carro Paro, unidosis y terceros | HU-09, HU-10 | RF-13, RF-14, RNF-03 | O2 y O3 Entrega correcta y trazabilidad |
| N-08 Alertas de stock y vencimiento | HU-06 | RF-08 | O1 Evitar quiebres y pérdidas |
| N-09 Dashboard en tiempo real | HU-11 | RF-15, RNF-04 | O4 Datos para la gestión |
| N-10 Reportes e historiales | HU-12 | RF-16 | O4 Respaldo administrativo |

Los requerimientos de respaldo, mantenibilidad y compatibilidad (RNF-05, 07 y 08) apoyan a todas las necesidades y por eso no se asocian a una sola.

**Conclusión del capítulo.** Separar los requerimientos funcionales de los no funcionales, y relacionarlos con las necesidades y objetivos, deja claro qué debe hacer el sistema y con qué nivel de calidad. La matriz permite comprobar que cada requerimiento responde a una necesidad real.

# SELECCIÓN DE METODOLOGÍAS TI

## Metodología seleccionada

Se trabajará con **Scrum adaptado a un equipo de dos personas**. Las historias de usuario forman el backlog y se desarrollan en sprints de dos semanas, ajustables al calendario de la asignatura. La contraparte de la Dirección de Carrera actúa como Product Owner, es decir, quien valida lo construido, y los dos integrantes desarrollan y se turnan en el rol de Scrum Master. Se usan reuniones de planificación al inicio y una revisión con el cliente al cierre de cada sprint, con despliegue en el entorno de demostración de AWS.

Como marco de procesos se toma ISO/IEC 12207, que ordena el ciclo de vida del software (requisitos, diseño, construcción, pruebas y mantenimiento). La calidad del producto se evalúa con ISO/IEC 25010, en particular los atributos de seguridad, eficiencia de desempeño, usabilidad y mantenibilidad definidos en los requerimientos no funcionales.

## Comparación con alternativas

Se compararon cuatro metodologías según criterios que dependen de las características del proyecto:

| **Criterio** | **Scrum** | **Kanban** | **Cascada** | **XP** |
| --- | --- | --- | --- | --- |
| Permite ajustar requisitos a medida que se aclaran | Alto | Alto | Bajo | Alto |
| Entregas parciales para validar con el cliente | Alto, al final de cada sprint | Medio, sin fechas fijas | Bajo, se entrega al final | Alto |
| Adecuada para un equipo de dos personas | Alto, con roles adaptados | Alto | Medio | Medio, exige programación en pareja y pruebas muy intensivas |
| Planificación con plazos académicos | Alto, sprints con alcance definido | Bajo, flujo continuo | Medio | Medio |
| Documentación y trazabilidad para la normativa | Medio, se refuerza con el backlog y la matriz | Bajo | Alto | Bajo |

Cascada habría exigido tener todos los requisitos cerrados desde el inicio, y aquí aún hay puntos por confirmar con el cliente y con un profesional del área. Además, un error de interpretación de la norma se descubriría tarde. Kanban sirve para un flujo continuo de tareas, pero no ayuda a planificar entregas en plazos fijos como los de la asignatura. XP tiene buenas prácticas, como las pruebas frecuentes y el control de versiones, que se incorporan al trabajo, pero el marco completo exige más disciplina y tiempo del que dispone un equipo de dos. Scrum es el que mejor equilibra estos criterios; su punto débil es la documentación, que se compensa con el backlog y la matriz de trazabilidad.

## Adecuación al proyecto y al cliente

La Dirección de Carrera necesita ver una demostración funcional temprana, y Scrum permite mostrar avances reales desde los primeros sprints. Como la problemática depende de normas sanitarias que se deben interpretar con cuidado, las revisiones al final de cada sprint permiten detectar y corregir desviaciones antes de que se extiendan a otros módulos. El orden de trabajo sigue la priorización del capítulo 4:

| **Sprint** | **Alcance referencial** | **Historias** |
| --- | --- | --- |
| Sprint 1 | Base de datos, inicio de sesión, usuarios, roles y vistas | HU-01 |
| Sprint 2 | Productos, categorías, ubicaciones e inventario por lote (FEFO) | HU-02, HU-03 |
| Sprint 3 | Recepción de remesas, pedidos y orden imprimible | HU-04, HU-05 |
| Sprint 4 | Dispensación, validación de programas y boleta electrónica | HU-07 |
| Sprint 5 | Controlados, entrega a terceros, Carro Paro y unidosis | HU-08, HU-09, HU-10 |
| Sprint 6 | Alertas, dashboard, reportes, pruebas finales y ajustes | HU-06, HU-11, HU-12 |

**Conclusión del capítulo.** Scrum adaptado, apoyado en ISO/IEC 12207 y 25010, responde al tamaño del equipo, a los plazos de la asignatura y a la necesidad del cliente de validar el avance de forma continua.

# ANÁLISIS DE SEGURIDAD TI

El sistema es una simulación, pero sus procesos manejan el mismo tipo de información que una farmacia real: datos de pacientes, recetas y medicamentos controlados. El cliente pide autenticación y autorización robustas, validación de archivos, control de acceso por roles, encriptación de datos sensibles y trazabilidad de accesos. Por eso la seguridad se trata como parte del diseño. Se toman como referencia ISO/IEC 27034 (seguridad en aplicaciones) y el OWASP Top 10 como lista de verificación durante el desarrollo.

## Identificación de necesidades de seguridad TI

A partir de los riesgos más probables para el sistema se definieron las medidas de seguridad:

| **Amenaza** | **Impacto** | **Control principal** |
| --- | --- | --- |
| Acceso indebido a cuentas por contraseñas débiles o robadas | Alto | Hash de contraseñas, bloqueo por intentos fallidos y sesiones con expiración (10.1.1). |
| Alteración o eliminación de registros del libro de controlados | Alto | Registros que solo se agregan y auditoría de accesos (10.1.3). |
| Filtración de datos de pacientes | Alto | Cifrado, acceso por rol y uso de datos ficticios (10.1.2). |
| Inyección SQL, XSS, carga de archivos maliciosos o filtración de credenciales de la boleta electrónica | Medio a alto | ORM, escape de salida, protección CSRF, validación de archivos y credenciales fuera del código (10.1.4). |
| Pérdida de información por falla u error | Medio | Respaldos automáticos (10.1.5). |
| Base de datos expuesta a Internet | Alto | Red privada y reglas de acceso (10.1.6). |

Cada medida se explica a continuación junto con su importancia para el negocio y su impacto ético y profesional. En lo legal se consideran la Ley 21.459 sobre delitos informáticos, las leyes 19.628 y 21.719 sobre datos personales (esta última con entrada en vigor prevista para fines de 2026), la Ley 20.584 sobre derechos y deberes de los pacientes y los decretos 404 y 405 sobre estupefacientes y psicotrópicos. La Ley 21.663 Marco de Ciberseguridad se toma como referencia de buenas prácticas, ya que está dirigida a servicios esenciales y no necesariamente a este proyecto.

### Autenticación y autorización

**Medida.** Cada usuario tiene su propia cuenta y un rol con permisos mínimos (Administrador, Vendedor, Técnico en Farmacia y Químico Farmacéutico). Las contraseñas se guardan con hash (Argon2 o bcrypt, que Laravel incluye), las cuentas se bloquean temporalmente tras varios intentos fallidos y las sesiones expiran por inactividad.

**Importancia para el negocio.** Una farmacia debe saber quién entregó cada medicamento. Sin cuentas individuales y permisos acotados no se podrían atribuir las acciones ni proteger los medicamentos controlados.

**Impacto ético y profesional.** Aplicar el mínimo privilegio evita que alguien vea o haga más de lo que su función requiere. Además, ayuda a prevenir accesos no autorizados y suplantación de identidad, conductas que sanciona la Ley 21.459.

### Protección de datos

**Medida.** Toda la comunicación se hace por HTTPS (TLS). Los datos sensibles y las credenciales se almacenan cifrados o con hash según corresponda, y los datos de salud solo son visibles para los roles que los necesitan. Durante el desarrollo y la demostración se usan datos ficticios.

**Importancia para el negocio.** Los datos de salud son datos personales sensibles. Aunque el sistema sea formativo, tiene que enseñar el manejo correcto de esa información.

**Impacto ético y profesional.** Se respeta la confidencialidad que exigen la Ley 19.628, la Ley 21.719 y la Ley 20.584. Usar datos ficticios evita exponer a personas reales y, como desarrolladores, nos obliga a no copiar información real de pacientes al entorno de pruebas.

### Auditoría y trazabilidad

**Medida.** Se registra cada inicio de sesión, cambio de datos y movimiento de stock con el usuario, la fecha y la hora. Los movimientos del libro de controlados se guardan sin posibilidad de editarlos o borrarlos; una corrección se hace agregando un movimiento nuevo.

**Importancia para el negocio.** Permite revisar qué ocurrió ante un descuadre de stock o una consulta de la autoridad sanitaria, y es la base del control de controlados que piden los decretos 404 y 405 y el ISP.

**Impacto ético y profesional.** Fomenta la responsabilidad de cada usuario por sus acciones y la transparencia. Con un registro que no se puede alterar es más difícil ocultar un desvío de medicamentos.

### Seguridad de la aplicación y de archivos

**Medida.** Se usa el ORM de Laravel (Eloquent) con consultas parametrizadas contra inyección SQL, el escape automático de Blade contra XSS y los tokens CSRF en los formularios. Los archivos subidos se validan por tipo MIME (solo PDF y PNG, máximo 5 MB) y se guardan fuera de la carpeta pública. Las credenciales de la API de boleta electrónica se guardan en variables de entorno y no en el código.

**Importancia para el negocio.** Evita que una falla común permita leer o modificar la base de datos o ejecutar código en el servidor, lo que dejaría sin efecto el resto de los controles.

**Impacto ético y profesional.** Entregar una aplicación sin las vulnerabilidades más conocidas es parte de la responsabilidad profesional de quien desarrolla, más aún en un sistema que enseña a trabajar con información de salud.

### Respaldo y recuperación

**Medida.** Respaldo automático diario de la base de datos y prueba periódica de restauración, con la información de pacientes, cuotas y libro de controlados.

**Importancia para el negocio.** Si se pierde el historial de entregas o las cuotas, se interrumpe el seguimiento de los pacientes y se pierde la evidencia de los controlados.

**Impacto ético y profesional.** La disponibilidad de la información es parte de la seguridad (Ley 21.663 como referencia). En un sistema real, perder datos de pacientes crónicos podría afectar la continuidad de sus tratamientos.

### Seguridad de red e infraestructura

**Medida.** La base de datos se ubica en una subred privada de la VPC de AWS, sin acceso desde Internet, y solo la aplicación puede conectarse a ella mediante grupos de seguridad. Solo se exponen los puertos necesarios.

**Importancia para el negocio.** Reduce la superficie de ataque y evita que la base de datos sea un objetivo directo.

**Impacto ético y profesional.** Configurar bien la infraestructura es parte del deber de cuidado sobre la información que se administra, incluso cuando se trata de un entorno educativo.

**Conclusión del capítulo.** Las medidas definidas responden a los riesgos más probables y cada una se relaciona con una obligación legal o profesional. Quedan por definir, en la etapa de diseño, los detalles técnicos de configuración y la revisión final contra la lista del OWASP Top 10.

# CONCLUSIÓN GENERAL

El análisis realizado define con claridad qué necesita la Dirección de Carrera: una plataforma que permita simular y gestionar una farmacia asistencial de CESFAM con las reglas reales de abastecimiento, inventario, dispensación y control de medicamentos. Se identificaron diez necesidades TI, se priorizaron con MoSCoW y se tradujeron en doce historias de usuario, dieciséis requerimientos funcionales y nueve no funcionales, todos relacionados con los objetivos del proyecto mediante una matriz de trazabilidad.

La metodología elegida, Scrum adaptado a un equipo de dos, permite entregar avances por etapas y corregir interpretaciones de la normativa a tiempo. En seguridad, las medidas propuestas protegen la información y hacen que las acciones queden registradas, y su justificación considera tanto la normativa vigente como la responsabilidad profesional del equipo.

Los siguientes pasos son confirmar con el cliente los supuestos del capítulo 6, realizar la consulta a un profesional del área y comenzar el primer sprint con la base de datos, el inicio de sesión y la gestión de usuarios.

# REFERENCIAS

* Decreto Supremo N° 466. (1984). *Reglamento de farmacias, droguerías, almacenes farmacéuticos, botiquines y depósitos autorizados*. Ministerio de Salud de Chile.
* Decreto Supremo N° 404. (1983). *Reglamento de estupefacientes*, y Decreto Supremo N° 405. (1983). *Reglamento de productos psicotrópicos*. Ministerio de Salud de Chile.
* Ley 19.628. (1999). *Sobre protección de la vida privada*, y Ley 21.719. (2024). *Que regula la protección y el tratamiento de los datos personales*. Congreso Nacional de Chile.
* Ley 20.584. (2012). *Regula los derechos y deberes que tienen las personas en relación con acciones vinculadas a su atención en salud*. Congreso Nacional de Chile.
* Ley 21.459. (2022). *Establece normas sobre delitos informáticos*, y Ley 21.663. (2024). *Marco de ciberseguridad*. Congreso Nacional de Chile.
* ISO/IEC. (2017). *ISO/IEC 12207: Procesos del ciclo de vida del software*, ISO/IEC. (2023). *ISO/IEC 25010: Modelo de calidad del producto*, e ISO/IEC. (2011). *ISO/IEC 27034: Seguridad en aplicaciones*. International Organization for Standardization.
* OWASP Foundation. (2021). *OWASP Top 10: Los diez riesgos más críticos de seguridad en aplicaciones web*.
* Schwaber, K., & Sutherland, J. (2020). *La Guía de Scrum: Las reglas del juego*. Scrum.org.
## Extracción de MarkItDown — Evaluación N.º 2
Evaluación N°2
SISTEMA DE FARMACIA ASISTENCIAL CESFAM
Análisis de necesidades, requerimientos, metodología y seguridad
NOMBRES:
- MÁXIMO AGUSTO ALDEA GARRIDO.
- GABRIEL IGNACIO MARTEL CARCAMO.
CARRERA: INGENIERIA EN CIBERSEGURIDAD.
ASIGNATURA: PROYECTO INTEGRADO.
DOCENTE: ROBERTO ALEXIS ALVEAL ORTEGA
FECHA: 13 OCTUBRE 2026.

Índice
1. INTRODUCCIÓN .......................................................................................................................................... 4
2. RESUMEN EJECUTIVO ............................................................................................................................... 5
3. PLANIFICACIÓN DEL PROYECTO ........................................................................................................... 6
3.1 Metodología del proyecto ................................................................................................................... 6
3.2 Actividades y fases del proyecto ........................................................................................................ 8
3.3 Dependencias y prioridades del cronograma ...................................................................................... 8
4. ARQUITECTURA DE LA SOLUCIÓN ...................................................................................................... 10
4.1 Modelo 4 + 1 ..................................................................................................................................... 10
4.1.1 Vista lógica (4+1) – Modelo de dominio alineado al MER: ............................................................ 10
4.1.2 Vista de desarrollo (4+1) – Capas del código Laravel (MVC) ........................................................ 14
4.1.3 Vista de procesos (4+1) ................................................................................................................... 15
4.1.4 Vista física (4+1) .............................................................................................................................. 19
4.1.5 Vista de escenarios (4+1) ................................................................................................................. 20
4.2 Tecnologías y herramientas de infraestructura ................................................................................. 24
4.2.1 Tecnologías y herramientas por capa: ............................................................................................. 24
4.2.2 Estrategia de pruebas: ...................................................................................................................... 25
4.2.3 Herramientas automatizadas y manuales: ........................................................................................ 26
5. DISEÑO Y PROTOTIPADO ........................................................................................................................ 28
5.1 Prototipos interactivos ...................................................................................................................... 28
5.1.1 Mapa de navegación del prototipo: .................................................................................................. 29
5.1.2 Flujo del mostrador del prototipo: ................................................................................................... 30
5.2 Consistencia visual y adaptabilidad .................................................................................................. 31
5.3 Evaluación heurística y mejoras realizadas ...................................................................................... 32
6. DISEÑO DE LA BASE DE DATOS ............................................................................................................ 33

6.1 Entidades y relaciones ...................................................................................................................... 33
6.1.1 Usuarios, roles y auditoría ............................................................................................................... 33
6.1.2 Catálogo, inventario y abastecimiento ............................................................................................. 34
6.1.3 Pacientes, dispensación y libro de controlados ................................................................................ 35
6.2 Integridad referencial y claves .......................................................................................................... 37
6.3 Bases de datos estructuradas y no estructuradas ............................................................................... 39
7. SEGURIDAD ............................................................................................................................................... 41
7.1 Autenticación y autorización ............................................................................................................ 41
7.2 Roles y perfiles ................................................................................................................................. 42
7.3 Amenazas y medidas de mitigación ................................................................................................. 44
7.4 Estándares de codificación segura .................................................................................................... 45
8. PLAN DE PRUEBAS................................................................................................................................... 47
8.1 Pruebas unitarias ............................................................................................................................... 50
8.2 Pruebas integrales ............................................................................................................................. 51
8.3 Pruebas de rendimiento ..................................................................................................................... 51
8.4 Herramientas automatizadas y manuales .......................................................................................... 51
8.5 Resultados de las pruebas ................................................................................................................. 52
9. CONCLUSIONES ........................................................................................................................................ 54
10. REFERENCIAS ......................................................................................................................................... 55
11. ANEXOS .................................................................................................................................................... 56
11.1 Prototipos .......................................................................................................................................... 56
11.2 Cronograma ...................................................................................................................................... 80

1. INTRODUCCIÓN
El presente informe documenta el diseño de arquitectura y de software del Sistema de Farmacia Asistencial
CESFAM, una aplicación web para gestionar el inventario por lotes (bodega y vitrina), la dispensación en
mostrador con canastas GES y pacientes crónicos, la recepción de remesas de la Central de Abastecimiento, el
libro oficial digital de medicamentos controlados y la auditoría de operaciones. El proyecto se desarrolla en la
asignatura Proyecto Integrado de Ingeniería en Ciberseguridad y emula, con datos ficticios, las exigencias de
un Centro de Salud Familiar de la red pública.
Objetivo general: diseñar una solución segura, trazable y escalable para la farmacia asistencial de un
CESFAM.
Objetivos específicos: modelar la arquitectura con el modelo 4+1; diseñar y validar prototipos con
retroalimentación; definir el modelo de datos, las políticas de seguridad y las pruebas.
El informe sigue el orden del ciclo de diseño. El capítulo 3 presenta la planificación hasta la entrega del
1 de diciembre de 2026. El capítulo 4 describe la arquitectura con el modelo 4+1 y las tecnologías. El capítulo
5 trata el prototipo, la guía de estilo y la evaluación heurística. El capítulo 6 expone el modelo de datos, el
capítulo 7 las políticas de seguridad y el capítulo 8 el plan de pruebas.
Las capturas del prototipo y el cronograma completo están en los anexos (capítulo 11). Las historias de
usuario mantienen la numeración de la Evaluación N°1 (HU-01 a HU-12). Toda la información cargada en el
sistema es ficticia.

2. RESUMEN EJECUTIVO
Este informe presenta el diseño del Sistema de Farmacia Asistencial CESFAM, una aplicación web que
simula la operación de una farmacia de un Centro de Salud Familiar: inventario por lote con FEFO,
dispensación en mostrador con cuotas por programa, recepción de remesas, libro digital de medicamentos
controlados y auditoría. El trabajo se planificó con Scrum adaptado a un equipo de dos personas, en un Sprint
0 de diseño y seis sprints de una semana, con entrega final el 1 de diciembre de 2026.
La arquitectura se describe con el modelo 4+1 y se despliega en Amazon Web Services: servidor de aplicación
Laravel en EC2, base de datos MySQL en RDS dentro de una subred privada, documentos en S3 privado y
cifrado en reposo con KMS. Se desarrolló un prototipo interactivo en Figma con cuatro perfiles (Administrador,
Vendedor, Técnico en Farmacia y Químico Farmacéutico), una guía de estilo responsive y un modelo entidad-
relación con integridad referencial. La seguridad incluye políticas de autenticación y autorización por rol con
mínimo privilegio, identificación de amenazas con el OWASP Top 10 y estándares de codificación segura. El
plan de pruebas combina pruebas unitarias, integrales, de rendimiento y de seguridad, con herramientas
automatizadas y manuales.

3. PLANIFICACIÓN DEL PROYECTO
3.1 Metodología del proyecto
Se mantiene Scrum adaptado a un equipo de dos personas, con ISO/IEC 12207 como marco del
ciclo de vida e ISO/IEC 25010 para la calidad del producto, tal como se justificó en la Evaluación N°1. La
contraparte de la Dirección de Carrera actúa como Product Owner y los dos integrantes desarrollan y se turnan
el rol de Scrum Master.
Al fijar la fecha de entrega (1 de diciembre de 2026) se ajustó una decisión de la Evaluación N°1: los sprints
pasan de dos semanas a una semana, manteniendo los seis sprints y agregando un Sprint 0 de diseño. Cada
sprint tiene el mismo ciclo: desarrollo, pruebas unitarias e integrales, revisión con el cliente con despliegue en
AWS y retrospectiva con planificación del siguiente sprint.
Supuestos de planificación. Las duraciones están en días hábiles (lunes a viernes), descontando el feriado del
12 de octubre (Encuentro de Dos Mundos, a verificar con el calendario académico). Las dependencias son
lógicas, de fin a inicio. Cada tarea tiene un responsable líder (Máximo, Gabriel o Ambos) y no se nivelaron
recursos, por lo que las tareas del Sprint 0 se traslapan entre los dos integrantes. La prioridad MoSCoW
proviene de la Evaluación N°1. El cronograma no tiene holgura: ante atrasos se recorta primero el alcance
Could (HU-12, reportes).

Tabla 1. Historias de usuario: prioridad y sprint
| HU  Historia                               | Prioridad  | Sprint  |
| ------------------------------------------ | ---------- | ------- |
| HU-01  Gestionar usuarios, roles y vistas  | Must       | S1      |
HU-02  Mantener productos, categorías y ubicaciones  Must  S2
| HU-03  Controlar inventario por lote (FEFO)       | Must    | S2  |
| ------------------------------------------------- | ------- | --- |
| HU-04  Registrar recepción de remesa CENABAST     | Should  | S3  |
| HU-05  Generar pedidos e imprimir la orden        | Should  | S3  |
| HU-07  Dispensar en mostrador y emitir boleta     | Must    | S4  |
| HU-09  Registrar entrega a tercero                | Should  | S4  |
| HU-08  Autorizar salida de controlados            | Must    | S5  |
| HU-10  Gestionar Carro Paro y unidosis            | Should  | S5  |
| HU-06  Recibir alertas de stock y vencimiento     | Should  | S6  |
| HU-11  Ver dashboard en tiempo real               | Should  | S6  |
| HU-12  Consultar historiales y exportar reportes  | Could   | S6  |

3.2 Actividades y fases del proyecto
El proyecto se organiza en tres fases alineadas con ISO/IEC 12207. La Fase 1, Planificación y diseño (Sprint
0), comienza el 5 de octubre de 2026 y reúne la selección de tecnologías, las vistas 4+1, el modelo de datos,
las políticas de seguridad, el plan de pruebas, la guía de estilo y el prototipo, junto con su evaluación heurística
y la revisión con el cliente finalizando el 20 de octubre de 2026. La Fase 2, Construcción (Sprints 1 a 6),
desarrolla las historias de usuario en el orden de la Tabla 1; en cada sprint, el desarrollo ocupa tres días hábiles,
seguidos de un día de pruebas, un día de revisión con el cliente y despliegue en AWS, y un día de retrospectiva
y planificación. La Fase 3, Informe Eva 2, cierre y entrega, se ejecuta en paralelo desde el 22 de octubre e
incluye las pruebas finales de rendimiento y seguridad, la revisión final contra los criterios de evaluación y el
hito de entrega del 1 de diciembre.
El cronograma completo, con responsables, prioridades, predecesoras y duraciones en días hábiles, se
encuentra en el anexo 11.2 Carta Gantt.
3.3 Dependencias y prioridades del cronograma
Las dependencias entre actividades son de fin a inicio y están registradas en la columna "Predecesoras"
de la carta Gantt (anexo 11.2). Cada sprint comienza después de la retrospectiva del anterior y, dentro de cada
sprint, el orden es: desarrollo, pruebas unitarias e integrales, revisión con cliente y despliegue, y retrospectiva.
El orden de los sprints responde a dependencias técnicas: sin usuarios y roles no hay control de acceso; sin
productos y stock por lote no se puede dispensar; los controlados se apoyan en la dispensación; y el dashboard
y los reportes consumen los datos de todos los módulos. La prioridad MoSCoW (Must, Should, Could)
proviene de la Evaluación N°1.

Tabla 2. Dependencias y prioridades por sprint
Sprint Alcance Predecesora Prioridad Motivo
S0 Diseño, prototipo y — Must Define arquitectura, datos y seguridad
configuración antes de construir
S1 HU-01 S0 Must Todo depende de saber quién es el
usuario y qué puede hacer
S2 HU-02, HU-03 S1 Must Sin productos y stock por lote no se
puede dispensar
S3 HU-04, HU-05 S2 Should Alimentan el inventario y automatizan
la reposición
S4 HU-07, HU-09 S3 Must / La dispensación necesita lotes y stock
Should
S5 HU-08, HU-10 S4 Must / Los controlados se apoyan en la
Should dispensación
S6 HU-06, HU-11, HU-12 S5 Should / Consumen datos de los módulos
Could anteriores
Cierre Pruebas finales, informe S6 Must Validan el sistema completo
y entrega
Ruta crítica. Toda la cadena S0 → S1 → S2 → S3 → S4 → S5 → S6 → pruebas finales → entrega,
porque cada sprint depende del anterior. Al no haber holgura, un atraso se mitiga recortando alcance: primero
HU-12 (Could), protegiendo siempre HU-08 (controlados), que es el mayor riesgo normativo.

4. ARQUITECTURA DE LA SOLUCIÓN
4.1 Modelo 4 + 1
El modelo 4+1 de Kruchten (1995) describe la arquitectura desde cuatro vistas (lógica, desarrollo,
procesos y física) integradas por una quinta de escenarios. Las cinco vistas describen el mismo sistema: una
aplicación web Laravel con patrón MVC, base de datos MySQL y almacenamiento de documentos en Amazon
Web Services, y comparten los mismos servicios, roles y componentes de infraestructura.
4.1.1 Vista lógica (4+1) – Modelo de dominio alineado al MER:
La vista lógica presenta el modelo de dominio alineado al modelo entidad-relación y a la capa de
servicios. Para facilitar su lectura se divide en tres diagramas de clases: catálogo, inventario y abastecimiento;
pacientes, dispensación y libro de controlados; y servicios de negocio, alertas y seguridad.
Las decisiones principales son gestionar el stock por lote y ubicación (bodega o vitrina), calcular la
cuota por paciente, programa y producto, y mantener el libro de controlados como un registro de solo agregar,
que garantiza la integridad y el no repudio de sus registros: no se editan ni se borran, y cada uno guarda el
usuario, la fecha y la hora (RNF-02). Las correcciones se hacen con un movimiento nuevo que apunta al
original.

Vista lógica (1 de 3) – Catálogo, inventario y abastecimiento:
Este diagrama muestra las clases del catálogo y del control de stock. Un Producto pertenece a una
Categoria, se identifica por su código de barras, indica si es controlado y define un stock mínimo. Cada
producto tiene varios Lote, con número y fecha de vencimiento (operación estaVencido()). Las existencias se
representan en la clase Existencia, que asocia un lote con un Establecimiento y registra la cantidad en una
ubicación (BODEGA o VITRINA). Todo cambio de stock se registra en MovimientoStock (tipo, cantidad y
fecha y hora). En el abastecimiento, un Pedido se compone de uno o más PedidoDetalle, con cantidad sugerida
y pedida por producto, y una Remesa se compone de uno o más RemesaDetalle, donde se contrasta lo
despachado con lo recibido por lote y se deja una observación. Además, Unidosis representa las dosis
preparadas a partir de un lote, con su rótulo. La nota aclara que movimientos, remesas, pedidos y unidosis
guardan el usuario y el establecimiento que los registró, aunque esas líneas no se dibujan para evitar cruces.

Vista lógica (2 de 3) – Pacientes, dispensación y libro de controlados:
Este diagrama modela el proceso de dispensación. Un Paciente tiene varias Receta, de tipo ESTANDAR
o RETENCION, con prescriptor y fecha de vigencia, y varias CuotaPaciente, una por programa de salud
(ProgramaSalud) y producto, con cantidad mensual, cantidad usada y período; su operación disponible()
permite saber el saldo de la cuota. Una receta origina una o más Dispensacion, que registra fecha y hora, total
y estado (PENDIENTE_AUTORIZACION, CONFIRMADA o ANULADA). Cuando se excede la cuota,
guarda la justificación y la fecha de autorización del químico farmacéutico; el número de comprobante es
opcional. Si el retiro lo hace otra persona, sus datos se guardan en TerceroRetiro, con la relación y, de forma
opcional, la ruta del documento. Cada dispensación se compone de uno o más DispensacionDetalle, con
cantidad y valor unitario. Los productos controlados se registran en LibroControlado, que es de solo agregar:
sus registros no se editan ni se eliminan, y cada uno guarda la fecha y hora y, según el modelo de datos (sección
6.1.3), el químico farmacéutico responsable, lo que permite demostrar quién hizo qué y cuándo (RNF-02). Una
corrección es un movimiento nuevo de tipo CORRECCION que apunta al original mediante la relación
“corrige”. Cada detalle usa un lote, y cada registro del libro se asocia a un producto y un lote (ver inventario).

Vista lógica (3 de 3) – Servicios de negocio, alertas y seguridad
Este diagrama agrupa la capa de servicios y los elementos de seguridad. En el paquete de servicios de
negocio, DispensacionService valida la receta y la cuota y confirma la entrega; para ello usa InventarioService
(propone el lote según FEFO, traspasa de bodega a vitrina y descuenta el stock), ControladosService (autoriza
la salida con el químico farmacéutico y la registra en el libro) y BoletaElectronicaClient, un cliente externo
que emite la boleta. PedidoService propone pedidos y genera la orden imprimible, apoyándose en
InventarioService. En el paquete de alertas, AlertaService revisa stock y vencimientos, considera los
InsumoCarroParo (cantidad actual, mínima y vencimiento) y genera Alerta con tipo, mensaje, estado y fecha;
según su tipo, una alerta referencia un producto, un lote, un insumo del carro de paro o un establecimiento. En
el paquete de seguridad y usuarios, un Usuario (RUT, nombre, estado activo, intentos fallidos y bloqueo
temporal) pertenece a un Rol, y los roles se asocian a Permiso en una relación muchos a muchos. Cada usuario
puede generar múltiples registros de AuditoriaLog, que guarda acción, entidad, fecha y hora, y detalle en
formato JSON.

4.1.2 Vista de desarrollo (4+1) – Capas del código Laravel (MVC)
La vista de desarrollo muestra cómo se organiza el código en Laravel bajo el patrón MVC, con cuatro
capas: presentación, aplicación, dominio y persistencia. La decisión central es mantener los controladores
delgados y concentrar la lógica de negocio en servicios, de modo que las vistas no llaman a los modelos.
- Presentación (resources/views, Blade): layouts, componentes reutilizables y vistas por módulo
(usuarios, productos, inventario, remesas, pedidos, mostrador, controlados, dashboard y reportes).
- Aplicación (app/Http): rutas, middleware (autenticación, rol, throttle y HTTPS), controladores
delgados y Form Requests para validar entradas. Se complementa con la exportación a PDF (DomPDF,
incluida la orden de pedido) y a Excel. Las pruebas unitarias y de funcionalidad (tests/) se ejecutan
sobre esta capa.
- Dominio (app/Services y app/Policies): servicios de inventario, pedidos, dispensación, controlados y
alertas, junto con Policies y Gates por rol. Las tareas programadas (app/Console) ejecutan un scheduler
diario que genera las alertas (RF-08) y la propuesta de pedido. El cliente BoletaElectronicaClient
(app/Clients) se conecta por HTTPS con la API del proveedor de boleta electrónica (ambiente de
pruebas), con credenciales en variables de entorno.
- Persistencia (app/Models y database): modelos Eloquent, migraciones y seeders con datos ficticios.
Los datos se guardan en MySQL (Amazon RDS) y los documentos de respaldo en Amazon S3.

4.1.3 Vista de procesos (4+1)
La vista de procesos describe el comportamiento dinámico del sistema, es decir, cómo interactúan los
actores y los componentes para completar un flujo de trabajo. Se presentan los dos procesos de mayor riesgo
y valor: el abastecimiento desde CENABAST, que va del pedido a las alertas diarias, y la dispensación con
medicamento controlado. El primero se representa con un diagrama de actividades por carriles, porque interesa
ver quién hace cada paso. El segundo se representa con un diagrama de secuencia, porque interesa ver el orden
de los mensajes entre las capas del sistema.
- Remesa CENABAST, pedidos y alertas (HU-04, HU-05 y HU-06)
Este diagrama de actividades muestra el proceso de abastecimiento en cuatro carriles: Administrador, Técnico
en Farmacia, Sistema y Scheduler diario (Laravel). El Administrador revisa la propuesta de pedido a
CENABAST, que incluye los productos bajo el stock mínimo con una cantidad sugerida editable. Luego
confirma el pedido e imprime la orden, y el pedido queda en el historial de adquisiciones.
Cuando llega la remesa, el Técnico en Farmacia ingresa los productos con lote, vencimiento y cantidad. Si falta
el lote o la fecha de vencimiento, el sistema no permite guardar. En caso contrario, el sistema compara lo
recibido con el despacho: si la cantidad recibida es distinta de la despachada, marca la diferencia y pide una
observación. Después confirma la recepción, aumenta el stock de bodega, registra el movimiento y deja la
remesa en el historial de adquisiciones.
Por último, el scheduler diario ejecuta AlertaService, que revisa los vencimientos (30 días o menos,
configurable) y el stock mínimo por establecimiento. Si hay productos por vencer o en stock crítico, crea alertas
que indican el establecimiento. El Administrador atiende cada alerta y la marca como resuelta, y esta queda en
el historial.

- Dispensación con medicamento controlado (HU-07 y HU-08)
Este diagrama de secuencia muestra los mensajes entre el Técnico en Farmacia, las capas del sistema (vista,
controlador y servicios), el Químico Farmacéutico, la base de datos y el proveedor externo de boleta
electrónica. Se divide en cuatro etapas.
1. Identificación del paciente. El técnico ingresa el RUT. El sistema busca al paciente, verifica su
programa (GES/AUGE o crónico) y su cuota disponible, y muestra esa información en el mostrador.
2. Agregar productos. El técnico escanea o busca el producto. InventarioService propone el lote según
FEFO, es decir, el lote no vencido con el vencimiento más próximo. Si la cantidad supera la cuota, el
sistema exige una justificación antes de agregar la línea al detalle.
3. Confirmación y autorización. Al confirmar la entrega, el sistema valida la receta (tipo y vigencia) y
crea la dispensación. Si la receta es de retención o el producto es controlado, la dispensación queda en
estado PENDIENTE_AUTORIZACION, sin número de comprobante. Entonces el Químico
Farmacéutico autoriza la salida con su usuario y clave, y el sistema verifica que no sea la misma persona
que registró la dispensación. Luego guarda quién autorizó y cuándo.
4. Registro, stock y boleta. Si algún producto es controlado, ControladosService inserta la salida en el
libro de controlados (con producto, lote, cantidad y saldo) y registra la auditoría. A continuación se
descuenta el stock y se actualizan las existencias y los movimientos. Se suma la cantidad a la cuota
usada y la dispensación pasa a CONFIRMADA. Finalmente, BoletaElectronicaClient emite la boleta
mediante la API del proveedor (ambiente de pruebas), con credenciales desde variables de entorno y
total $0 si hay gratuidad. El folio recibido se guarda como número de comprobante y se muestra la
boleta.

4.1.4 Vista física (4+1)
El usuario accede desde un navegador (Chrome, Edge o Firefox) en PC o tablet, mediante HTTPS a
través de Internet. La única entrada a la infraestructura es el servidor de aplicación: una instancia EC2 Linux
en una subred pública que acepta solo el puerto 443. En él, Nginx recibe las solicitudes y termina el cifrado
TLS, y las pasa a la aplicación Laravel (PHP-FPM), que incluye el scheduler de tareas programadas. Las
credenciales de la boleta electrónica se guardan en el archivo .env, y no en el código ni en Git.
Desde la aplicación se accede a los siguientes servicios:
• Amazon RDS MySQL: base de datos en una subred privada, sin acceso desde Internet, con respaldo
diario y cifrado en reposo con AWS KMS. La aplicación se conecta por MySQL.
• Amazon S3: almacenamiento privado de los documentos de respaldo, cifrado en reposo con KMS. El
acceso se hace mediante un rol IAM.
• CloudWatch: recibe los logs de la aplicación y permite configurar alarmas.
• API del proveedor de boleta electrónica: servicio externo (ambiente de pruebas) al que la aplicación
se conecta por HTTPS saliente.
AWS KMS cifra en reposo la base de datos y sus respaldos, los documentos de S3 y los volúmenes del
servidor. Así, los datos quedan protegidos tanto en tránsito (HTTPS/TLS) como en reposo.

4.1.5 Vista de escenarios (4+1)
La vista de escenarios integra las otras cuatro vistas mediante los casos de uso más representativos del
sistema. Muestra qué hace cada actor y qué historias de usuario (HU) cubre. Se organiza en tres diagramas,
uno por perfil: Administrador, Técnico en Farmacia y Vendedor, y Químico Farmacéutico. En todos, cada caso
de uso incluye “Iniciar sesión”, por lo que no se dibuja en cada diagrama.
- Escenarios del Administrador (1 de 3)

Este diagrama muestra los casos de uso del Administrador dentro de la administración de la farmacia:
• HU-01: gestionar usuarios, roles y vistas.
• HU-02: mantener productos, categorías y ubicaciones.
• HU-03: controlar el inventario por lote (FEFO).
• HU-05: generar pedidos e imprimir la orden.
• HU-06: recibir alertas de stock y vencimiento.
• HU-11: ver el dashboard en tiempo real.
• HU-12: consultar historiales y exportar reportes.
Es el único perfil que configura el sistema (usuarios, catálogo y ubicaciones) y gestiona el abastecimiento, y
tiene una visión global del estado de la farmacia.
- Escenarios del Técnico en Farmacia y del Vendedor (2 de 3)

Este diagrama agrupa la operación diaria de la farmacia. El Técnico en Farmacia realiza:
• HU-07: dispensar en mostrador y emitir boleta.
• HU-03: consultar inventario por lote.
• HU-10: gestionar Carro Paro y unidosis.
• HU-09: registrar entrega a tercero.
• HU-04: registrar la recepción de remesa CENABAST.
El Vendedor participa solo en HU-07. Según el supuesto del informe, opera únicamente en el mostrador y no
accede a medicamentos controlados. La emisión de la boleta se apoya en un actor externo, la API de boleta
electrónica.
Escenarios del Químico Farmacéutico (3 de 3)

Este diagrama muestra el rol de control y supervisión del Químico Farmacéutico (QF):
• HU-07: dispensar controlado o de retención (lo registra el Técnico u otro QF).
• HU-08: autorizar la salida de controlados.
• HU-12: consultar historiales y reportes.
• HU-03: consultar inventario por lote.
• HU-10: consultar Carro Paro y unidosis.
HU-08 extiende HU-07, es decir, se activa cuando se dispensa un controlado o una receta de retención. El QF
autoriza esa dispensación, pero no puede autorizar una que él mismo registró: normalmente la registra el
Técnico (o la registra otro QF) y el sistema verifica que quien autoriza no sea quien la registró.

4.2 Tecnologías y herramientas de infraestructura
Esta sección presenta las tecnologías y herramientas que sustentan el desarrollo, el despliegue y la
verificación del sistema. Primero se muestra su distribución por capa, distinguiendo lo que ya está definido en
el informe de lo que se propone y debe confirmarse. Luego se describe la estrategia de pruebas, organizada por
niveles, y el reparto entre herramientas automatizadas y verificaciones manuales.
4.2.1 Tecnologías y herramientas por capa:
El diagrama distribuye las tecnologías en seis capas e indica, para cada una, si está definida en el informe
(con el requisito que la respalda) o si es una propuesta por confirmar.
- Cliente: navegadores Chrome, Edge y Firefox (RNF-08) y vistas HTML, Blade y CSS responsive para
PC y tablet (RNF-06), definidos en el informe. Se propone un lector de código de barras USB (RF-09).
- Aplicación: Laravel (PHP) con patrón MVC (RNF-07), Eloquent, Blade, protección CSRF y
validación (RNF-01), scheduler para las alertas diarias (RF-08) y DomPDF para la orden de pedido y
los reportes (RF-07 y RF-16), todos definidos en el informe. La exportación a Excel (RF-16) es una
propuesta.
- Infraestructura y seguridad en AWS: el informe define la VPC con subred privada para la base de
datos y Security Groups, HTTPS/TLS y el cifrado en reposo con AWS KMS (RNF-01), y el respaldo
diario automático de RDS (RNF-05). Se proponen EC2 Linux con Nginx y PHP-FPM, y CloudWatch
para logs y alarmas. Esta capa aloja la aplicación y los datos.
- Datos: se propone MySQL en Amazon RDS como motor (el informe solo exige una base relacional) y
Amazon S3 privado para los documentos de respaldo (RNF-03). La aplicación accede a esta capa para
consultas y archivos.

- Integración externa: API de boleta electrónica en ambiente de pruebas (RF-11), con credenciales en
variables de entorno. La aplicación se conecta mediante HTTPS saliente.
- Desarrollo, calidad y gestión: Git con revisión de código (RNF-07) está definido en el informe. Se
proponen GitHub Actions para la integración continua, GitHub Projects como tablero Scrum,
PHPUnit/Pest, Laravel Dusk y k6 o JMeter para las pruebas, OWASP ZAP, Larastan, Pint y composer
audit para seguridad y calidad del código, y Figma y PlantUML para el diseño.
4.2.2 Estrategia de pruebas:
La estrategia se organiza en cuatro niveles, desde lo más pequeño hasta la aceptación.
1. Unitarias: verifican reglas de negocio aisladas, como el RUT, FEFO, la cuota, el saldo del libro y el
cálculo de pedido. Se ejecutan con PHPUnit o Pest en cada cambio y al cierre de cada sprint.
2. Integrales: prueban flujos completos con una base de datos de prueba: inicio de sesión, remesa,
dispensación, autorización del QF, permisos por rol y boleta con la API simulada. Se usan Feature tests
y Dusk en cada cambio y al cierre de cada sprint.
3. Calidad del sistema: comprueba los requisitos no funcionales. El rendimiento exige que el 95 % de
las solicitudes responda en menos de 3 segundos con 20 usuarios (RNF-04). La seguridad cubre
dependencias, inyección, XSS, CSRF y archivos con ZAP y composer audit (RNF-01 y RNF-03). La
usabilidad y la compatibilidad (RNF-06 y RNF-08) se revisan sobre el prototipo y en una demostración.
Esta etapa se realiza en el Sprint 6 con k6 y ZAP.
4. Aceptación: se validan los criterios Dado/Cuando/Entonces con el cliente, al cierre de cada sprint.

4.2.3 Herramientas automatizadas y manuales:
La tabla indica, para cada aspecto, qué se verifica con herramientas automatizadas y qué de forma manual.
- Reglas de negocio y permisos: PHPUnit/Pest y Feature tests de Laravel, más revisión de código en
pareja con checklist.
- Flujos del mostrador: Laravel Dusk, más pruebas exploratorias.
- Boleta electrónica (RF-11): Feature tests con la API simulada, más una prueba en el ambiente de
pruebas del proveedor.
- Rendimiento (RNF-04): k6 o JMeter, más la validación del criterio con el cliente.
- Seguridad: OWASP ZAP, composer audit y Larastan, más un checklist OWASP Top 10 antes del
despliegue.
- Calidad del código: Pint y Larastan, más revisión de código con checklist de seguridad.
- Usabilidad (RNF-06): solo manual, con pruebas de usabilidad sobre el prototipo.
- Aceptación: solo manual, con revisión con el cliente (Dado/Cuando/Entonces).
- Respaldo (RNF-05): respaldo diario automático de RDS, más una prueba de restauración con la base
de datos de demostración.
- ¿Cuándo se ejecuta?: las pruebas automatizadas, con GitHub Actions en cada cambio, y las manuales,
al cierre de cada sprint.
El criterio de reparto es automatizar lo repetitivo y regresivo (reglas, permisos y rendimiento) y dejar manual
lo que requiere juicio (usabilidad, normativa sanitaria, aceptación e integración con terceros).

Dimensionamiento propuesto:
Para el requisito de 20 usuarios concurrentes (RNF-04) se propone una instancia Amazon EC2
t3.micro (2 vCPU y 1 GiB de memoria) con Ubuntu Server 24.04 LTS y 20 GB de almacenamiento EBS gp3
cifrado con KMS, y una instancia Amazon RDS db.t3.micro (2 vCPU y 1 GiB de memoria) con 20 GB de
almacenamiento gp3 cifrado, en una sola zona de disponibilidad y con respaldo automático diario con retención
de 7 días. Este dimensionamiento es suficiente para un entorno de demostración con datos ficticios. La instancia
de aplicación se configura con un número acotado de procesos PHP-FPM, OPcache habilitado y 2 GB de
memoria de intercambio (swap) para no agotar la memoria, y la base de datos corre en un servidor separado de
la aplicación. El dimensionamiento se valida con la prueba de carga con k6 (CP-13) y, si no se cumple el
criterio de que el 95 % de las respuestas tarde menos de 3 segundos, se escala a una instancia t3.small (2 GiB)
cambiando solo el tipo de instancia, sin modificar la aplicación.
Versiones. PHP 8.4, Laravel 13 (versión mayor vigente; requiere PHP 8.3 o superior y recibe correcciones de
errores hasta el tercer trimestre de 2027 y de seguridad hasta el primer trimestre de 2028), MySQL 8.4 LTS en
Amazon RDS, Nginx en su versión estable y Composer 2.
Costo estimado. A precios de lista de AWS en la región us-east-1, el costo aproximado es de USD 25
mensuales: cerca de USD 8 por la instancia EC2, USD 13 por la instancia RDS y USD 4 por el almacenamiento.
Es una estimación referencial que se ajusta con la calculadora de precios de AWS antes de un despliegue real.
Durante el proyecto el entorno se ejecuta con los créditos del laboratorio de AWS Academy, sin costo directo
para el equipo.

5. DISEÑO Y PROTOTIPADO
5.1 Prototipos interactivos
Se desarrolló un prototipo interactivo en Figma que representa las interacciones clave de las doce
historias de usuario para los cuatro perfiles del sistema: Administrador, Vendedor, Técnico en Farmacia y
Químico Farmacéutico. El menú, el dashboard y los accesos cambian según el rol, y un selector de
demostración permite cambiar de perfil sin volver a iniciar sesión. Los flujos principales son el inicio de sesión
con bloqueo tras intentos fallidos, la dispensación en cuatro pasos principales (paciente, productos, confirmar
y comprobante), más el retiro por un tercero cuando corresponde, sin superar los cinco pasos (RNF-06), la
autorización de controlados por el Químico Farmacéutico, la recepción de remesas, el inventario con alertas,
los pedidos y los reportes.

5.1.1 Mapa de navegación del prototipo:
El mapa de navegación muestra cómo se llega a cada módulo del prototipo y qué perfil lo ve. El
recorrido empieza en el Login, que bloquea la cuenta tras cinco intentos fallidos. Con credenciales válidas, el
usuario entra al Inicio o Dashboard, cuyo contenido y menú dependen del rol, y desde ahí accede solo a los
módulos que su perfil permite. Cada módulo indica su historia de usuario y los perfiles que lo usan. Los perfiles
de consulta, como el Químico Farmacéutico en inventario, Carro Paro y reportes, ven el módulo sin poder
modificarlo. Todas las pantallas incluyen un botón “Volver al Dashboard”. El flujo detallado del mostrador se
describe en el diagrama siguiente.

5.1.2 Flujo del mostrador del prototipo:
Este diagrama de estados muestra el flujo de la dispensación en el mostrador. El técnico busca al
paciente y verifica su programa y cuota. Cuando el paciente está habilitado, agrega los productos por código
de barras o búsqueda. Si retira un tercero, se registran sus datos y el respaldo antes de continuar. Al confirmar
la entrega, si la receta es de retención o el producto es controlado, la dispensación queda pendiente de la
autorización del Químico Farmacéutico. En caso contrario, la entrega es normal. Finalmente se emite la boleta
electrónica. La dispensación completa se resuelve en cinco pasos o menos (RNF-06) y corresponde al proceso
de la sección 4.1.3 (HU-07, HU-08 y HU-09).
Enlace al prototipo y anexo 11.1.1 Prototipo interactivo

5.2 Consistencia visual y adaptabilidad
La guía de estilo define la identidad visual, los componentes reutilizables y el comportamiento responsive del
sistema, de modo que todas las pantallas se vean y se usen igual. Se aplica a las doce historias de usuario.
Tabla 3 Guía de estilo del sistema:
Elemento Definición
Colores Primario #0F6CBD (blanco sobre primario 5,38:1) · Secundario #0F766E (5,47:1) ·
Éxito #15803D (5,02:1) · Alerta #B45309 · Error #B91C1C (6,47:1) · Texto
#0F172A sobre fondo #F8FAFC (17,06:1) · Bordes #CBD5E1
Accesibilidad Contraste mínimo 4,5:1 para texto normal (WCAG AA); foco visible con contorno de
3 px
Tipografía Inter, con respaldo de fuente del sistema. Escala: 12, 14, 16 (base), 20, 24 y 32 px
Íconos Solo el set Lucide
Forma y Espaciado en múltiplos de 4 px; radio de 8 px en botones y campos y 12 px en
espaciado tarjetas y tablas; alto mínimo de 40 px en escritorio y 44 px en tablet y celular
Botones Primario (relleno azul), secundario (borde azul) y peligro (relleno rojo)
Formularios Validación en línea, borde rojo y mensaje bajo el campo cuando hay error
Tablas Búsqueda, filtros, exportación, y estados de carga, vacío y error con opción
"Reintentar"
Alertas y avisos Etiquetas de estado, avisos flotantes de 4 segundos y ventanas de confirmación
Navegación Menú lateral según rol, barra superior con usuario, rol y "Cerrar sesión" con
confirmación, "Volver al Dashboard" en todas las pantallas
Escritorio (1200 Menú lateral fijo de 256 px con texto; Login con panel azul
px o más)
Tablet (768 a Menú lateral de 64 px solo con íconos; grillas de 1 a 3 columnas; botones más
1199 px) grandes
Celular (menos Una sola columna; "Cerrar sesión" solo como ícono
de 640 px)
Usabilidad Dispensación en 5 pasos o menos (RNF-06); mismo resultado con código de barras o
búsqueda manual; mensajes de error claros con acción para reintentar o volver
Todas las pantallas usan los mismos colores, la misma tipografía y los mismos componentes. La navegación y
los estados de carga, vacío y error se comportan igual en cada módulo. El diseño se adapta al tamaño de pantalla
sin cambiar la lógica de uso.
Las capturas en Tablet (anexo 11.1.2 Prototipo Responsive) muestran el menú lateral contraído a íconos y las
columnas apiladas.

5.3 Evaluación heurística y mejoras realizadas
El prototipo (v1) se sometió a una evaluación heurística del equipo, basada en las diez heurísticas de
usabilidad de Nielsen, antes de construir el sistema. Los integrantes recorrieron el prototipo con los cuatro
perfiles (Administrador, Vendedor, Técnico en Farmacia y Químico Farmacéutico) y registraron los hallazgos
en una bitácora con pantalla, problema, gravedad y quién lo detectó. Los hallazgos se priorizaron con
MoSCoW, se corrigieron en el prototipo v2 y se actualizó la guía de estilo cuando correspondía. El diseño de
cada sprint se congela y se revisa con el cliente al cierre, y los comentarios del Product Owner en esas revisiones
se incorporan a esta bitácora.
Revisión. Fecha: 30 septiembre 2026. Participantes: Máximo Aldea y Gabriel Martel (equipo del proyecto).
Tabla 4 Hallazgos de la evaluación heurística:
N° Pantalla Hallazgo Gravedad Decisión Detectado Estado
por
1 Autorizaciones El botón "Abrir", acción Must Ajustar el ancho de Equipo Corregido
(QF) principal, queda fuera columnas para en v2
de la vista y requiere mostrarlo siempre
desplazamiento
horizontal
2 Libro de La columna "Tipo" Should Mostrar la tabla Equipo Corregido
controlados queda cortada completa en v2
3 Todas El selector de Should Iniciarlo cerrado, Equipo Corregido
(escritorio) demostración abierto como en tablet en v2
tapa contenido
4 Inventario La etiqueta "consulta" Should Renombrar a Equipo Corregido
(Técnico) contradice los botones "Inventario" en v2
de traspaso
5 Reportes La columna "Cantidad" Could Ajustar columnas o Equipo Corregido
(tablet) queda cortada indicar en v2
desplazamiento

6. DISEÑO DE LA BASE DE DATOS
6.1 Entidades y relaciones
Esta sección presenta el modelo entidad-relación (MER) del sistema, que define las tablas de la base de
datos, sus atributos clave y las relaciones entre ellas. Para facilitar su lectura, el modelo se divide en tres
diagramas según el área funcional: seguridad y usuarios; catálogo, inventario y abastecimiento; y pacientes,
dispensación y libro de controlados. En los tres, las claves primarias (PK), las claves foráneas (FK), los campos
únicos (UK) y los campos opcionales (nulo) están indicados en cada tabla. Para evitar cruces de líneas, las
referencias a tablas de otros diagramas (como usuario_id) no se dibujan, y cada diagrama incluye una nota que
las aclara.
6.1.1 Usuarios, roles y auditoría
Este diagrama modela la seguridad del sistema. Cada usuario pertenece a un rol, y los roles se asocian a
permisos mediante la tabla intermedia rol_permiso, que resuelve la relación muchos a muchos. El usuario se
identifica por su RUT único y guarda su contraseña como hash, junto con el contador de intentos fallidos, la
fecha de bloqueo temporal (opcional) y un indicador de si está activo. La tabla auditoria_log registra la
acción, la entidad afectada, el detalle en formato JSON, la IP y la fecha y hora de cada operación. Su
usuario_id es opcional para poder registrar eventos sin sesión iniciada. Las columnas usuario_id de los otros
dos diagramas apuntan a usuarios.

6.1.2 Catálogo, inventario y abastecimiento
Este diagrama modela el catálogo de productos y el control del stock. Cada producto pertenece a una
categoría, se identifica por un código de barras único, indica si es controlado y define un stock mínimo. Un
producto tiene varios lotes, con número y fecha de vencimiento, y la combinación de producto y número de
lote es única. El stock se guarda en existencias, cuya clave compuesta (lote, establecimiento y ubicación:
bodega o vitrina) permite llevar la cantidad por lugar. Cada variación de stock queda registrada en
movimientos_stock, con su tipo, cantidad, usuario, ubicación y una referencia al origen del movimiento.
El abastecimiento se apoya en dos estructuras. Los pedidos (pedidos y pedido_detalle) tienen un número de
orden único y registran, por producto, la cantidad sugerida y la pedida. Las remesas (remesas y remesa_detalle)
tienen una guía de despacho única y contrastan, por lote, la cantidad despachada con la recibida, con una
observación opcional. En ambos casos el detalle no admite el mismo producto o lote dos veces. Además,
unidosis guarda las dosis preparadas a partir de un lote, con un rótulo único y su fecha de vencimiento. La tabla
insumos_carro_paro guarda la cantidad actual, la mínima y el vencimiento de cada insumo, y alertas registra
los avisos generados, con referencias opcionales a establecimiento, producto, lote o insumo según su tipo.

6.1.3 Pacientes, dispensación y libro de controlados

Este diagrama modela el proceso de dispensación. Cada paciente se identifica por su RUT único y
puede tener varias recetas, de tipo estándar o de retención, con prescriptor, fecha de emisión y fecha de
vigencia. Las cuotas se guardan en cuotas_paciente: una por paciente, programa de salud, producto y período,
con la cantidad mensual y la cantidad usada. Esa combinación es única.
Cada dispensación se vincula a una receta y a un paciente, y registra el usuario que la realizó, el estado, el total,
la fecha y hora, y el número de comprobante de la boleta, que es único y opcional. Cuando se excede la cuota,
guarda la justificación, y cuando requiere autorización, guarda el químico farmacéutico que la autorizó y la
fecha. Si el retiro lo hace otra persona, sus datos se registran en terceros_retiro (RUT, nombre, relación y
documento opcional), con un único registro por dispensación. El detalle de la dispensación indica el lote, la
cantidad y el valor unitario de cada línea.
Por último, libro_controlados registra las salidas de productos controlados, con producto, lote, cantidad, saldo
resultante, químico farmacéutico, y fecha y hora. Cada registro puede asociarse a una línea de detalle de
dispensación. Es una tabla de solo inserción, sin UPDATE ni DELETE: las correcciones se hacen con un nuevo
registro de tipo CORRECCION que referencia al original mediante corrige_id.

6.2  Integridad referencial y claves
Todas las tablas tienen clave primaria; las tablas intermedias usan clave compuesta. Las claves foráneas
evitan registros huérfanos y, en los datos clínicos y de trazabilidad, se aplica ON DELETE RESTRICT: no se
puede borrar un producto, lote, paciente o usuario con historial, y los usuarios se desactivan en lugar de
eliminarse. Se definen restricciones únicas para evitar duplicados (por ejemplo, RUT, código de barras, número
de lote por producto y número de comprobante) y se indexan las columnas de consulta frecuente, como el
vencimiento de los lotes.

Tabla 5 Integridad referencial y claves:

| Tabla        | Clave primaria  | Claves foráneas  | Únicas  | ON DELETE  |
| ------------ | --------------- | ---------------- | ------- | ---------- |
| roles        | id              | —                | nombre  | RESTRICT   |
| permisos     | id              | —                | clave   | RESTRICT   |
| rol_permiso  | (rol_id,        | roles, permisos  | —       | CASCADE    |
permiso_id)
| usuarios          | id  | rol_id             | rut            | RESTRICT  |
| ----------------- | --- | ------------------ | -------------- | --------- |
| auditoria_log     | id  | usuario_id (nulo)  | —              | SET NULL  |
| categorias        | id  | —                  | nombre         | RESTRICT  |
| productos         | id  | categoria_id       | codigo_barras  | RESTRICT  |
| establecimientos  | id  | —                  | codigo         | RESTRICT  |
| lotes             | id  | producto_id        | (producto_id,  | RESTRICT  |
numero_lote)
| existencias  | (lote_id,            | lote_id,            | —   | RESTRICT  |
| ------------ | -------------------- | ------------------- | --- | --------- |
|              | establecimiento_id,  | establecimiento_id  |     |           |
ubicacion)
| movimientos_stock  | id  | lote_id,  | —   | RESTRICT  |
| ------------------ | --- | --------- | --- | --------- |
establecimiento_id,
usuario_id
| remesas  | id  | establecimiento_id,  | guia_despacho  | RESTRICT  |
| -------- | --- | -------------------- | -------------- | --------- |
usuario_id
remesa_detalle  id  remesa_id, lote_id  (remesa_id, lote_id)  RESTRICT

| pedidos  | id  | establecimiento_id,  | numero_orden  | RESTRICT  |
| -------- | --- | -------------------- | ------------- | --------- |
usuario_id
pedido_detalle  id  pedido_id, producto_id  (pedido_id,  RESTRICT
producto_id)
| alertas  | id  | producto_id, lote_id,  | —   | RESTRICT  |
| -------- | --- | ---------------------- | --- | --------- |
insumo_id,
establecimiento_id (todas
nulas)
unidosis  id  producto_id, lote_id,  rotulo_codigo  RESTRICT
usuario_id
| insumos_carro_paro  | id  | —                         | —              | RESTRICT  |
| ------------------- | --- | ------------------------- | -------------- | --------- |
| pacientes           | id  | —                         | rut            | RESTRICT  |
| programas_salud     | id  | —                         | codigo         | RESTRICT  |
| cuotas_paciente     | id  | paciente_id,              | (paciente_id,  | RESTRICT  |
|                     |     | programa_id, producto_id  | programa_id,   |           |
producto_id, periodo)
| recetas  | id  | paciente_id  | numero  | RESTRICT  |
| -------- | --- | ------------ | ------- | --------- |
dispensaciones  id  receta_id, paciente_id,  numero_comprobante  RESTRICT
|     |     | usuario_id,            | (nulo mientras está  |     |
| --- | --- | ---------------------- | -------------------- | --- |
|     |     | qf_autoriza_id (nulo)  | pendiente)           |     |
dispensacion_detalle  id  dispensacion_id, lote_id  —  RESTRICT
terceros_retiro  id  dispensacion_id  dispensacion_id  RESTRICT
libro_controlados  id  producto_id, lote_id,  dispensacion_detalle_id  RESTRICT; sin
|     |     | qf_usuario_id,           |     | UPDATE ni  |
| --- | --- | ------------------------ | --- | ---------- |
|     |     | dispensacion_detalle_id  |     | DELETE     |
(nulo), corrige_id (nulo,
autorreferencia)

6.3 Bases de datos estructuradas y no estructuradas
Esta sección describe cómo se almacenan los datos del sistema según su naturaleza. La información
transaccional y relacional, como usuarios, productos, lotes y dispensaciones, se guarda en una base de datos
estructurada. Los documentos y archivos de respaldo se guardan como objetos no estructurados. Los datos de
formato flexible, como el detalle de la auditoría y los logs de la aplicación, usan formato JSON
(semiestructurado). La aplicación Laravel accede a cada almacén por el medio que corresponde: Eloquent para
la base de datos, y el servicio de archivos y los logs para el resto. El diagrama muestra cada tipo de
almacenamiento con un ejemplo.
Almacenamiento estructurado: MySQL en Amazon RDS
Contiene los datos del negocio con un esquema definido, descrito en la sección 6.1: usuarios, productos, lotes,
dispensaciones, libro de controlados, entre otros. Está en una subred privada y cifrada en reposo con KMS. La
aplicación accede a ella mediante Eloquent. Su estructura permite aplicar claves primarias y foráneas,
restricciones de unicidad y consultas relacionales. Como ejemplo, el diagrama muestra la definición de la tabla
lotes, con la restricción única de producto y número de lote, y la consulta FEFO. Esa consulta selecciona el
lote no vencido con existencias disponibles y el vencimiento más próximo.

Almacenamiento no estructurado: Amazon S3
Guarda los archivos del sistema: PDF y PNG de respaldo, rótulos y órdenes de pedido. Es un bucket privado
cifrado con KMS, al que la aplicación accede para guardar y recuperar archivos. Por ejemplo, un documento
de retiro se guarda con un nombre aleatorio validado por tipo MIME, y la ruta resultante se registra en
terceros_retiro.documento_ruta, con lo que la base de datos referencia el archivo sin almacenarlo.
Almacenamiento semiestructurado: JSON
Se usa en dos casos. El primero es la columna JSON de auditoria_log, que guarda el detalle de cada evento
(por ejemplo, un intento de acceso denegado con el rol del usuario, el módulo y el resultado). Esto permite
registrar datos de distinta forma según el evento sin cambiar el esquema. El segundo son los logs de la
aplicación, enviados a CloudWatch en formato JSON para su consulta y para generar alarmas.

7. SEGURIDAD
7.1 Autenticación y autorización
Autenticación. El usuario envía RUT y contraseña por HTTPS con token CSRF. El sistema revisa si la
cuenta está bloqueada, busca al usuario activo, verifica el hash y, si es correcto, reinicia el contador de intentos,
regenera el ID de sesión, registra el inicio de sesión y redirige al dashboard según el rol. Si las credenciales
son inválidas, suma un intento, lo registra y muestra un mensaje genérico, sin indicar si el RUT existe.
Tabla 6. Política de autenticación (valores configurables)
Aspecto Política
Contraseñas Mínimo 12 caracteres, guardadas con hash bcrypt o Argon2
Bloqueo Bloqueo temporal exacto de 15 minutos tras 5 intentos fallidos; se guarda en la base de
datos.
Límite de Throttle sobre la ruta de login
peticiones
Sesión Expira por inactividad a los 15 minutos (aviso a los 14); se regenera al iniciar sesión
Cookies HttpOnly, Secure y SameSite
Mensajes Genéricos, sin revelar si el RUT existe
Cuentas No ingresan, pero su historial se conserva
desactivadas
Auditoría Se registran inicios de sesión, intentos fallidos y bloqueados
Mejora Doble factor para Administrador y Químico Farmacéutico
futura

Autorización. En cada petición se verifica que la sesión sea válida y no haya expirado (middleware de
autenticación) y que el rol tenga el permiso requerido (middleware de rol, que consulta la Policy o Gate). Si
no lo tiene, responde 403 Prohibido y registra el intento con usuario, ruta, fecha e IP. Los principios son:
mínimo privilegio (cada rol solo recibe lo que su función requiere), separación de funciones (quien registra
una dispensación de controlado no puede autorizarla), denegar por defecto y trazabilidad de todo acceso
denegado.
Todas las políticas de este capítulo se definen en esta etapa de diseño y se implementan y verifican
desde el Sprint 1.
7.2  Roles y perfiles
La matriz asigna a cada perfil los módulos a los que accede, aplicando mínimo privilegio. Se basa en
las historias de usuario y en dos decisiones de la Evaluación N°1: el Vendedor se limita al mostrador y no
accede a medicamentos controlados, y el Químico Farmacéutico autoriza cada salida de controlados. Se
propone además una separación de funciones: ningún usuario autoriza una salida que él mismo registró, por lo
que la autorización siempre la realiza otro Químico Farmacéutico. Las celdas "Consulta" y "Solo lectura" son
supuestos a confirmar con el cliente.
Tabla 7. Matriz de roles y permisos
Módulo / acción  Administrador  Vendedor  Técnico en  Químico Farmacéutico
Farmacia
| Usuarios y roles (HU- | Sí  | No  | No  | No  |
| --------------------- | --- | --- | --- | --- |
01)
| Productos, categorías  | Sí  | No  | No  | No  |
| ---------------------- | --- | --- | --- | --- |
y ubicaciones (HU-
02)
| Inventario por lote y  | Sí  | No  | Consulta y  | Consulta  |
| ---------------------- | --- | --- | ----------- | --------- |
| traspaso (HU-03)       |     |     | traspaso    |           |
| Recepción de remesas   | No  | No  | Sí          | No        |
(HU-04)
| Pedidos a  | Sí  | No  | No  | No  |
| ---------- | --- | --- | --- | --- |
CENABAST (HU-05)
| Alertas (HU-06)  | Sí  | No  | No  | No  |
| ---------------- | --- | --- | --- | --- |

| Dispensación, no  | No  | Sí  | Sí  | Sí  |
| ----------------- | --- | --- | --- | --- |
controlados (HU-07)
| Dispensación de      | No  | No  | Registra  | Registra (autoriza otro  |
| -------------------- | --- | --- | --------- | ------------------------ |
| controlados (HU-07)  |     |     | (queda    | QF)                      |
pendiente)
| Autorizar salida de  | No  | No  | No  | Sí  |
| -------------------- | --- | --- | --- | --- |
controlados (HU-08)
Libro de controlados  Solo lectura  No  No  Consulta y registra
| (HU-08)             |     |     |     | correcciones  |
| ------------------- | --- | --- | --- | ------------- |
| Entrega a terceros  | No  | No  | Sí  | No            |
(HU-09)
| Carro Paro y unidosis  | No  | No  | Sí  | Consulta  |
| ---------------------- | --- | --- | --- | --------- |
(HU-10)
Dashboard (HU-11)  Sí  Vista propia  Vista propia  Vista propia
| Reportes e historiales  | Sí  | No  | No  | Consulta  |
| ----------------------- | --- | --- | --- | --------- |
(HU-12)
| Registro de auditoría  | Consulta  | No  | No  | No  |
| ---------------------- | --------- | --- | --- | --- |

7.3  Amenazas y medidas de mitigación
Las amenazas se evaluaron por impacto y probabilidad estimada (criterio del equipo) y se relacionaron
con el OWASP Top 10 (2021), usado como lista de verificación durante el desarrollo.
La siguiente tabla muestra la relación entre amenazas, medidas y referencia OWASP.
Tabla 8. Amenazas detectadas y mitigación prevista.
Amenaza  Probabilidad /  Referencia OWASP  Medida de Mitigación prevista
Impacto
Fuerza bruta en  Alta / Alto  A07:2021 (Failures in  Bloqueo  automático  a  los  5  intentos,
| login y robo de  | Auth)  | sesiones        | con  expiración  | y  hash  |
| ---------------- | ------ | --------------- | ---------------- | -------- |
| credenciales     |        | Argon2/bcrypt.  |                  |          |
Inyección SQL en  Baja / Crítico  A03:2021 (Injection)  Uso  exclusivo  de  ORM  Eloquent  y
| buscadores y  |     | consultas                               | parametrizadas  | (PDO).  |
| ------------- | --- | --------------------------------------- | --------------- | ------- |
| filtros       |     | Prohibido concatenar variables en SQL.  |                 |         |
Acceso de  Media / Alto  A01:2021 (Broken  Middlewares de validación de rol. Retorna
Vendedor a Libro  Access Control)  código HTTP 403 Forbidden y audita el
| de Controlados  |     | evento.  |     |     |
| --------------- | --- | -------- | --- | --- |
Carga de malware  Media / Crítico  A04:2021 (Insecure  Validación estricta por MIME Type (solo
en adjuntos de  Design)  application/pdf  e  image/png)  y  peso
| "Terceros"  |     | máximo de 5MB. Almacenamiento fuera  |     |     |
| ----------- | --- | ------------------------------------ | --- | --- |
de carpeta public.
Exposición de la  Baja / Crítico  A05:2021  Base  de  datos  RDS  ubicada  en  Subred
Base de Datos a  (Misconfiguration)  Privada en AWS, accesible solo mediante
| internet  |     | Security Groups internos desde la app.  |     |     |
| --------- | --- | --------------------------------------- | --- | --- |

7.4 Estándares de codificación segura
Para garantizar la seguridad desde el diseño, se establecen los siguientes estándares de codificación
obligatorios, alineados a OWASP e ISO/IEC 27034:
Entradas y Salidas: Validación estricta en el backend mediante Form Requests (tipos de datos,
longitudes y formato específico de RUT). El motor Blade realiza escape automático ({{ }}) de todas
las salidas para prevenir ataques XSS.
Formularios y Archivos: Inclusión obligatoria de tokens CSRF (@csrf) en toda petición de mutación.
Los archivos subidos se renombran aleatoriamente y se almacenan fuera de la carpeta pública de acceso
directo.
Gestión de Secretos: Prohibición absoluta de variables sensibles (credenciales de boleta electrónica,
claves AWS) en el código. Se exigen archivos .env no versionados en Git o el uso de roles IAM.
Análisis de Dependencias: Ejecución obligatoria de composer audit en cada cambio para bloquear
el despliegue de paquetes con vulnerabilidades conocidas y versiones fijadas en composer.lock.

El siguiente diagrama resume los estándares de codificación segura, agrupados por área:

8. PLAN DE PRUEBAS
Este capítulo define las pruebas que verifican el sistema, organizadas en cuatro niveles: unitarias,
integrales, calidad del sistema y aceptación (sección 4.2.2). Cada caso de prueba (CP) mantiene su identificador
en todas las etapas. Se describen las pruebas unitarias, integrales y de rendimiento, las herramientas
automatizadas y manuales (sección 4.2.3) y los resultados de esta etapa.
Tabla 9 Plan de pruebas.
ID Escenario HU / RNF Unitaria Integral Otro nivel Resultado esperado
Vendedor fuerza acceso al Pantalla 403 y evento "acceso
CP-01 HU-01 ✓ ✓
módulo Controlados denegado" en auditoría
5 intentos fallidos de login Cuenta bloqueada y mensaje
CP-02 HU-01, RF-02 ✓ ✓
consecutivos genérico
Menú de cada rol
CP-03 HU-01, RF-02 ✓ ✓ Cada rol ve solo lo permitido
comparado con la matriz
No guarda sin lote ni
Recepción de remesa: sin
vencimiento; marca la diferencia
CP-04 lote o vencimiento, y con HU-04 ✓ ✓
y pide observación; al confirmar,
diferencia de cantidad
sube el stock de bodega
Incluye productos bajo el
Propuesta de pedido a
mínimo con cantidad sugerida
CP-05 CENABAST e impresión HU-05 ✓ ✓
editable; la orden sale con la
de la orden
plantilla y queda en el historial
Alerta por establecimiento y por
Alertas de stock mínimo y lote a 30 días o menos; al
CP-06 HU-06 ✓ ✓
de vencimiento resolverla deja de mostrarse y
queda en el historial
Muestra programa y cuota;
Dispensación: cuota, lote propone el lote que vence
CP-07 FEFO, descuento de stock HU-07 ✓ ✓ primero; exige justificación si
y boleta excede la cuota; descuenta stock
y emite la boleta
QF autoriza una salida que Rechazo por conflicto de
CP-08 HU-08 ✓ ✓
él registró funciones

Exige RUT, nombre y relación;
CP-09  Entrega a un tercero  HU-09  ✓  ✓  en retención pide documento

PDF o PNG de hasta 5 MB
Alerta por vencimiento o bajo el
CP-10  Carro Paro y unidosis  HU-10  ✓  ✓  mínimo; la unidosis descuenta

stock y genera el rótulo
Dashboard refleja un  Indicadores correctos; el cambio
| CP-11  | HU-11, RNF-04  | ✓  ✓  | Rendimiento  |     |
| ------ | -------------- | ----- | ------------ | --- |
cambio  se ve en un minuto o menos
Filtra bien y exporta PDF o
Filtros y exportación de
Excel con los mismos filtros; la
CP-12  reportes (incluida una  HU-12, RF-16  ✓  ✓  Rendimiento
exportación grande termina en
exportación grande)
tiempo razonable
20 usuarios simultáneos en  95 % de las respuestas en menos
| CP-13  | RNF-04  |     | Rendimiento  |     |
| ------ | ------- | --- | ------------ | --- |
|        |         |     |              |     |
mostrador con k6  de 3.000 ms
Dispensación completa de  5 pasos o menos; se ve bien en
| CP-14  | HU-07, RNF-06  |     | Usabilidad  |     |
| ------ | -------------- | --- | ----------- | --- |
|        |                |     |             |     |
un paciente GES  PC y tablet
Compatibilidad con  Funciona en Chrome, Edge y
| CP-15  | RNF-08  |   ✓  |     |     |
| ------ | ------- | ---- | --- | --- |
navegadores  Firefox
RF-11
Éxito: guarda el folio. Timeout y
API de boleta: éxito,
| CP-16  |     | ✓  ✓  |     | error: muestra un mensaje y  |
| ------ | --- | ----- | --- | ---------------------------- |
timeout y error
|     |     |     |     | permite reintentar la emisión.  |
| --- | --- | --- | --- | ------------------------------- |

RNF-01
Formulario sin token
| CP-17  |     |   ✓  |     | Rechazo del formulario  |
| ------ | --- | ---- | --- | ----------------------- |
CSRF
|     |     |     |     |     |
| --- | --- | --- | --- | --- |

CP-18  Escaneo con OWASP ZAP  RNF-01, RNF-03  Seguridad  Sin hallazgos altos ni críticos
|     |     |     |     |     |
| --- | --- | --- | --- | --- |
Exige nombre, categoría y
código de barras y no permite
Mantenedor de productos,  repetir el código; muestra el
| CP-19  | HU-02  | ✓  ✓  |     |     |
| ------ | ------ | ----- | --- | --- |
categorías y ubicaciones  stock por categoría; el stock de
vitrina y de bodega se registra
por separado

Propone el lote que vence
Inventario por lote: lote
primero; bloquea un lote
que vence primero,
CP-20 HU-03 ✓ ✓ vencido; el traspaso descuenta en
bloqueo de lote vencido y
bodega, suma en vitrina y valida
traspaso bodega a vitrina
que haya stock suficiente

8.1 Pruebas unitarias
Verifican reglas de negocio aisladas con PHPUnit o Pest (columna "Unitaria" del plan): validación de
RUT y de datos obligatorios de productos y remesas, selección del lote FEFO, cuota excedida, saldo del libro
de controlados, datos del retiro por terceros, alertas de mínimo y vencimiento, cálculo de indicadores, filtros
de reportes y armado del documento de la boleta (CP-01 a CP-12, CP-16, CP-19 y CP-20). Se ejecutan
automáticamente en cada cambio con GitHub Actions y se revisan al cierre de cada sprint.

8.2 Pruebas integrales
Verifican flujos completos con base de datos de prueba y la API de boleta simulada, mediante Feature
tests de Laravel y Dusk (columna "Integral"): permisos por rol (el Vendedor recibe 403 y queda registrado en
la auditoría), recepción de remesa con diferencias, traspaso de stock, dispensación que descuenta stock y emite
boleta, autorización del QF con separación de funciones, pedidos, unidosis y exportación de reportes (CP-01 a
CP-12, CP-19 y CP-20). Se suman la compatibilidad con navegadores (CP-15), éxito, timeout y error de la API
de boleta (CP-16) y el rechazo de formularios sin token CSRF (CP-17). Se ejecutan automáticamente en cada
cambio con GitHub Actions y se revisan al cierre de cada sprint.
8.3 Pruebas de rendimiento
Verifican RNF-04 con k6: el 95 % de las operaciones de mostrador debe responder en menos de 3
segundos con 20 usuarios conectados (CP-13), el dashboard debe reflejar los cambios en un minuto o menos
(CP-11) y la exportación grande debe completarse en un tiempo razonable (CP-12). Se ejecutan en las pruebas
finales del Sprint 6 contra el entorno de demostración, junto con el escaneo de seguridad con OWASP ZAP
(CP-18).
8.4 Herramientas automatizadas y manuales
Las herramientas de cada nivel se resumen en la sección 4.2.3. Se usan PHPUnit/Pest, Laravel Dusk,
k6 o JMeter, OWASP ZAP, Larastan y Pint como herramientas automatizadas, y la revisión de código, las
pruebas exploratorias y de usabilidad, el checklist OWASP Top 10 y la revisión con el cliente como
verificaciones manuales. Las automatizadas se ejecutan en cada cambio con GitHub Actions y las manuales al
cierre de cada sprint.

8.5 Resultados de las pruebas
Por tratarse de la etapa de diseño, aún no existe código sobre el cual ejecutar pruebas automatizadas,
de modo que los resultados de las pruebas unitarias, integrales, de rendimiento y de seguridad se registrarán
sprint a sprint desde el Sprint 1, con los mismos identificadores del plan. En esta etapa se ejecutaron las pruebas
que pueden realizarse sobre el prototipo interactivo, que validan las reglas de acceso, la usabilidad y la
compatibilidad definidas en el diseño.
Tabla 10. Resultados de las pruebas sobre el prototipo:
ID Prueba y escenario Resultado esperado Resultado obtenido Estado
del evaluado
plan
CP- Vendedor fuerza Pantalla 403 y Pantalla 403 simulada en el prototipo; el APROBADO
01 acceso a módulo evento “acceso registro del evento con IP se verificará (Prototipo)
Controlados denegado” en con el código desde el Sprint 1.
Auditoría
CP- 5 intentos fallidos de Cuenta bloqueada y Bloqueo ejecutado a los 5 intentos APROBADO
02 login consecutivos mensaje genérico exactos, error genérico desplegado
CP- Menú de cada rol Cada rol ve solo lo Visibilidad de módulos se ajusta APROBADO
03 comparado con la permitido estrictamente a los 4 roles definidos
matriz
CP- QF intenta autorizar Rechazo por Error de validación arrojado: “Requiere APROBADO
08 una solicitud que él conflicto de autorización de un QF distinto”
registró funciones
CP- Rendimiento k6 95 % de las No ejecutada en esta etapa; se mide con PENDIENTE
13 (RNF-04): 20 usuarios respuestas en menos k6 en el Sprint 6 contra el entorno de
simultáneos en de 3.000 demostración
mostrador milisegundos

CP- Dispensación  5 pasos o menos; se  Flujo finalizado exitosamente en 4 pasos  APROBADO
| 14  completa de un  | ve bien en PC y  | lógicos; responsive OK  |
| ------------------- | ---------------- | ----------------------- |
| paciente GES        | tablet           |                         |

9. CONCLUSIONES
El informe documenta el diseño del Sistema de Farmacia Asistencial CESFAM con un enfoque seguro
y trazable. La arquitectura se describió con el modelo 4+1 y se despliega en AWS con la base de datos en
subred privada y cifrado en reposo. El modelo de datos garantiza la integridad referencial y mantiene el libro
de controlados como un registro de solo inserción (RNF-02). La seguridad se basa en autenticación con
bloqueo, autorización por rol con mínimo privilegio y separación de funciones en las salidas de controlados.
El prototipo interactivo, con cuatro perfiles, se evaluó con una revisión heurística y mejoró en su segunda
versión. Quedan por confirmar con el cliente las tecnologías marcadas como propuesta. La construcción sigue
en seis sprints hasta la entrega del 1 de diciembre de 2026. Como el cronograma no tiene holgura, ante atrasos
se recorta primero HU-12 y se protege HU-08.

10. REFERENCIAS
• Decreto Supremo N° 466. (1984). Reglamento de farmacias, droguerías, almacenes farmacéuticos,
botiquines y depósitos autorizados. Ministerio de Salud de Chile.
• Decreto Supremo N° 404. (1983). Reglamento de estupefacientes, y Decreto Supremo N° 405.
(1983). Reglamento de productos psicotrópicos. Ministerio de Salud de Chile.
• Ley 19.628. (1999). Sobre protección de la vida privada, y Ley 21.719. (2024). Regula la protección
y el tratamiento de los datos personales. Congreso Nacional de Chile.
• Ley 20.584. (2012). Regula los derechos y deberes que tienen las personas en relación con acciones
vinculadas a su atención en salud. Congreso Nacional de Chile.
• Ley 21.459. (2022). Establece normas sobre delitos informáticos, y Ley 21.663. (2024). Marco de
ciberseguridad. Congreso Nacional de Chile.
• ISO/IEC. (2017). ISO/IEC 12207: Procesos del ciclo de vida del software; ISO/IEC. (2023). ISO/IEC
25010: Modelo de calidad del producto; e ISO/IEC. (2011). ISO/IEC 27034: Seguridad en
aplicaciones.
• Kruchten, P. (1995). The 4+1 view model of architecture. IEEE Software, 12(6), 42–50.
• OWASP Foundation. (2021). OWASP Top 10: Los diez riesgos más críticos de seguridad en
aplicaciones web.
• Schwaber, K., & Sutherland, J. (2020). La Guía de Scrum. Scrum.org.
• Laravel. (s. f.). Laravel 13.x Documentation. https://laravel.com/docs/13.x
• Amazon Web Services. (s. f.). Documentación de AWS: Amazon VPC, Amazon RDS, Amazon S3 y AWS
KMS. https://docs.aws.amazon.com

11. ANEXOS
11.1 Prototipos
11.1.1 Prototipo interactivo
Link Figma: Prototipo Interactivo
Imágenes:
Login:

Dashboard Administrador:

Usuarios Administrador:

Productos Administrador:

Inventario Administrador

Pedidos Administrador:

Libro de Controlados Administrador:

Reportes Administrador:

Auditoría Administrador:

Dashboard Técnico Farmacéutico:

Mostrador Técnico Farmacéutico:

Recepción de remesas Técnico Farmacéutico:

Inventario Técnico Farmacéutico:

Entrega a terceros Técnico Farmacéutico:

Carro Paro y Unidosis Técnico Farmacéutico:

Dashboard Vendedor:

Mostrador Vendedor:

Dashboard Químico Farmacéutico:

Autorizaciones Químico Farmacéutico:
Mostrador Químico Farmacéutico:

Libro de Controlados Químico Farmacéutico:
Inventario Químico Farmacéutico:

Carro Paro y Unidosis Químico Farmacéutico:
Reportes Químico Farmacéutico:

11.1.2 Prototipo Responsive
Login Tablet:

Dashboard Tablet:

Reportes Tablet:

11.2 Cronograma
