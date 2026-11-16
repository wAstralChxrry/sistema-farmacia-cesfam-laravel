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

## Pruebas

Los resultados locales, las mediciones de carga y el alcance de la revisión de seguridad están en [Seguimiento de pruebas](RESULTADOS-DE-PRUEBAS.md). Para repetirlos en una copia aislada, consulta la [guía de ZAP y carga](../GUIA%20PRUEBAS%20ZAP%20Y%20CARGA.md).
