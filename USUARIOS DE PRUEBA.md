# Usuarios de prueba

Estas cuentas son ficticias. El seeder las prepara solo en entornos `local` o `testing`; no debe usarse con datos reales.

| Perfil | RUT | Contraseña local de la muestra |
| --- | --- | --- |
| Administrador | `90.000.001-4` | `PruebaAdmin2026!` |
| Técnico en Farmacia | `90.000.002-2` | `PruebaTecnico2026!` |
| Vendedor | `90.000.003-0` | `PruebaVendedor2026!` |
| Químico Farmacéutico | `90.000.004-9` | `PruebaQuimico2026!` |
| Segundo Químico Farmacéutico | `90.000.005-7` | `PruebaQuimico22026!` |

Para comprobar separación de funciones, una cuenta de químico registra la solicitud y la otra realiza la autorización. Cierra sesión antes de cambiar de perfil.

## Copia local

En una instalación Docker local ya preparada, desde `farmacia-app/`:

```bash
docker compose exec app php artisan db:seed --class=UsuariosPruebaSeeder --no-interaction
```

El seeder no sobrescribe usuarios: si un RUT pertenece a una cuenta diferente, cancela la operación. El administrador inicial de una instalación también puede crearse por separado; consulta la [guía técnica](farmacia-app/README.md#primer-administrador).

Para preparar datos ficticios de Mostrador en ese mismo entorno:

```bash
docker compose exec app php artisan db:seed --class=DemoMostradorSeeder --no-interaction
docker compose exec app php artisan db:seed --class=DemoProgramasSeeder --no-interaction
```

Busca `12.345.678-5` para GES, `90.000.101-0` para AUGE y `90.000.102-9` para crónico. Estas muestras no consultan registros oficiales. Las cuotas corresponden al mes en que se cargaron; los seeders no actualizan automáticamente una muestra existente. La base local de cada integrante es independiente.

## Demo de AWS

En la sesión de despliegue se crearon manualmente las cuatro cuentas no administradoras de la tabla y se verificó el ingreso. El administrador se creó por separado, con una contraseña elegida durante el despliegue: la clave local de la tabla no acredita su acceso en AWS. Para la prueba de Mostrador se cargó una muestra ficticia en un contenedor temporal con `APP_ENV=local`; esto no cambia el entorno permanente de la aplicación. Evita el uso de cuentas y muestras públicas conocidas en instalaciones con datos reales.
