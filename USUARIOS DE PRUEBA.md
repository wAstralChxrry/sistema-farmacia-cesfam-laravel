# Usuarios de prueba

Estas cuentas ficticias sirven para revisar los flujos en el entorno local. No usar estos datos en AWS ni en una instalación accesible públicamente.

| Rol | RUT | Contraseña |
| --- | --- | --- |
| Administrador | `90.000.001-4` | `PruebaAdmin2026!` |
| Técnico en Farmacia | `90.000.002-2` | `PruebaTecnico2026!` |
| Vendedor | `90.000.003-0` | `PruebaVendedor2026!` |
| Químico Farmacéutico | `90.000.004-9` | `PruebaQuimico2026!` |
| Segundo Químico Farmacéutico | `90.000.005-7` | `PruebaQuimico22026!` |

Entra en [localhost:8010/login](http://localhost:8010/login). Cierra sesión antes de cambiar de rol. Para probar una autorización que requiera un profesional distinto de quien registró la operación, usa las dos cuentas de químico.

## Crear las cuentas en tu copia local

Desde `farmacia-app/`, con Docker iniciado:

```bash
docker compose exec app php artisan db:seed --class=UsuariosPruebaSeeder --no-interaction
```

El comando solo funciona en entornos `local` o `testing`. No cambia cuentas existentes: si uno de los RUT ya está ocupado por una cuenta diferente, detiene la operación. Cada integrante debe ejecutarlo en su propia base local; Git no comparte los registros de la base de datos.

## Pacientes y programas ficticios

La muestra es independiente de registros oficiales de salud. En una base local, primero carga el paciente y producto GES de ejemplo y luego las muestras AUGE y crónico:

```bash
docker compose exec app php artisan db:seed --class=DemoMostradorSeeder --no-interaction
docker compose exec app php artisan db:seed --class=DemoProgramasSeeder --no-interaction
```

En Mostrador busca `12.345.678-5` para GES, `90.000.101-0` para AUGE o `90.000.102-9` para crónico. Cada muestra tiene una receta estándar y una cuota del mes en que se cargó; el producto y el stock son ficticios y compartidos. El seeder no sobrescribe pacientes ni recetas existentes. Si ya se creó una muestra o terminó el mes, no se actualiza automáticamente: prepara datos nuevos para la siguiente prueba.
