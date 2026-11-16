# Pruebas locales con ZAP y k6

> **Estado:** procedimiento para una copia aislada. Los resultados históricos y sus límites se describen en [Seguimiento de pruebas](farmacia-app/RESULTADOS-DE-PRUEBAS.md). Se ejecutaron k6 y un análisis activo autenticado de ZAP limitado a reportes; los resultados y su alcance están en la matriz de pruebas. La evidencia de AWS de esta sesión está en el [contexto del proyecto](PROYECTO%20CESFAM%20-%20CONTEXTO%20COMPLETO.md).

Esta guía usa una **copia temporal**, otra base de datos y el puerto `8011`. La aplicación habitual sigue en `8010`. Los ataques de ZAP y las dispensaciones de k6 pueden modificar datos: no los apuntes a tu base de trabajo, a AWS ni a otro sistema.

El informe pide, entre otros puntos, **20 usuarios y 95 % de respuestas bajo 3 segundos** (CP-13), y revisar ZAP sin hallazgos altos o críticos confirmados (CP-18). Una prueba aislada ayuda a encontrar problemas; no demuestra el rendimiento de EC2/RDS ni reemplaza la revisión manual de permisos.

## 1. Preparar una copia de prueba

Abre **Ubuntu/WSL**. Los comandos siguientes se ejecutan allí, no en PowerShell. Necesitas Docker Compose y que ya existan las imágenes locales del proyecto, MySQL y Nginx. Primero verifica:

```bash
docker compose version
docker image inspect cesfam-farmacia-app mysql:8.4 nginx:1.28-alpine >/dev/null && echo 'Imágenes disponibles'
docker ps -a --filter label=com.docker.compose.project=cesfam-pruebas
docker volume ls --filter label=com.docker.compose.project=cesfam-pruebas
```

