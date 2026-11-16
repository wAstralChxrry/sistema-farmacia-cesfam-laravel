# Guía técnica · Farmacia CESFAM

Esta carpeta contiene la aplicación Laravel. El [README principal](../README.md) resume el proyecto y su estado.

## Arranque con Docker

Requisitos: Docker Engine en WSL 2 o Docker Desktop con Compose. Ejecuta estos comandos desde `farmacia-app/`, en WSL o Git Bash:

```bash
cp .env.example .env
docker compose up -d --build app
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Esto prepara una copia nueva. **Conserva el `.env` y la clave existentes** si ya trabajas en el proyecto. Abre [localhost:8010](http://localhost:8010/login). Docker expone la web en el puerto local 8010 y MySQL en el 3308.

### Primer administrador

En una base nueva, edita el `.env` local y define estos valores ficticios:

```dotenv
CESFAM_ADMIN_RUT=<RUT ficticio válido>
CESFAM_ADMIN_PASSWORD=<contraseña de al menos 12 caracteres>
CESFAM_ADMIN_PHONE=<teléfono ficticio>
CESFAM_ADMIN_NAME=<nombre opcional>
```

Después ejecuta:

```bash
docker compose exec app php artisan db:seed --no-interaction
```

El seeder usa esos datos para crear el primer administrador. No subas el `.env` ni compartas credenciales.

### Actualizar una copia existente

Desde la raíz del repositorio, verifica primero que no tengas cambios sin guardar y actualiza `main`:

```bash
git status
git switch main
git pull --ff-only origin main
cd farmacia-app
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan migrate
```

Las migraciones actualizan la **estructura de tu base local**; no copian los registros de otro integrante. Si cambian archivos de interfaz, recompila y copia los recursos al volumen que usa Nginx:

```bash
docker compose run --rm --no-deps vite sh -c "npm ci && npm run build"
docker compose cp ./public/build/. app:/var/www/html/public/build/
```

Para detener los servicios, ejecuta `docker compose down`. No agregues `-v`: esa opción borra los volúmenes, incluida la base de datos.

La imagen configura PHP con 512 MB por proceso para la exportación PDF. Si ya estaba construida antes de este cambio, reconstruye la imagen con `docker compose up -d --build` para aplicar la configuración. Esto no elimina los volúmenes de datos. El PDF se limita a 1.000 filas; ajusta los filtros para reportes mayores. Queda pendiente medir el uso de memoria y el rendimiento con varios usuarios en AWS.

## Mapa del código

| Carpeta | Contenido |
| --- | --- |
| `routes/` | Rutas y acceso por rol y permiso. |
| `app/Http/` | Controladores, validación de solicitudes y middleware. |
| `app/Services/` | Reglas de acceso, inventario, usuarios y auditoría. |
| `app/Rules/` y `app/Policies/` | Validación del RUT y autorización de usuarios. |
| `app/Models/` | Modelos y relaciones de usuarios, roles y auditoría. |
| `resources/views/` y `resources/js/` | Vistas Blade, componentes y comportamiento del navegador. |
| `database/migrations/` | Tablas, claves y cambios de estructura. |
| `tests/` | Pruebas de reglas, rutas y flujos. |

**Lectura rápida de un flujo:** una ruta comprueba el acceso, el controlador valida la solicitud, el servicio aplica la regla de negocio y la base conserva los datos y movimientos. Algunas consultas y validaciones aún viven en controladores.

### Dónde empezar

| Si necesitas revisar... | Archivo |
| --- | --- |
| Rutas del sistema y permisos | `routes/web.php` y `routes/auth.php` |
| Acceso y bloqueo de cuenta | `app/Http/Requests/Auth/LoginRequest.php` y `app/Services/LoginAttemptService.php` |
| Usuarios y protección del último administrador | `app/Services/UserManagementService.php` y `app/Policies/UserPolicy.php` |
| Productos y categorías | `app/Http/Controllers/CatalogoController.php` |
| Stock inicial y correcciones | `app/Http/Controllers/ExistenciaController.php` |
| Consulta FEFO y traspasos | `app/Http/Controllers/InventarioController.php` y `app/Services/InventarioService.php` |
| Mostrador y comprobante simulado | `app/Http/Controllers/MostradorController.php`, `app/Services/DispensacionService.php` y `app/Services/ComprobanteSimuladoService.php` |
| Carro de Paro y unidosis | `app/Http/Controllers/CarroParoController.php`, `app/Services/CarroParoService.php` y `app/Services/UnidosisService.php` |
| Eventos de auditoría | `app/Services/AuditLogger.php` |
| Aviso y expiración de sesión | `resources/js/session-idle.js` |
| Formato de RUT en navegador y servidor | `resources/js/form-validation.js` y `app/Rules/ChileanRut.php` |

## Reglas que conviene conocer

- El RUT se normaliza y valida también en el servidor. Tras cinco intentos fallidos, la cuenta se bloquea 15 minutos.
- Una sesión inactiva dura 15 minutos y muestra un aviso al minuto 14. Las pestañas sincronizan la actividad.
- El código de barras es único. El stock pertenece a un lote, un establecimiento y una ubicación: bodega o vitrina.
- FEFO propone el lote vigente que vence primero. El traspaso valida cantidad y vencimiento y registra movimientos y auditoría en una transacción.
- Las operaciones sobre medicamentos controlados requieren el flujo de autorización y la trazabilidad del libro correspondiente.
- Los pedidos consideran el mínimo, el stock vigente y los pedidos emitidos pendientes. Criterio provisional pendiente de validación: objetivo igual al mayor entre mínimo, consumo de los últimos 30 días y máximo opcional. Los lotes comerciales se redondean hacia arriba; el administrador revisa y confirma las cantidades.
- Marcar un pedido como recibido o cancelado deja de contarlo como pendiente, pero no modifica el stock ni registra una remesa. La orden PDF usa una plantilla provisional pendiente de validación con el cliente.
- Las remesas permiten registrar una guía con productos y lotes, exigir una observación ante diferencias y actualizar el stock de bodega con movimientos y auditoría. Su aceptación funcional está pendiente.
- El mostrador registra entregas gratuitas con cuota de un programa habilitado y emite un comprobante simulado `SIM-`; no se conecta a un proveedor de boleta electrónica. Los códigos GES, AUGE y CRONICO habilitados en `config/dispensacion.php` deben confirmarse contra el catálogo utilizado.
- Los controlados, recetas de retención y excesos justificados quedan pendientes hasta que un químico farmacéutico distinto los autorice. Las salidas controladas se registran en el libro y sus correcciones se agregan como nuevos asientos.
- Antes de dispensar se necesita registrar los productos prescritos. Las recetas antiguas quedan sin detalle hasta que un técnico o químico lo registre; no se deducen productos de los movimientos anteriores.
- Un químico puede registrar una apertura de libro por producto antes de la primera salida. Para conciliar un descuadre confirma con contraseña el saldo y el stock observados, indica un motivo y selecciona un lote de referencia; puede asociar una remesa del mismo lote. El ajuste es global y esas referencias no prueban por sí solas la causa. Los productos históricos sin apertura conservan una referencia provisional. Las alertas anteriores permanecen para revisión administrativa.
- Los carros de Paro y tratamiento registran sus insumos por separado, con reposiciones y ajustes con responsable y fecha. La revisión de alertas también evalúa sus insumos. Las unidosis descuentan stock FEFO y conservan los datos del rótulo; las de medicamentos controlados esperan autorización farmacéutica y generan una salida vinculada al libro.

Para cargar una muestra optativa en desarrollo, ejecuta `docker compose exec app php artisan db:seed --class=DemoMostradorSeeder --no-interaction`. La muestra no modifica registros existentes y permite buscar el RUT `12.345.678-5` en Mostrador con una cuenta de vendedor, técnico o químico farmacéutico.

Para añadir ejemplos ficticios AUGE y crónico, después ejecuta `docker compose exec app php artisan db:seed --class=DemoProgramasSeeder --no-interaction`. Los datos y el período de sus cuotas son de demostración y no representan una consulta a registros o canastas oficiales. Consulta [Usuarios de prueba](../USUARIOS%20DE%20PRUEBA.md) para los RUT de ejemplo.

## Base de datos

Las migraciones son la forma habitual de crear o actualizar la estructura. `database/esquema_mysql.sql` reúne el esquema y permisos iniciales **para importar en una base MySQL vacía**; no actualiza una base existente y no incluye usuarios ni datos operacionales.

El archivo SQL incluye las migraciones, roles y permisos vigentes al generarlo. Después de importarlo en una base vacía, ejecuta `php artisan migrate` para aplicar cualquier migración posterior. No contiene cuentas ni datos de pacientes.

El MER del informe usa `usuarios` y `auditoria_log`; el código conserva los nombres Laravel `users` y `audit_events`. También existen diferencias de nombres y longitudes de campos. Los disparadores del libro impiden `UPDATE` y `DELETE`, pero requieren privilegios apropiados y no reemplazan la seguridad de la base.

La demo en AWS usa RDS y migraciones; la configuración y sus límites están en [Preparación para AWS](PREPARACION-AWS.md). No importes el SQL sobre una base con tablas existentes.

Las respuestas de la aplicación incluyen protección contra inserción en marcos y `nosniff`. La CSP usa un nonce para los scripts de las vistas; conserva `unsafe-eval` y estilos en línea por compatibilidad con Alpine, por lo que aún requiere endurecimiento. La configuración PHP y Nginx oculta la versión de PHP al reconstruir la imagen. En la demo se observaron HTTPS y cookies seguras; queda pendiente una revisión integral de la CSP y la configuración del proxy.

Los respaldos de terceros usan `TERCEROS_DISK=local` por defecto. Para archivos nuevos en AWS se puede configurar `TERCEROS_DISK=s3` junto con un bucket privado, IAM de mínimo privilegio y cifrado. Cada registro conserva su disco: cambiar la configuración no traslada los archivos locales existentes. Deben migrarse y verificarse por separado. El `compose.yaml` es solo para desarrollo y no debe usarse directamente como configuración de producción en EC2.

## Pruebas y calidad

La [matriz de resultados](RESULTADOS-DE-PRUEBAS.md) relaciona los casos del informe con la evidencia disponible y las comprobaciones pendientes.

Las pruebas usan una base aislada; no las apuntes a una base con datos de trabajo. Con el PHP local del proyecto, desde `farmacia-app/` en PowerShell:

```powershell
..\.tools\php.cmd vendor/phpunit/phpunit/phpunit --filter Hu01
..\.tools\php.cmd vendor/phpunit/phpunit/phpunit --filter Hu02
..\.tools\php.cmd vendor/phpunit/phpunit/phpunit --filter Hu03
..\.tools\composer.cmd audit --no-interaction
```

La suite usa SQLite en memoria en `phpunit.xml`. En Docker deben sobrescribirse explícitamente las variables de base de datos y ajustar la memoria para PDF; consulta el comando comprobado en la [guía de pruebas](../GUIA%20PRUEBAS%20ZAP%20Y%20CARGA.md). Las pruebas automatizadas no sustituyen las pruebas de rendimiento, seguridad y compatibilidad previstas en el informe. No apuntes las pruebas a una base de trabajo.

Una prueba aislada con MySQL y 20 clientes durante un minuto completó 266 dispensaciones sin errores, con p95 de 851 ms; se comprobaron stock, cuota y comprobantes. ZAP analizó pasivamente 21 vistas autenticadas de los cuatro roles. Los resultados y sus límites están en la [matriz de resultados](RESULTADOS-DE-PRUEBAS.md). La medición en AWS no se realizó. Para la demo, el equipo cerró la revisión de ZAP con el alcance registrado y descartó las pruebas en Chrome, Edge y Firefox; esas pruebas no se consideran realizadas.

En la revisión del 14 de noviembre de 2026, `composer audit --locked` informó el aviso de baja gravedad `GHSA-63hm-g96r-2m2q` para la versión instalada de Laravel. La actualización requiere verificarse antes de aplicarla; no se debe interpretar el resultado de las pruebas como una auditoría de seguridad completa.

## Herramientas

Laravel 13 y PHP implementan MVC; Blade entrega las vistas. MySQL y Docker se usan en desarrollo local. Vite, Tailwind y Alpine son herramientas de la implementación; en el arranque habitual se entregan archivos compilados, sin servidor de Vite. Para el alcance y las decisiones de infraestructura, revisa el [informe consolidado](../PROYECTO%20CESFAM%20-%20CONTEXTO%20COMPLETO.md).
