# Fuentes de los documentos

`generar-eva3.cjs` contiene el texto y genera la documentación técnica y el informe 3 en Word, HTML y PDF. El manual de usuario se mantiene por separado y no se sobrescribe con este generador. Las imágenes se leen de `entregables-cesfam/capturas/`.

El generador requiere Node.js, `docx` 9.5.1, `playwright-core` 1.56.1 y Chromium. Las dependencias deben instalarse en un directorio de herramientas aislado, no en el directorio de la aplicación Laravel. `CESFAM_SALIDA` identifica la ruta absoluta de `entregables-cesfam`; `CHROMIUM_PATH` identifica el ejecutable de Chromium. El directorio de los paquetes debe estar disponible a través de `NODE_PATH` o de la resolución habitual de Node.

Ejemplo desde Linux, con herramientas ya instaladas fuera de la aplicación:

```bash
CESFAM_SALIDA=/ruta/absoluta/entregables-cesfam \
CHROMIUM_PATH=/ruta/a/chromium \
NODE_PATH=/ruta/a/node_modules \
node /ruta/absoluta/entregables-cesfam/fuentes/generar-eva3.cjs
```

La salida reemplaza los archivos con los mismos nombres; conserva una copia antes de regenerar documentos editados manualmente. El contenido de referencia es el estado del repositorio `eade3bb` y las evidencias históricas indicadas en los propios documentos: actualizar esos datos después de verificar una versión o pruebas nuevas.
