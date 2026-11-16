# Preparación para AWS

La configuración `compose.ec2.yaml` se utilizó en una demo académica con EC2, RDS y S3. La evidencia observada y sus límites se encuentran en el [contexto del proyecto](../PROYECTO%20CESFAM%20-%20CONTEXTO%20COMPLETO.md). No acredita preparación para producción ni uso con datos reales.

## Preparar otra instalación

1. Crear una VPC con RDS en subred privada. Limitar el acceso a MySQL al grupo de seguridad de la aplicación; activar cifrado y respaldos y probar la restauración.
2. Crear un bucket S3 privado, con bloqueo de acceso público y cifrado. Asignar a EC2 un rol IAM con acceso mínimo al bucket. No guardar claves AWS en el repositorio.
3. Configurar HTTPS con un certificado válido y un proxy delante de `127.0.0.1:8080`. El Nginx interno considera seguras todas las solicitudes que recibe: solo debe recibir tráfico del proxy HTTPS local. Comprobar redirecciones y cookies. El puerto 8080 no debe quedar expuesto a Internet. La IP registrada puede ser la del proxy hasta configurar y verificar expresamente el reenvío confiable de IP.
4. Crear fuera del repositorio el archivo privado indicado por `CESFAM_ENV_FILE`. Debe contener una `APP_KEY` nueva y persistente, `APP_URL` HTTPS, datos de RDS, región y bucket de AWS. Para la demostración académica, activar explícitamente `COMPROBANTE_SIMULADO=true`. Compose fuerza cookies seguras, sesiones cifradas y logs por stderr; configurar su recolección y retención en EC2.
5. Descargar de una fuente oficial la CA apropiada para RDS y definir `CESFAM_RDS_CA_FILE` con la ruta absoluta del archivo legible por los contenedores. Compose la monta en solo lectura y configura `MYSQL_ATTR_SSL_CA`. Verificar la identidad del servidor y la conexión cifrada antes de usar datos. La demo configuró el proxy HTTPS en la máquina; debe verificarse por separado en otra instalación.
6. Construir las imágenes y probar el arranque, migraciones y tareas programadas en un entorno de prueba. Usar `php artisan migrate --force` solo después de verificar el destino y respaldar una base existente. Las migraciones son la fuente de cambios del esquema; no importar el SQL encima de tablas ya creadas.
7. Los archivos antiguos guardados en disco local no se trasladan automáticamente a S3. Migrarlos por separado, comprobar su integridad y acceso, y conservar el respaldo hasta verificar cada registro.
8. Crear usuarios reales mediante el procedimiento acordado, con credenciales propias. No cargar cuentas o datos de demostración en un entorno con información real.

## Archivo privado y arranque

Ejemplo de variables para el archivo privado, sustituyendo cada valor entre ángulos y sin incluirlo en Git:

```dotenv
APP_NAME="Farmacia CESFAM"
APP_KEY=<clave-unica-de-laravel>
APP_URL=https://<dominio>
APP_TIMEZONE=America/Santiago
DB_CONNECTION=mysql
DB_HOST=<endpoint-privado-de-rds>
DB_PORT=3306
DB_DATABASE=<nombre-base>
DB_USERNAME=<usuario-aplicacion>
DB_PASSWORD=<contrasena-privada>
AWS_DEFAULT_REGION=<region>
AWS_BUCKET=<bucket-privado>
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
COMPROBANTE_SIMULADO=true
```

En EC2, dentro de `farmacia-app`, exportar las rutas absolutas del archivo privado y de la CA de RDS, y construir antes de iniciar:

```sh
export CESFAM_ENV_FILE=/ruta/privada/configuracion.env
export CESFAM_RDS_CA_FILE=/ruta/privada/rds-ca.pem
docker compose -f compose.ec2.yaml build
docker compose -f compose.ec2.yaml up -d
```

Antes de ejecutar migraciones, verifica el destino y un respaldo recuperable. La cuenta de operación de la demo tiene permisos limitados y no sirve para cambios de estructura: ejecuta las migraciones en un contenedor temporal con un archivo privado separado que use una cuenta de migración autorizada; después verifica que la aplicación siga usando la cuenta limitada. No cambies la clave persistente de Laravel. Para una base nueva, el `DatabaseSeeder` admite `CESFAM_ADMIN_RUT`, `CESFAM_ADMIN_NAME`, `CESFAM_ADMIN_PHONE` y `CESFAM_ADMIN_PASSWORD` en el archivo privado; ejecutar `docker compose -f compose.ec2.yaml exec app php artisan db:seed --force` una sola vez, verificar el acceso y retirar después esas variables del archivo y de los contenedores recreados. Nunca usar las cuentas de prueba en un entorno con datos reales. Las claves de AWS no se configuran en ese archivo: se usa el rol IAM de la instancia, cuya disponibilidad desde los contenedores debe comprobarse en EC2.

