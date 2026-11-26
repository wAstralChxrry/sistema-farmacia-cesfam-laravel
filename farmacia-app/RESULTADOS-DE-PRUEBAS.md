# Seguimiento de pruebas

## Cambios de la sesión del 26 de noviembre de 2026

- La suite PHPUnit aislada sobre SQLite pasó **192 pruebas y 1625 aserciones** tras la revisión final. Este resultado no acredita por sí solo una versión desplegada.
- Una prueba puntual con dos conexiones MySQL reprodujo y verificó la corrección de alertas de stock del carro después de traslados concurrentes. No sustituye una prueba de estrés.
- En MySQL 8.4 aislado se ejecutaron **32 pruebas y 305 aserciones** de carro, pérdidas y Kardex. En otra base MySQL aislada se ejecutaron **27 pruebas y 217 aserciones** del flujo de recetas y dispensación; el mismo conjunto pasó en SQLite. Los datos fueron ficticios.
- Una prueba puntual concurrente en MySQL aislado enfrentó la corrección del detalle de una receta con su dispensación en ambos órdenes: cuando ganó la corrección se rechazó la entrega con el producto anterior, y cuando ganó la entrega se rechazó la corrección. No es una prueba de estrés ni acredita todas las condiciones de concurrencia.
- El usuario informó el **26 de noviembre de 2026** que las dos copias del comprobante funcionan en una impresora real. Es aceptación comunicada por el usuario; no se registraron modelo de impresora, navegador ni sistema operativo.
- Las pruebas anteriores cubren solo sus escenarios. La aceptación funcional integral, el proveedor de boleta electrónica y la validación de los cambios en el entorno de destino no se deducen de estos resultados.

Esta tabla relaciona los casos CP-01 a CP-20 del informe Eva 2 con la evidencia disponible en el proyecto. Una prueba automatizada puede cubrir solo una parte del caso; tener el archivo no demuestra que todos sus escenarios estén aprobados. No se emplearon datos reales.

**Referencia de ejecución:** el 16 de noviembre de 2026 la suite aislada sobre SQLite pasó 151 pruebas y 1177 comprobaciones. La tabla identifica los archivos asociados a esa ejecución, no una medición de cobertura porcentual. La evidencia puntual de AWS está en el [contexto del proyecto](../PROYECTO%20CESFAM%20-%20CONTEXTO%20COMPLETO.md); no acredita todos los escenarios ni la compatibilidad entre navegadores.

