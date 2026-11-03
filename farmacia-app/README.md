# Farmacia Asistencial CESFAM

Aplicación académica para simular la gestión de una farmacia asistencial CESFAM con datos ficticios. Este repositorio contiene el código Laravel; las evaluaciones y el mapa detallado de requisitos se conservan en la raíz autorizada `Eva 3`.

## Fuente de verdad y límites

- Lee primero `../PROYECTO CESFAM - CONTEXTO COMPLETO.md` para objetivo, decisiones y contexto consolidado de Eva 1 y Eva 2.
- El mapa de navegación del informe aprobado está en `../.agents/skills/cesfam-farmacia-project/references/project-blueprint.md`; consulta el PDF Eva 2 original para diagramas y capturas.
- Laravel 13/PHP y MVC son la base tecnológica. El desarrollo actual es local. No se han aprovisionado recursos AWS; las tecnologías marcadas como propuesta en el informe no se consideran decisiones confirmadas.
- Trabaja solo en esta carpeta y en las herramientas locales bajo `../.tools/`. No instales runtimes o skills globalmente y no busques en carpetas vecinas.
- Usa exclusivamente datos ficticios. No subas `.env`, claves, datos personales ni credenciales de demostración a Git.

## Arquitectura y diferencias con Eva 2

El informe organiza Laravel en presentación (`resources/views`, Blade), aplicación (`routes` y `app/Http`), dominio (`app/Services` y `app/Policies`) y persistencia (`app/Models` y `database`). Las consultas de usuarios e historial están en `UserDirectoryService`; los controladores coordinan la solicitud y las vistas reciben datos preparados.

Laravel/PHP con MVC, Blade, HTML y CSS son tecnologías definidas en el informe. Vite, Tailwind y Alpine son herramientas añadidas en esta implementación, no decisiones identificadas como definidas en Eva 2. Vite compila los archivos CSS y JavaScript; en el arranque Docker habitual Nginx entrega los archivos compilados y no es necesario ejecutar el servidor de Vite. La configuración Docker es para desarrollo local; la infraestructura AWS sigue pendiente.

**Datos de HU-01:** las tablas `roles`, `permisos` y `rol_permiso` están relacionadas con `users.role_id`; el usuario guarda `failed_attempts` y `locked_until`. La autorización de los módulos actuales consulta los permisos de dashboard, usuarios y consulta de controlados. Los permisos de módulos futuros se incorporarán con sus historias. Se conservan los nombres Laravel `users` y `audit_events`, en vez de `usuarios` y `auditoria_log` del MER; la estructura de auditoría también debe contrastarse al desarrollar los demás módulos.

## Estado de implementación

Actualizado al 2 de noviembre de 2026:

- **HU-01:** implementada en código; el usuario aceptó la interfaz el 2 de noviembre de 2026. La aceptación funcional completa sigue pendiente. Incluye acceso por RUT/contraseña, roles y navegación por rol, administración de usuarios, desactivación/reactivación con historial, auditoría y rechazo de cuentas desactivadas. Los permisos de módulos todavía no implementados no se consideran terminados.
- El bloqueo por RUT tras cinco intentos dura 15 minutos, como indica el informe. La sesión está configurada para 15 minutos de inactividad e incluye un aviso al minuto 14 con opción de continuar; el desplazamiento con la rueda del mouse cuenta como actividad y las pestañas sincronizan la renovación.
- El catálogo permite indicar opcionalmente la forma farmacéutica con sugerencias o texto libre y registrar la concentración con su unidad tal como aparece en el envase; se muestran también al seleccionar existencias. Es una mejora de implementación que no fija unidades ni realiza conversiones.
- Los formularios de acceso y usuarios formatean el RUT al escribir; el servidor valida RUT, duplicados, teléfono, rol y contraseña. La confirmación de contraseña y el teléfono informan errores en el navegador.
- Los accesos denegados se registran y el administrador puede verlos en Usuarios > Historial del usuario. El módulo global de Auditoría aún no está implementado. La página 404 está personalizada.
- `/controlados` es una pantalla protegida placeholder. No es el libro de controlados y no completa HU-08.
- **HU-02:** implementación y pruebas técnicas completas; pendiente de revisión y aceptación funcional. Hay creación y edición de productos, creación y edición de categorías, búsqueda, código de barras único y acceso restringido al Administrador. Incluye consulta de totales por categoría y registro inicial por lote, establecimiento y ubicación, con movimiento de stock. Cada combinación tiene un solo registro inicial; los errores se corrigen mediante un movimiento con motivo y auditoría, conservando el historial. Las correcciones de medicamentos controlados quedan bloqueadas hasta implementar el flujo de autorización de HU-08; tampoco se permite cambiar la clasificación controlada de productos con lotes. Las recepciones y traspasos corresponden a historias posteriores. El flujo de categoría, producto y stock inicial se revisó en Chromium con una base aislada; el botón de nuevo producto se comprobó en escritorio y móvil. La revisión funcional con el compañero y la aceptación final siguen pendientes. HU-03 a HU-12 siguen pendientes.
- En la base Docker de esta máquina se creó un Administrador ficticio para acceso local. Cada base nueva necesita su propio usuario inicial; las credenciales no se guardan en el repositorio.
- Comprobaciones de HU-01: dieciocho pruebas Feature con 124 aserciones aprobaron en SQLite aislado; catorce de ellas también aprobaron previamente en MySQL aislado, incluyendo migración/reversión, conservación de usuario y auditoría, permisos y bloqueo. Antes de migrar la base Docker se restauraron respaldos en MySQL aislado y se contrastaron usuarios y auditoría; después se comprobó el login y la pantalla de usuarios en Chromium. Cinco pruebas JavaScript verificaron aviso, renovación, expiración, desplazamiento y sincronización entre pestañas con tiempo simulado. Pint y la compilación frontend aprobaron. En Chromium con reloj real y base aislada, el aviso apareció a los 840,1 s y la redirección a los 900,3 s; luego se rechazó el acceso a la página protegida. El usuario aceptó la interfaz; la aceptación funcional completa, Dusk, ZAP y k6 siguen pendientes.
- La interfaz usa iconos vectoriales y no debe incorporar emojis; el favicon SVG está en `public/favicon.svg`.

