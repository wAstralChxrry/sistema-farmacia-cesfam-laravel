<div align="center">

# Farmacia Asistencial CESFAM

**Sistema de gestión para una farmacia de atención primaria**<br>
Proyecto académico · Laravel · MySQL · Docker

[Comenzar](#comenzar) · [Estado del proyecto](#estado-del-proyecto) · [Guía técnica](farmacia-app/README.md)

</div>

---

El sistema simula la administración de una farmacia CESFAM: usuarios, productos e inventario por lote. Se desarrolla con **datos ficticios** y sigue los informes del proyecto.

## Comenzar

Necesitas Git y Docker con Compose. Docker Engine en WSL 2 y Docker Desktop sirven para trabajar en local. Desde la carpeta del repositorio, abre WSL o Git Bash:

```bash
cd farmacia-app
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Estos pasos son para una **instalación nueva**. No reemplaces un `.env` existente ni vuelvas a generar su clave. El primer administrador se configura siguiendo la [guía de la aplicación](farmacia-app/README.md#primer-administrador).

Abre **[localhost:8010](http://localhost:8010/login)**. El primer arranque puede tardar mientras se construyen las imágenes.

## Estado del proyecto

| Historia | Alcance actual | Estado |
| --- | --- | --- |
| HU-01 | Usuarios, roles e inicio de sesión | Implementada; aceptación funcional pendiente |
| HU-02 | Productos, categorías y stock por ubicación | Implementada; aceptación funcional pendiente |
| HU-03 | Inventario por lote, FEFO y traspasos | Implementada; aceptación funcional pendiente |
| HU-04 | Recepción de remesas, diferencias y stock en bodega | Implementación inicial; aceptación funcional pendiente |
| HU-05 | Propuesta y gestión de pedidos por establecimiento | Implementación inicial; aceptación funcional pendiente |
| HU-06 | Alertas de stock y vencimiento | Implementación inicial; aceptación funcional pendiente |
| HU-07 | Mostrador con gratuidad y comprobante simulado | Implementación inicial; revisión funcional pendiente |
| HU-08 | Autorización farmacéutica y libro de controlados | Implementación en revisión; aceptación funcional pendiente |
| HU-09 | Entrega a terceros | Implementación inicial; aceptación funcional pendiente |
| HU-10 | Carro de Paro y preparación de unidosis | Implementada; aceptación funcional pendiente |
| HU-11 | Dashboard administrativo | Integrada; revisión funcional pendiente |
| HU-12 | Historiales y exportación de reportes | Integrada; revisión funcional pendiente |

El químico farmacéutico autoriza solicitudes pendientes con su contraseña; la autorización vuelve a comprobar receta, cuota, respaldo de tercero y disponibilidad FEFO. Las salidas controladas quedan en el libro y se corrigen mediante un nuevo asiento. El saldo inicial utiliza el stock global existente como referencia provisional y requiere conciliación histórica; las diferencias pueden deberse a recepciones posteriores. La boleta actual sigue siendo un comprobante simulado.

El técnico puede registrar y reponer insumos del Carro de Paro y preparar unidosis desde stock vigente. Cada preparación conserva su lote y rótulo imprimible. Las solicitudes de medicamentos controlados esperan autorización del químico farmacéutico antes de descontar stock y registrar la salida en el libro.

Los pedidos y las alertas usan el mismo porcentaje crítico y stock máximo configurados por establecimiento y producto. El stock disponible excluye los lotes que vencen en los próximos 30 días. Los pedidos pendientes reducen la cantidad propuesta, pero no sustituyen el stock disponible ni eliminan la alerta. El plazo del aviso de vencimiento se configura por establecimiento. Una alerta resuelta no vuelve a generarse mientras continúe la misma condición; si se supera y vuelve a ocurrir, se crea una nueva alerta.

Docker Compose ejecuta el programador de Laravel mediante el servicio `scheduler`, que debe mantenerse activo para la revisión diaria. Fuera de Docker se debe configurar el programador de Laravel en el servidor. El administrador también puede ejecutar una revisión desde la pantalla de alertas.

## Cómo está organizado

```text
.
├── farmacia-app/                      Aplicación Laravel y guía técnica
├── PROYECTO CESFAM - CONTEXTO COMPLETO.md
│                                      Contexto y requisitos consolidados
└── .agents/skills/                    Guías locales del proyecto
```

Consulta el [contexto completo](PROYECTO%20CESFAM%20-%20CONTEXTO%20COMPLETO.md) y el informe Eva 2 para los requisitos, diagramas y diseño aprobado. La aplicación y la base local aún no están desplegadas en AWS.

## Trabajar en equipo

1. Actualiza `main` antes de comenzar: `git switch main` y `git pull --ff-only origin main`.
2. Crea una rama descriptiva para tu historia y escribe los commits en español.
3. Abre un pull request para que el compañero revise los cambios.
4. Tras actualizar el código, sigue los pasos de [actualización local](farmacia-app/README.md#actualizar-una-copia-existente).

Git comparte código, no registros de la base de datos. Cada integrante tiene sus propios datos locales.

---

**Privacidad:** usa solo datos ficticios. No subas `.env`, contraseñas, claves, respaldos ni datos personales al repositorio.