El archivo `docker/nginx/proxy-https.example.conf` muestra un proxy Nginx en la máquina. Antes de activarlo hay que sustituir el dominio y las rutas por un certificado y una clave válidos, instalarlo según la configuración de esa EC2 y ejecutar `nginx -t`. Es solo un ejemplo: no crea certificados ni instala el proxy.

## Comprobaciones pendientes

- Completar los flujos pendientes en AWS y probar una restauración integral de la aplicación; las pruebas puntuales de RDS y S3 están registradas en el contexto.
- La ejecución programada de alertas y las pruebas de carga en AWS no se observaron. Para la demo, el equipo decidió cerrar la revisión de ZAP con el alcance registrado y descartar las pruebas en Chrome, Edge y Firefox; estas no se consideran realizadas. La renovación automática del certificado tampoco se observó, aunque sí se verificó una renovación manual.
- Revisar la CSP: aún permite `unsafe-eval` y estilos en línea por Alpine. Validar la configuración de seguridad final del proxy.
- El comprobante es simulado, no una boleta electrónica de proveedor. El aviso de seguridad de Laravel sigue pendiente por decisión del equipo.

`compose.yaml` permanece para desarrollo local. El archivo de EC2 levanta aplicación, planificador y servidor web; no crea RDS, S3, certificados, proxy HTTPS ni recursos de AWS.

## Verificación local

Se validó la sintaxis de ambos archivos Compose, de la configuración Nginx de EC2 y del proxy HTTPS de ejemplo con un certificado temporal. El 16 de noviembre de 2026, la suite aislada con SQLite temporal pasó 151 pruebas y 1177 comprobaciones. Se construyeron las tres imágenes de EC2 y se comprobó `artisan --version` y `nginx -t`. En una red aislada se usaron las imágenes nuevas con un MySQL temporal: se aplicaron las migraciones desde cero y se cargaron el login y su CSS. Esta prueba local es independiente de las verificaciones posteriores de AWS.

ZAP ejecutó un análisis pasivo sin autenticar sobre esa copia aislada: revisó cinco URL y registró cinco categorías de advertencias. Entre ellas están `unsafe-eval` en la CSP, la cookie XSRF accesible a JavaScript y la transición de HTTP a HTTPS observada porque la prueba se conectó al Nginx interno por HTTP. Las otras dos son avisos informativos sobre la aplicación y la gestión de sesión. La prueba no comprueba el proxy HTTPS definitivo.

También se recorrieron con ZAP, usando una base temporal y cuentas ficticias, 21 vistas autenticadas de administrador, técnico, vendedor y químico farmacéutico. Cada rol recibió 403 en un acceso restringido comprobado. El análisis pasivo terminó con siete categorías de avisos: las restricciones de CSP para estilos y Alpine, la cookie XSRF, la transición HTTP a HTTPS del montaje de prueba, una redirección en `/login` que requiere revisión y dos avisos informativos. No se hizo escaneo activo autenticado ni se validó cada operación de escritura mediante ZAP.

Una carga local limitada a `GET /login`, con 20 clientes durante 60 segundos, obtuvo 2482 respuestas, cero errores y p95 de 586,3 ms. Se usaron Nginx y dos procesos PHP-FPM con recursos limitados; no incluyó autenticación, dispensación, RDS ni S3, por lo que no sustituye la prueba de carga del flujo completo.

En otra ejecución aislada con MySQL 8.4 temporal, 20 clientes usaron sesiones separadas de una cuenta ficticia durante 60 segundos para buscar al paciente, dispensar y consultar el comprobante. Se obtuvieron 266 entregas, 1370 respuestas, ningún cliente con errores y p95 de 851 ms. Se verificaron 266 comprobantes y un descuento de 266 unidades tanto en cuota como en stock. La prueba usó datos de muestra, dos procesos PHP-FPM y un cliente HTTP local; no incluyó RDS, S3 ni la latencia de AWS. Una prueba previa con SQLite falló por bloqueo de escrituras simultáneas; el resultado de MySQL no corrige ni representa ese comportamiento de SQLite.
