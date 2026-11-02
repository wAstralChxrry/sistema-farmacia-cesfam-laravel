# Farmacia Asistencial CESFAM

Aplicación académica para simular la gestión de una farmacia asistencial CESFAM con datos ficticios. Este repositorio contiene el código Laravel; las evaluaciones y el mapa detallado de requisitos se conservan en la raíz autorizada `Eva 3`.

## Fuente de verdad y límites

- Lee primero `../PROYECTO CESFAM - CONTEXTO COMPLETO.md` para objetivo, decisiones y contexto consolidado de Eva 1 y Eva 2.
- El mapa de navegación del informe aprobado está en `../.agents/skills/cesfam-farmacia-project/references/project-blueprint.md`; consulta el PDF Eva 2 original para diagramas y capturas.
- Laravel 13/PHP y MVC son la base tecnológica. El desarrollo actual es local. No se han aprovisionado recursos AWS; las tecnologías marcadas como propuesta en el informe no se consideran decisiones confirmadas.
- Trabaja solo en esta carpeta y en las herramientas locales bajo `../.tools/`. No instales runtimes o skills globalmente y no busques en carpetas vecinas.
- Usa exclusivamente datos ficticios. No subas `.env`, claves, datos personales ni credenciales de demostración a Git.

## Estado de implementación

Actualizado al 19 de octubre de 2026:

- **HU-01:** implementada en código, pendiente de verificación funcional y aceptación. Incluye acceso por RUT/contraseña, roles y navegación por rol, administración de usuarios, desactivación/reactivación con historial, auditoría y rechazo de cuentas desactivadas.
- El bloqueo luego de cinco intentos fallidos está configurado por 15 minutos. El informe fija cinco intentos, pero no la duración: 15 minutos es una decisión provisional que debe confirmarse. La expiración de sesión por inactividad a los 15 minutos y el aviso en el minuto 14 requieren verificación.
- `/controlados` es una pantalla protegida placeholder. No es el libro de controlados y no completa HU-08.
- **HU-02 a HU-12:** pendientes. Próximo trabajo: HU-02 (productos, categorías y ubicaciones), después HU-03 (inventario por lote y FEFO), Sprint 2.
- El primer usuario Administrador aún debe crearse según los pasos siguientes. No existe contraseña predeterminada.
- Comprobaciones registradas: Pint, build frontend, listado de rutas, caché de vistas, estado de migraciones y HTTP 200 en `/login`. No se ejecutaron PHPUnit, Dusk, aceptación de navegador, ZAP ni k6; HU-01 aún no está aceptada.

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

El entorno Docker de desarrollo usa PHP-FPM, Nginx, MySQL 8.4 y Vite. Funciona con Docker Engine en Ubuntu/WSL 2 o Docker Desktop con integración WSL 2. Docker publica el sitio solo en `127.0.0.1:8010`, MySQL solo en `127.0.0.1:3308`, y Vite en `127.0.0.1:5173`; estos puertos evitan chocar con el servidor local 8000 y MySQL local 3307. Las credenciales escritas en `compose.yaml` son ficticias y exclusivas de la base de desarrollo local. No las uses en AWS.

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

Vite queda activo con recarga de frontend. Si cambian `composer.json` o `composer.lock`, actualiza el volumen de dependencias con `docker compose exec app composer install`; si cambian `package.json` o `package-lock.json`, reinicia Vite para que ejecute `npm ci`:

```bash
docker compose restart vite
```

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