| Caso | Resultado esperado | Evidencia o diferencia | Estado |
| --- | --- | --- | --- |
| CP-01 | Acceso de vendedor a controlados denegado y auditado. | `Hu01AccessTest.php`, `AuditoriaTest.php`. | Probado en aplicación. |
| CP-02 | Bloqueo tras cinco intentos fallidos. | `Hu01AccessTest.php` comprueba bloqueo y duración. | Probado en aplicación. |
| CP-03 | Menú correspondiente al rol. | `Hu01AccessTest.php`; ZAP recorrió vistas con las cuatro cuentas ficticias. | Probado parcialmente; falta compatibilidad de navegador. |
| CP-04 | Remesa exige datos y registra diferencias y stock. | `Hu04RemesasTest.php`. | Probado en aplicación. |
| CP-05 | Propuesta editable, orden y registro en historial. | `Hu05Hu06ReposicionTest.php`; fórmula y plantilla son provisionales. | Probado parcialmente. |
| CP-06 | Alertas de stock y vencimiento por establecimiento. | `Hu05Hu06ReposicionTest.php`; el programador debe estar activo. | Revisión manual y programación comprobadas en AWS; ejecución automática pendiente. |
| CP-07 | Cuota, FEFO, descuento y boleta. | `Hu07DispensacionServiceTest.php`, `Hu07MostradorTest.php`; el comprobante es simulado. | Probado parcialmente en AWS con comprobante simulado; no existe proveedor electrónico. |
| CP-08 | El QF no autoriza su propio registro. | `Hu08ServiciosTest.php`. | Probado en aplicación. |
| CP-09 | Datos de tercero y respaldo PDF/PNG cuando corresponda. | `Hu08Hu09RevisionTest.php`, con almacenamiento S3 simulado en pruebas. | Probado parcialmente; en la demo se subió y descargó un documento ficticio con S3 real. |
| CP-10 | Alertas de carro, descuento y rótulo de unidosis. | `Hu10ServiciosTest.php`, `Hu10RutasTest.php`, `CarrosSeparadosTest.php`. | Probado en aplicación. |
| CP-11 | Indicadores correctos y actualización en un minuto o menos. | `Hu11Hu12FlujosTest.php` comprueba indicadores. | Parcial; falta medir actualización temporal. |
| CP-12 | Filtros y exportaciones; volumen grande en tiempo razonable. | `Hu11Hu12FlujosTest.php` cubre filtros, PDF y Excel. | PDF y Excel abiertos en AWS con datos de muestra; falta medir exportación grande. |
| CP-13 | Con 20 usuarios, p95 inferior a 3000 ms en mostrador con k6. | k6 local, MySQL aislado, 20 sesiones durante 60 s: p95 124,4 ms, 877 entregas y cero errores HTTP. | Aprobado para este ensayo local; falta medir en AWS y con usuarios distintos. |
| CP-14 | Dispensación en cinco pasos o menos y presentación en PC/tablet. | Existen flujos automatizados; no hay medición completa de pasos y usabilidad. | Pendiente. |
| CP-15 | Compatibilidad Chrome, Edge y Firefox. | Se abrió el login con Chromium de Playwright en tamaño de tableta, se verificó el formato del RUT y se corrigió un bloqueo CSP de Boost. No se probaron los tres navegadores ni el sistema completo. | Descartado para la demo por decisión del equipo; no ejecutado. |
| CP-16 | API de boleta: éxito, timeout y reintento. | Se prueba el comprobante simulado en `Hu07ComprobanteSimuladoTest.php`. | No cumple literalmente: no hay API de proveedor. |
| CP-17 | Rechazar formulario sin CSRF. | `ProteccionCsrfTest.php` activa expresamente el middleware: cuatro pruebas y 14 comprobaciones. Por HTTP real aislado, login devolvió 419 sin token o con token incorrecto y continuó con uno válido. | Probado en login y cierre de sesión; no se inspeccionó individualmente cada formulario. |
| CP-18 | ZAP sin hallazgos altos ni críticos. | Análisis activo autenticado limitado a GET de reportes, además de análisis pasivo local; sin alertas altas en ese alcance. | Cerrado para la demo con alcance parcial; no acredita toda la aplicación. |
| CP-19 | Datos obligatorios, código único y stock por categoría y ubicación. | `Hu02CatalogoTest.php`. | Probado en aplicación. |
| CP-20 | FEFO, bloqueo de vencidos y traspaso con stock suficiente. | `Hu03InventarioServiceTest.php`; existe una revisión anterior con MySQL aislado. | Probado en aplicación; repetir en el entorno final. |

## Discrepancias y límites

- La carga con SQLite y escrituras concurrentes produjo errores de bloqueo. Se repitió con MySQL aislado: durante 60 s no hubo errores y el p95 fue 851 ms. Una prueba corta anterior de MySQL de 20 s obtuvo p95 de 3583,9 ms; el arranque simultáneo de sesiones y la duración hacen que ambas mediciones no sean equivalentes. Investigar el inicio de sesión concurrente y repetir con la capacidad prevista en AWS.
- Las 20 sesiones de carga usaron la misma cuenta ficticia. El resultado no representa 20 personas distintas ni incluye latencia de RDS, S3 o Internet.
- La simulación no consulta canastas oficiales ni emite una boleta de proveedor. La fórmula de pedidos y la plantilla de orden son provisionales.
- Para el análisis pasivo autenticado se recorrieron 21 vistas y se comprobó un acceso restringido por rol. No equivale a un escaneo activo de todos los formularios.
- La consulta de auditoría usa rangos por fecha e índices por fecha y por tipo con fecha. Se verificaron cinco pruebas en SQLite, cuatro pruebas funcionales en MySQL 8.4 y la coherencia del SQL de una base vacía con las migraciones. Esto no demuestra que todas las consultas o el esquema completo estén optimizados para grandes volúmenes.

