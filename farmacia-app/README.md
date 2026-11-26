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
| Inventario físico y diferencias | `app/Http/Controllers/InventarioFisicoController.php` y `app/Services/InventarioFisicoService.php` |
| Pérdidas, Kardex e inventario histórico | `app/Http/Controllers/ExistenciaController.php`, `app/Services/KardexService.php` y `app/Http/Controllers/ReporteController.php` |
| Mostrador y comprobante simulado | `app/Http/Controllers/MostradorController.php`, `app/Services/DispensacionService.php` y `app/Services/ComprobanteSimuladoService.php` |
| Carro de Paro y unidosis | `app/Http/Controllers/CarroParoController.php`, `app/Services/CarroParoService.php` y `app/Services/UnidosisService.php` |
| Eventos de auditoría | `app/Services/AuditLogger.php` |
| Aviso y expiración de sesión | `resources/js/session-idle.js` |
| Formato de RUT en navegador y servidor | `resources/js/form-validation.js` y `app/Rules/ChileanRut.php` |

## Reglas que conviene conocer

- El RUT se normaliza y valida también en el servidor. Tras cinco intentos fallidos, la cuenta se bloquea 15 minutos.
- Una sesión inactiva dura 15 minutos y muestra un aviso al minuto 14. Las pestañas sincronizan la actividad.
- El código de barras y el SKU son identificadores distintos. El formulario genera un SKU si no se indica; el precio inicial es un valor de compra referencial y no calcula el importe de la entrega. Las familias iniciales son Medicamentos, Dispositivos médicos e Insumos dentales; las categorías previas se conservan sin reclasificar sus productos.
- El stock pertenece a un lote, un establecimiento y una ubicación: bodega o vitrina. Los lotes vencidos se excluyen del stock disponible y se consultan en el apartado de vencidos. Desactivar un producto conserva su historial y evita nuevas operaciones con él.
- FEFO propone el lote vigente que vence primero. El traspaso valida cantidad y vencimiento y registra movimientos y auditoría en una transacción.
- La consulta de existencias y el inventario físico son flujos distintos. Una toma física se abre por producto, establecimiento y ubicación; guarda el stock y último movimiento de cada lote, admite conteos parciales y exige revisión antes de confirmar. Si el stock o sus movimientos cambiaron, se rechaza la toma desactualizada. Diferencias de productos controlados o inactivos quedan para revisión, sin ajuste automático.
- Una disminución puede registrarse expresamente como pérdida, con motivo y movimiento `perdida_salida`. La corrección directa exige la cantidad anterior; la toma física registra la clasificación por lote. Kardex permite consultar entradas, salidas y pérdidas, y exportar movimientos o inventario histórico. El saldo histórico se reconstruye desde los movimientos: una conciliación actual favorable no demuestra que toda la historia esté completa.
- Las operaciones sobre medicamentos controlados requieren el flujo de autorización y la trazabilidad del libro correspondiente.
- Los pedidos consideran el mínimo, el stock vigente y los pedidos emitidos pendientes. Criterio provisional pendiente de validación: objetivo igual al mayor entre mínimo, consumo de los últimos 30 días y máximo opcional. Los lotes comerciales se redondean hacia arriba; el administrador revisa y confirma las cantidades.
- Marcar un pedido como recibido o cancelado deja de contarlo como pendiente, pero no modifica el stock ni registra una remesa. La orden PDF usa una plantilla provisional pendiente de validación con el cliente.
- Las remesas permiten registrar una guía con productos y lotes, exigir una observación ante diferencias y actualizar el stock de bodega con movimientos y auditoría. Su aceptación funcional está pendiente.
- El mostrador registra entregas gratuitas con cuota de un programa habilitado y emite un comprobante simulado `SIM-`; no se conecta a un proveedor de boleta electrónica. Su vista de impresión prepara dos copias, cliente y atención, con folio, paciente, receta, producto, lote y cantidad, sin precio ni total. El navegador abre el diálogo de impresión. Los códigos GES, AUGE y CRONICO habilitados en `config/dispensacion.php` deben confirmarse contra el catálogo utilizado.
- Los controlados, recetas de retención y excesos justificados quedan pendientes hasta que un químico farmacéutico distinto los autorice. Las salidas controladas se registran en el libro y sus correcciones se agregan como nuevos asientos.
- Antes de dispensar se necesita registrar los productos prescritos. Técnico y químico pueden completar el detalle incluso si la receta está vencida o aún no está vigente; esas recetas no se pueden dispensar. Pueden corregir el detalle solo antes de que exista cualquier dispensación vinculada, incluida una pendiente; la auditoría registra los productos anteriores y nuevos. Las recetas antiguas quedan sin detalle hasta que se registre: no se deducen productos de movimientos anteriores.
- Un químico puede registrar una apertura de libro por producto antes de la primera salida. Para conciliar un descuadre confirma con contraseña el saldo y el stock observados, indica un motivo y selecciona un lote de referencia; puede asociar una remesa del mismo lote. El ajuste es global y esas referencias no prueban por sí solas la causa. Los productos históricos sin apertura conservan una referencia provisional. Las alertas anteriores permanecen para revisión administrativa.
- Los carros de Paro y tratamiento reciben productos activos no controlados desde bodega o vitrina mediante traslados FEFO por lote, con movimientos `carro_salida`, identificador de solicitud y auditoría. El mínimo de stock se evalúa para el grupo de producto, carro y establecimiento; los vencimientos se controlan por lote. La reposición manual está deshabilitada y los registros anteriores sin lote se conservan para consulta. Los ajustes requieren motivo y cantidad anterior. Las unidosis descuentan stock FEFO y conservan los datos del rótulo; las de medicamentos controlados esperan autorización farmacéutica y generan una salida vinculada al libro.