Revisión de HU-02: 28 pruebas de HU-01 y HU-02 con 243 aserciones aprobaron en SQLite y MySQL aislados; el recorrido con categoría, producto y stock en bodega y vitrina se comprobó en Chromium con datos ficticios. Tras el ajuste visual final, HU-02 pasó 10 pruebas y 119 aserciones en SQLite. El lector de código de barras se simuló como teclado; el usuario decidió posponer la prueba física. Una corrección de stock conserva su motivo y movimiento. La historia aún requiere aceptación funcional.

## Rama y siguiente paso

El repositorio de GitHub es privado. HU-01 está en la rama `hu-01-usuarios-y-acceso` y en el [pull request #2](https://github.com/wAstralChxrry/sistema-farmacia-cesfam-laravel/pull/2), fusionado en `main`. La revisión funcional completa y la revisión con el compañero están pendientes. La documentación posterior a HU-01 se registra en un commit adicional.

HU-02 está implementada para revisión: productos, categorías y consulta de stock por categoría y ubicación. El registro inicial único por lote, establecimiento y ubicación admite correcciones trazadas. La prueba física del lector fue pospuesta por el usuario. La siguiente historia de desarrollo es HU-03, inventario por lote y FEFO, que aún no está implementada.

Para colaborar, revisar los cambios antes de acordar su fusión y trabajar en ramas descriptivas sin el prefijo `codex/`. Escribir los mensajes de commit en español. No subir `.env`, claves, respaldos ni credenciales.

## Esquema de base de datos y archivo SQL

Las tablas del MER de las tres capturas están creadas en la base Docker local, junto con las tablas internas de Laravel. La existencia de las tablas no significa que estén implementadas las historias de dispensación, recepción, reportes u otras pendientes. Se conservan `users` y `audit_events` como nombres Laravel y hay diferencias de longitudes y nombres de algunos campos respecto al MER. Los campos `entidad` y `entidad_id` identifican la entidad en auditoría cuando se conoce; los eventos antiguos sin identificación verificable quedan con esos campos vacíos. Los movimientos disponen de `referencia_tipo` y `referencia_id`, que quedan nulos si no hay documento de origen.

`database/esquema_mysql.sql` es una exportación de estructura para una **base MySQL vacía seleccionada previamente**. Incluye las tablas, relaciones, índices, disparadores, registro de migraciones y configuración mínima de roles/permisos, sin cuentas ni datos operacionales. No sirve para actualizar una base existente. Se importó y contrastó en MySQL aislado. No contiene credenciales ni crea la cuenta Administradora: la conexión, APP_KEY y el usuario inicial se configuran aparte. Antes de usarlo en RDS se deben comprobar versión, permisos de migración y creación de triggers y configuración de registro binario; no se ha desplegado ni validado en AWS.

En Docker de desarrollo, MySQL usa `log_bin_trust_function_creators=1` para instalar los disparadores del libro; es una configuración local, no una recomendación automática para producción. Los disparadores impiden UPDATE y DELETE, pero no sustituyen privilegios mínimos ni protegen frente a una cuenta que pueda eliminarlos o alterar tablas. Para evitar huérfanos, la cuenta que quede como DEFINER de los triggers debe mantenerse existente. En local los disparadores usan la cuenta administrativa persistente.

La migración se probó sobre una copia restaurada y se contrastaron conteos y huellas de usuarios, auditoría, existencias y movimientos antes de aplicarla. En SQLite y MySQL aislados pasaron 35 pruebas con 413 aserciones. El usuario decidió posponer la prueba de la pistola física; la aceptación funcional y las reglas de negocio de historias futuras siguen pendientes.

## Requisitos locales

Las herramientas están dentro de `../.tools/` y dependencias de Node dentro de `node_modules/`.

- PHP 8.4.26: `..\.tools\php.cmd`
- Composer 2.10.3: `..\.tools\composer.cmd`
- MySQL 8.4.11: servidor local en `127.0.0.1:3307`, base `cesfam_farmacia`
- Laravel Boost 2.10.3 y los paquetes PHP/Node del proyecto ya instalados

No es necesario instalar nada globalmente para iniciar el entorno preparado.

## Iniciar la aplicación

Abre PowerShell en la raíz `Eva 3` y arranca MySQL:

```powershell
.\.tools\mysql\start.ps1
```

En otra terminal, entra a `farmacia-app` e inicia Laravel:

```powershell
cd .\farmacia-app
..\.tools\php.cmd artisan serve --host=127.0.0.1 --port=8000
```

Abre <http://127.0.0.1:8000/login>. Si estás trabajando en archivos frontend y necesitas recarga en caliente, inicia `npm run dev` en una tercera terminal desde `farmacia-app`. Para apagar, usa Ctrl+C en las terminales de Laravel/Vite y ejecuta `.\.tools\mysql\stop.ps1` desde `Eva 3`.

## Iniciar con Docker (recomendado para colaborar)

El entorno Docker de desarrollo usa PHP-FPM, Nginx y MySQL 8.4; Vite con recarga en caliente está disponible de forma opcional. Funciona con Docker Engine en Ubuntu/WSL 2 o Docker Desktop con integración WSL 2. Docker publica el sitio solo en `127.0.0.1:8010`, MySQL solo en `127.0.0.1:3308`, y Vite opcional en `127.0.0.1:5173`; estos puertos evitan chocar con el servidor local 8000 y MySQL local 3307. Las credenciales escritas en `compose.yaml` son ficticias y exclusivas de la base de desarrollo local. No las uses en AWS.

Requisitos: Docker Engine y el plugin Compose (`docker compose version`), o Docker Desktop con backend WSL 2. Conserva el archivo `farmacia-app/.env` local, que no se sube a Git. En una copia nueva, créalo desde el ejemplo antes de iniciar:

```bash
cp .env.example .env
```

Desde `farmacia-app/`, inicia los servicios:

```bash
docker compose config
docker compose up -d --build
docker compose ps
```

La primera construcción descarga imágenes e instala dependencias; puede tardar varios minutos. Si `APP_KEY` está vacío en `.env`, genéralo una sola vez cuando MySQL esté saludable:

```bash
docker compose exec app php artisan key:generate
```

No vuelvas a generar la clave en un entorno con datos existentes, porque invalida datos cifrados y sesiones. Luego prepara el esquema y abre <http://localhost:8010/login>:

```bash
docker compose exec app php artisan migrate
```

Para activar la recarga de frontend, inicia el servicio opcional de Vite:

```bash
docker compose --profile frontend up -d vite
```

En carpetas de Windows montadas en WSL, Vite puede responder lentamente. Para detenerlo y volver a usar los archivos compilados, ejecuta `docker compose stop vite`. Si cambian `composer.json` o `composer.lock`, actualiza dependencias con `docker compose exec app composer install`. Tras compilar frontend con `npm run build`, copia los archivos a su volumen Docker con `docker compose cp ./public/build/. app:/var/www/html/public/build/`.

Si Vite se detuvo de forma abrupta y Laravel sigue intentando acceder al puerto 5173, comprueba que el servicio Vite esté detenido y retira el archivo temporal `public/hot`; Laravel volverá a usar los archivos compilados.

Para detener los contenedores sin borrar la base local:

```bash
docker compose down
```

No agregues `-v` salvo que quieras borrar deliberadamente el volumen de MySQL y todos los datos de esa base local. Para ver registros, ejecuta `docker compose logs -f app web db vite`.

## Crear el primer Administrador

El seeder crea el usuario inicial únicamente si configuras los valores localmente. Edita `farmacia-app/.env` (está ignorado por Git) y define:

```dotenv
CESFAM_ADMIN_RUT=<RUT ficticio válido para pruebas>
CESFAM_ADMIN_PASSWORD=<contraseña local de prueba>
CESFAM_ADMIN_PHONE=<teléfono ficticio>
CESFAM_ADMIN_NAME=<nombre ficticio opcional>
```

Usa valores ficticios y no pegues aquí ni compartas la contraseña. Luego, desde `farmacia-app/`, ejecuta:

```powershell
..\.tools\php.cmd artisan db:seed --no-interaction
```

El seeder valida el RUT y no imprime la contraseña. Inicia sesión con el RUT y contraseña que configuraste. Si no se han definido las variables requeridas, el seeder no inventa credenciales.

## Comandos de mantenimiento

Desde `farmacia-app/`, usa el PHP local para Artisan:

```powershell
..\.tools\php.cmd artisan route:list --except-vendor
..\.tools\php.cmd artisan migrate:status
```

El proyecto aplica las migraciones existentes al entorno local; antes de crear migraciones o cambiar reglas, consulta el blueprint y mantén los requisitos trazables a su HU/CP/RF/RNF. La estrategia de pruebas aprobada está descrita en el blueprint. Ejecutar una compilación o listar rutas no sustituye pruebas funcionales ni aceptación.