Para cada nueva ejecución registra fecha, versión o commit, entorno, datos ficticios, pasos, resultado esperado, resultado observado, evidencia, discrepancia y acción. La [guía de AWS](PREPARACION-AWS.md) y la [guía de ZAP y carga](../GUIA%20PRUEBAS%20ZAP%20Y%20CARGA.md) contienen los procedimientos y limitaciones.

## Ensayo de carga con k6 — 16 de noviembre de 2026

Con el commit `cb734b0`, se ejecutó `tests/carga-mostrador.k6.js` contra una copia Docker local en `127.0.0.1:8011`, con MySQL aislado y datos ficticios. Fueron 20 sesiones de una misma cuenta durante 60 segundos, con stock y cuota de 20.000 unidades en la copia.

| Medición | Resultado |
| --- | --- |
| Percentil 95 por petición del flujo | 124,4 ms (umbral: menos de 3.000 ms) |
| Solicitudes y errores HTTP | 4.425 solicitudes; 0 errores |
| Comprobaciones | 3.528 aprobadas de 3.528 |
| Entregas | 877 confirmadas en el ensayo |
| Verificación en MySQL | 877 dispensaciones; stock 19.123; cuota usada 877 |

El resultado corresponde a este ensayo local, no representa 20 profesionales diferentes ni la latencia y capacidad de AWS. La medición histórica con Node descrita arriba es una prueba distinta.

## OWASP ZAP: análisis activo limitado — 16 de noviembre de 2026

En la copia Docker aislada del commit `cb734b0`, ZAP D-2026-10-08 ejecutó un análisis activo autenticado de `GET /reportes?tipo=entrega`, sin recorrido recursivo. Se comprobó antes del análisis que la sesión de administrador recibía HTTP 200 y la vista de reportes. La cola de análisis pasivo terminó. No se analizaron todos los roles, rutas ni formularios de escritura.

ZAP registró 39 alertas entre los mensajes explorados: 6 medias, 13 bajas y 20 informativas; ninguna alta. Son alertas automáticas, no vulnerabilidades confirmadas. Las medias corresponden a `unsafe-eval` y `unsafe-inline` en la CSP; las bajas incluyen la cookie `XSRF-TOKEN` sin HttpOnly, una redirección y cabeceras de aislamiento ausentes. ZAP también marcó como informativo un atributo controlado por el usuario en `tipo`: una comprobación puntual con una cadena de script no apareció sin escapar en la respuesta, lo que no sustituye una revisión completa de XSS.

El análisis se limitó a una ruta y una sesión; no permite declarar aprobado CP-18 para todo el sistema. No se guardan sesiones ni cookies en este archivo.

## Comprobación en Chromium — 16 de noviembre de 2026

En una copia local aislada se abrió el login con Chromium de Playwright, se ingresó como administrador y se comprobaron las vistas de Inventario y Reportes. Esta revisión no incluyó todos los flujos ni las versiones instaladas de Chrome, Edge o Firefox, que no estaban disponibles en el entorno. CP-15 se descartó para la demo por decisión del equipo y no se considera aprobado.

## Construcción limpia de la imagen — 16 de noviembre de 2026

En una copia temporal se construyó la imagen de la aplicación con `docker compose build --no-cache app`, sin reutilizar las capas del proyecto. La imagen resultante ejecutó `php artisan --version` y respondió Laravel 13.37.0. La verificación del flujo completo y de las migraciones se realizó por separado con las imágenes existentes; no se ha repetido sobre la imagen recién construida.