La configuración usa `!override`, disponible desde Docker Compose 2.24.4. Si falta una imagen o ya existen contenedores o volúmenes del proyecto `cesfam-pruebas`, detente: usa otro nombre de proyecto en todos los comandos o revisa esos recursos antes de continuar. No borres contenedores ni volúmenes existentes. [Referencia de Docker](https://docs.docker.com/reference/compose-file/merge/).

Desde Ubuntu, copia los archivos actuales sin `.env`, dependencias, archivos de almacenamiento ni perfiles locales:

```bash
origen='/mnt/c/PROYECTO INTEGRADO 4 SEMESTRE/Eva 3/farmacia-app'
pruebas=$(mktemp -d /tmp/cesfam-pruebas-XXXXXX)
echo "Copia: $pruebas"
tar -C "$origen" --exclude='./.env' --exclude='./.env.*' \
  --exclude='./vendor' --exclude='./node_modules' --exclude='./storage' \
  --exclude='./.agents' --exclude='./.codex' --exclude='./.claude' \
  --exclude='./.playwright' --exclude='./.playwright-cli' \
  --exclude='./auth.json' --exclude='./bootstrap/cache/*.php' -cf - . | tar -C "$pruebas" -xf -
mkdir -p "$pruebas/storage/app/private" "$pruebas/storage/framework/cache/data" "$pruebas/storage/framework/sessions" "$pruebas/storage/framework/views" "$pruebas/storage/logs" "$pruebas/bootstrap/cache"
chmod -R a+rwX "$pruebas/storage" "$pruebas/bootstrap/cache"
cp "$origen/.env.example" "$pruebas/.env"
cd "$pruebas"
```

Conserva abierta esta terminal: `$pruebas` indica la ubicación de esa copia. Crea el archivo que cambia los puertos y conecta la web a una segunda red para publicar el puerto local. La aplicación y MySQL permanecen en la red interna; el contenedor web tiene salida de red, así que limita ZAP al destino indicado:

```bash
cat > compose.pruebas.yaml <<'YAML'
services:
  app:
    image: cesfam-farmacia-app
    environment:
      APP_URL: http://127.0.0.1:8011
  scheduler:
    image: cesfam-farmacia-app
    environment:
      APP_URL: http://127.0.0.1:8011
  web:
    ports: !override
      - "127.0.0.1:8011:80"
    networks: [default, acceso_local]
  db:
    ports: !override []
networks:
  default:
    internal: true
  acceso_local: {}
YAML
```

Antes de arrancar, comprueba que `8011` esté libre y revisa la configuración resultante. Si aparece `8010` o `3308` en los puertos publicados, **no continúes**:

```bash
ss -ltn '( sport = :8011 )'
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml config --services
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml config | grep -A8 'ports:'
```

Si `ss` muestra una conexión en escucha en `8011`, libera ese puerto o adapta la guía y el script antes de continuar. Levanta primero la aplicación para preparar el volumen de dependencias; después inicia los demás servicios. Así se evita una carrera al crear el volumen compartido. Usa imágenes ya existentes y crea la base ficticia:

```bash
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml up -d --no-build --pull never app
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml up -d --no-build --pull never
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml exec app php artisan key:generate --no-interaction
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml exec app php artisan migrate --force --no-interaction
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml exec app php artisan db:seed --class=UsuariosPruebaSeeder --no-interaction
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml exec app php artisan db:seed --class=DemoMostradorSeeder --no-interaction
```

Abre `http://127.0.0.1:8011/login` y prueba una cuenta de [Usuarios de prueba](USUARIOS%20DE%20PRUEBA.md). Si no carga, no ejecutes los escaneos. La copia tiene su propia clave, base y volúmenes; no contiene los datos de tu aplicación habitual.

## Comprobación automatizada de la aplicación

En la copia aislada preparada arriba, ejecuta PHPUnit con SQLite en memoria y la memoria necesaria para las pruebas de PDF. Las variables explícitas evitan que Compose use MySQL para esta suite:

```bash
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml exec -T \
  -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: \
  -e DB_URL= -e SESSION_DRIVER=array -e CACHE_STORE=array -e QUEUE_CONNECTION=sync \
  app php -d memory_limit=512M vendor/bin/phpunit
```

En la revisión de documentación del 16 de noviembre de 2026, la suite pasó **151 pruebas y 1.177 comprobaciones** en esta copia. También se comprobaron las migraciones MySQL, la carga de usuarios y muestras, y la respuesta HTTP del login. Para esa suite se usaron imágenes existentes. En una comprobación posterior se construyó la imagen de aplicación sin caché y se verificó `artisan --version`; esa comprobación no repitió el flujo completo con la imagen nueva. Estos resultados no equivalen a una prueba de carga en AWS.

## 2. Revisar seguridad con ZAP

1. Abre la instalación de OWASP ZAP que tengas preparada para pruebas. Usa un directorio de trabajo separado del proyecto.

2. Elige no persistir la sesión si solo harás esta revisión. En **Quick Start → Manual Explore**, escribe `http://127.0.0.1:8011` y abre el navegador desde ZAP.
3. En ese navegador inicia sesión con una cuenta ficticia y recorre Mostrador y los módulos permitidos. El análisis pasivo revisa las respuestas que pasan por ZAP. Espera a que termine la cola de análisis y revisa **Alerts**.
4. Para un escaneo autenticado, crea un **Context** que incluya solo `http://127.0.0.1:8011`, configura la autenticación y sesión de ese contexto y verifica que la respuesta de una página protegida muestra contenido del rol, no el login. Si la sesión no se mantiene, el resultado solo cubrirá páginas públicas. [Autenticación en ZAP](https://www.zaproxy.org/docs/desktop/start/features/authentication/) y [manejo de sesiones](https://www.zaproxy.org/docs/authentication/session-handling/).
5. En la copia temporal puedes ejecutar **Attack → Active Scan** sobre el contexto limitado. Comienza por rutas de consulta y filtra métodos `GET` en las opciones avanzadas; no incluyas el login ni otras aplicaciones. El análisis activo envía ataques y puede alterar registros: la base temporal es indispensable. [Documentación de Active Scan](https://www.zaproxy.org/docs/desktop/start/features/ascan/).
6. En **Alerts**, abre cada hallazgo y revisa evidencia y URL. Exporta un informe desde **Report → Generate Report**. Revisa manualmente cada hallazgo alto o crítico y comprueba permisos por rol: que ZAP no encuentre alertas no demuestra ausencia de fallas.

No subas informes que contengan cookies, datos de pacientes o contraseñas. Usa solo las cuentas y datos ficticios de la copia.

## 3. Preparar datos para la carga

El ejemplo del paso 1 trae 10 unidades. Para que 20 sesiones puedan practicar dispensaciones durante un minuto, aumenta solo el stock y la cuota **de la copia `cesfam-pruebas`**. Antes, confirma `docker compose -p cesfam-pruebas ... ps` y que estás en la carpeta temporal mostrada en el paso 1.

En Ubuntu:

```bash
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml exec -T db sh -c 'export MYSQL_PWD="$MYSQL_PASSWORD"; mysql -u "$MYSQL_USER" "$MYSQL_DATABASE"' <<'SQL'
UPDATE existencias e JOIN lotes l ON l.id=e.lote_id JOIN productos p ON p.id=l.producto_id SET e.cantidad=20000 WHERE p.codigo_barras='DEMO-HU07';
UPDATE cuotas_paciente c JOIN pacientes pa ON pa.id=c.paciente_id JOIN productos p ON p.id=c.producto_id SET c.cantidad_mensual=20000, c.cantidad_usada=0 WHERE pa.rut='12345678-5' AND p.codigo_barras='DEMO-HU07';
SELECT p.id AS producto_id, pr.id AS programa_id FROM productos p JOIN cuotas_paciente c ON c.producto_id=p.id JOIN programas_salud pr ON pr.id=c.programa_id JOIN pacientes pa ON pa.id=c.paciente_id WHERE p.codigo_barras='DEMO-HU07' AND pa.rut='12345678-5';
SQL
```

Anota los dos números que aparecen: `producto_id` y `programa_id`. Si no aparece una fila, detente y comprueba que la muestra y las migraciones se hayan cargado. No uses esa instrucción SQL en la base habitual.

## 4. Ejecutar carga con k6

En **PowerShell**, desde `C:\PROYECTO INTEGRADO 4 SEMESTRE\Eva 3`, usa los números obtenidos y la cuenta ficticia de vendedor de [Usuarios de prueba](USUARIOS%20DE%20PRUEBA.md):

```powershell
$env:PRODUCTO_ID = 'PON_AQUI_EL_ID_DEL_PRODUCTO'
$env:PROGRAMA_ID = 'PON_AQUI_EL_ID_DEL_PROGRAMA'
$env:CESFAM_RUT = '90.000.003-0'
$env:CESFAM_PASSWORD = 'PON_AQUI_LA_CLAVE_FICTICIA_DEL_VENDEDOR'
.\.tools\k6\k6.cmd run .\farmacia-app\tests\carga-mostrador.k6.js
Remove-Item Env:\CESFAM_PASSWORD
```

El script apunta exclusivamente a `127.0.0.1:8011`, abre **20 sesiones virtuales** de la misma cuenta ficticia y, durante un minuto, busca al paciente, registra una unidad y comprueba el detalle y comprobante simulado. Genera registros y descuenta stock en la copia. Usa tokens CSRF y una solicitud nueva para cada entrega. La misma cuenta en 20 sesiones sirve para la demo, pero no modela 20 profesionales distintos.

Revisa al final `http_req_duration{flujo:mostrador}`: el umbral exige `p(95)<3000 ms`. Revisa también `checks`, errores HTTP, dispensaciones realmente confirmadas y registros del servidor. Si hay fallos, interrupciones, sesiones caducadas o falta stock/cuota, el ensayo **no está aprobado** aunque el p95 sea bajo. Los tiempos de la copia local no predicen los de AWS. [Referencia de solicitudes de k6](https://grafana.com/docs/k6/latest/using-k6/http-requests/).

Si aparece un error de autenticación, evita repetir intentos a ciegas: tras cinco fallos la cuenta se bloquea temporalmente. Para repetir una prueba completa prepara otra copia desde el paso 1 o revisa cuidadosamente los datos y la cuota de esta copia.

## 5. Terminar la sesión de pruebas

En la terminal de Ubuntu donde está `$pruebas`, detén únicamente el proyecto temporal:

```bash
cd "$pruebas"
docker compose -p cesfam-pruebas -f compose.yaml -f compose.pruebas.yaml down
```

No agregues `-v`: así se conservan los volúmenes temporales por si necesitas investigar un resultado. Cierra ZAP. La aplicación habitual y su base no deberían haber sido modificadas.
