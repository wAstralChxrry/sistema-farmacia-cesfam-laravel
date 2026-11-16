<div align="center">

# Farmacia Asistencial CESFAM

**Simulación académica de una farmacia de atención primaria**

Laravel · MySQL · Docker · AWS

[Proyecto](PROYECTO%20CESFAM%20-%20CONTEXTO%20COMPLETO.md) · [Usuarios de prueba](USUARIOS%20DE%20PRUEBA.md) · [Pruebas de seguridad y carga](GUIA%20PRUEBAS%20ZAP%20Y%20CARGA.md)

</div>

---

El sistema reúne usuarios y permisos, catálogo, inventario por lote, dispensación, control de medicamentos, abastecimiento, alertas y reportes. Trabaja con datos ficticios y genera un **comprobante simulado**, sin conexión a un proveedor tributario.

## Estado actual

Las doce historias están representadas en la aplicación. Su alcance, las pruebas realizadas y los pendientes están en el [resumen del proyecto](PROYECTO%20CESFAM%20-%20CONTEXTO%20COMPLETO.md). No se ha acreditado el cumplimiento completo de todos los requisitos ni la operación en producción.

Se montó una demostración en AWS con EC2, RDS y S3. Durante la sesión se comprobaron el acceso por roles, tres entregas ficticias, S3, reportes y una restauración de prueba. La disponibilidad depende de que el laboratorio esté activo.

## Empezar

La aplicación está en [farmacia-app](farmacia-app/). Los requisitos, preparación y mantenimiento de una copia local se describen en su [guía técnica](farmacia-app/README.md); la configuración prevista para el servidor está en [Preparación para AWS](farmacia-app/PREPARACION-AWS.md).

Las verificaciones y sus límites están en la [matriz de resultados](farmacia-app/RESULTADOS-DE-PRUEBAS.md). Para revisar cada perfil y cargar muestras en una base local, consulta [Usuarios de prueba](USUARIOS%20DE%20PRUEBA.md). Git comparte el código, no las bases de datos ni los archivos de cada instalación.

## Documentos

| Archivo | Contenido |
| --- | --- |
| [Contexto del proyecto](PROYECTO%20CESFAM%20-%20CONTEXTO%20COMPLETO.md) | Alcance por historia, estado y evidencia de la demo en AWS. |
| [Usuarios de prueba](USUARIOS%20DE%20PRUEBA.md) | Perfiles ficticios y preparación de muestras locales. |
| [ZAP y carga](GUIA%20PRUEBAS%20ZAP%20Y%20CARGA.md) | Procedimiento y límites de las pruebas aisladas. |
| [Seguimiento de pruebas](farmacia-app/RESULTADOS-DE-PRUEBAS.md) | Casos CP-01 a CP-20 y evidencia disponible. |

Usa solo datos ficticios. No publiques archivos de entorno, claves, respaldos ni información personal.