Para cargar una muestra optativa en desarrollo, ejecuta `docker compose exec app php artisan db:seed --class=DemoMostradorSeeder --no-interaction`. La muestra no modifica registros existentes y permite buscar el RUT `12.345.678-5` en Mostrador con una cuenta de vendedor, técnico o químico farmacéutico.

Para añadir ejemplos ficticios AUGE y crónico, después ejecuta `docker compose exec app php artisan db:seed --class=DemoProgramasSeeder --no-interaction`. Los datos y el período de sus cuotas son de demostración y no representan una consulta a registros o canastas oficiales. Consulta [Usuarios de prueba](../USUARIOS%20DE%20PRUEBA.md) para los RUT de ejemplo.

`DemoEscenariosSeeder` crea ejemplos independientes con lotes vencidos, próximos a vencer y vigentes. En desarrollo o pruebas se ejecuta con `docker compose exec app php artisan db:seed --class=DemoEscenariosSeeder --no-interaction`; requiere un usuario activo y no modifica registros cuando detecta colisiones. Fuera de esos ambientes queda bloqueado por defecto: para una simulación autorizada requiere `CESFAM_DEMO_ESCENARIOS_UNA_VEZ=1` en el proceso puntual de ejecución. No guardes esa variable en la configuración permanente del servicio.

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

La prueba de concurrencia de alertas del carro se ejecuta por separado con `vendor/bin/phpunit tests/Concurrency/CarroAlertasConcurrentesTest.php`. Requiere un MySQL **descartable**, accesible en `127.0.0.1`, con una base llamada `cesfam_carro_pruebas`, variables `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` y `CESFAM_TEST_MYSQL_DESCARTABLE=1`. La prueba ejecuta `migrate:fresh` y elimina todas las tablas de esa base; nunca la apuntes a una base que contenga información que debas conservar. El servidor de prueba debe permitir la creación de los triggers del libro de controlados.

Una prueba aislada con MySQL y 20 clientes durante un minuto completó 266 dispensaciones sin errores, con p95 de 851 ms; se comprobaron stock, cuota y comprobantes. ZAP analizó pasivamente 21 vistas autenticadas de los cuatro roles. Los resultados y sus límites están en la [matriz de resultados](RESULTADOS-DE-PRUEBAS.md). La medición en AWS no se realizó. Para la demo, el equipo cerró la revisión de ZAP con el alcance registrado y descartó las pruebas en Chrome, Edge y Firefox; esas pruebas no se consideran realizadas.

En la revisión del 14 de noviembre de 2026, `composer audit --locked` informó el aviso de baja gravedad `GHSA-63hm-g96r-2m2q` para la versión instalada de Laravel. La actualización requiere verificarse antes de aplicarla; no se debe interpretar el resultado de las pruebas como una auditoría de seguridad completa.

## Herramientas

Laravel 13 y PHP implementan MVC; Blade entrega las vistas. MySQL y Docker se usan en desarrollo local. Vite, Tailwind y Alpine son herramientas de la implementación; en el arranque habitual se entregan archivos compilados, sin servidor de Vite. Para el alcance y las decisiones de infraestructura, revisa el [informe consolidado](../PROYECTO%20CESFAM%20-%20CONTEXTO%20COMPLETO.md).
