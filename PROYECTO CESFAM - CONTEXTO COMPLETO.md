# Proyecto CESFAM: contexto y estado

Resumen del proyecto académico. El alcance previsto procede del informe de Evaluación 2 y de «Proyecto Farmacias»; el código en `farmacia-app/` muestra lo que está implementado. Cuando difieren, no se debe presentar el diseño como una prueba del sistema.

## Alcance implementado

| Historia | Funcionalidad presente | Estado de revisión |
| --- | --- | --- |
| HU-01 | Inicio de sesión, usuarios, roles y auditoría. | En la demo de AWS se ingresó con los cuatro perfiles. |
| HU-02 | Productos, categorías y stock por ubicación. | Código y pruebas automatizadas; falta revisión integral en AWS. |
| HU-03 | Existencias por lote, propuesta FEFO y traspasos. | El lote y stock se consultaron en AWS; no se compararon varios lotes en esa sesión. |
| HU-04 | Recepción de remesas, diferencias y entrada a bodega. | Código y pruebas automatizadas; flujo AWS pendiente de comprobar. |
| HU-05 | Pedidos y orden de abastecimiento. | Código y pruebas automatizadas; fórmula y plantilla provisionales. |
| HU-06 | Alertas de stock y vencimientos. | La revisión manual terminó en AWS; ejecución automática aún sin observar. |
| HU-07 | Dispensación gratuita, cuotas y comprobante. | Tres entregas ficticias confirmadas en AWS. El comprobante es simulado. |
| HU-08 | Autorización farmacéutica y libro de controlados. | Código y pruebas automatizadas; autorización y conciliación AWS pendientes de comprobar. |
| HU-09 | Retiro por tercero y documento de respaldo. | Se registró una entrega con documento y se descargó desde AWS. |
| HU-10 | Carro de Paro, carro de tratamiento y unidosis. | Código y pruebas automatizadas; flujo AWS pendiente de comprobar. |
| HU-11 | Dashboard con indicadores. | Implementado; actualización bajo carga pendiente de medir en AWS. |
| HU-12 | Historial y exportación PDF/Excel. | Se consultaron las entregas y se abrieron ambas exportaciones en AWS. |

La presencia de código o pruebas no acredita todos los casos, la aceptación funcional ni el cumplimiento normativo. Los criterios del informe, el prototipo y las evidencias del sistema son cosas distintas.

## Reglas y límites

- Los productos se entregan según lotes vigentes y cuota; las recetas guardan sus productos prescritos. Los programas GES, AUGE y CRONICO son datos de simulación, no una consulta a registros oficiales.
- Las solicitudes restringidas pueden requerir autorización de otro químico farmacéutico. El libro conserva los movimientos; incluye apertura y conciliación, con disparadores MySQL para impedir cambios y eliminaciones de los registros protegidos.
- La propuesta de pedidos usa mínimo, consumo de 30 días y máximo opcional; este cálculo y la plantilla de la orden son provisionales. Los reportes PDF tienen límite de 1.000 filas.
- El comprobante no es una boleta electrónica tributaria. La integración con un proveedor y la prueba del lector físico no se realizaron.
- Las tareas de revisión de alertas y descuadres están programadas diariamente; necesitan que el servicio `scheduler` esté activo.

## Demostración en AWS

Evidencia observada en la sesión del 16 de noviembre de 2026, mediante los resultados y capturas compartidos por el equipo; no es un ensayo independiente de toda la instalación:

- EC2 ejecutó los contenedores de Laravel, web y scheduler detrás de Nginx y HTTPS; RDS MySQL 8.4 se conectó con TLS y sin acceso público. La aplicación pasó a usar una cuenta de base de datos limitada para su funcionamiento.
- El bucket S3 tenía bloqueo de acceso público. Desde la aplicación se escribió, leyó y eliminó un archivo de prueba; también se subió y descargó un documento ficticio de una entrega a tercero.
- La dispensación confirmó lote, cuota y comprobante simulado. Se comprobaron la cuota y el stock después de la primera entrega, y la cuota después de la tercera.
- Las tareas de alertas y descuadres terminaron al ejecutarlas manualmente. El listado mostró su programación, pero no se observó aún su ejecución automática.
- Se restauró una instantánea de RDS en una instancia separada y se contaron 5 usuarios, 3 entregas y 6 disparadores. La instancia temporal se eliminó después. Se recuperó y abrió un archivo de prueba usando el control de versiones de S3. No se probó una restauración integral de la aplicación con todos sus archivos.
- Certbot completó una simulación y una renovación real manual; el certificado del archivo y el servido por Nginx coincidieron. El temporizador estaba programado, pero no se observó una renovación automática real. El laboratorio debe estar encendido para que se ejecuten sus servicios.

Esta evidencia describe una demo académica, no garantiza disponibilidad permanente ni preparación para uso con datos reales. La instancia restaurada se verificó mediante consultas puntuales, no con todos los flujos de la aplicación.

## Qué sigue

- Comprobar los flujos pendientes de la tabla en AWS y registrar resultados, especialmente controlados, remesas y unidosis.
- Observar la ejecución programada de alertas y la renovación automática real del certificado; verificar que el laboratorio siga activo.
- Repetir pruebas de carga en el entorno objetivo, revisar seguridad y compatibilidad en Chrome, Edge y Firefox. El plan y sus límites están en la [guía de pruebas](GUIA%20PRUEBAS%20ZAP%20Y%20CARGA.md).
- Mantener separados los privilegios de operación y de migración de base de datos; revisar restauraciones completas, seguridad y costos antes de cualquier uso distinto de la demo.

## Dónde buscar

- Aplicación, estructura y mantenimiento: [farmacia-app/README.md](farmacia-app/README.md).
- Perfil de EC2 y preparación: [Preparación para AWS](farmacia-app/PREPARACION-AWS.md).
- Casos CP-01 a CP-20 y evidencia de pruebas: [Resultados de pruebas](farmacia-app/RESULTADOS-DE-PRUEBAS.md).
- Perfiles ficticios: [Usuarios de prueba](USUARIOS%20DE%20PRUEBA.md).

Los informes PDF conservan el diseño, requisitos, diagramas y plan originales. Este resumen no los reemplaza.
