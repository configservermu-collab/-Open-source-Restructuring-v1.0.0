# Preparación de configuración de distribución

Este procedimiento es para mantenedores y no forma parte de los ZIP para clientes.

## Puerta de seguridad

El empaquetador de release no lee ni copia el directorio privado actual `includes/config/`. Requiere una copia externa, revisada y saneada, con todas las plantillas XML/JSON versionadas y `webengine.json.default`. Antes de marcarla como revisada, el propietario debe confirmar que no contiene credenciales, datos de despliegue, cuentas, tokens ni claves.

La copia externa debe incluir un archivo `DISTRIBUTION_APPROVED.txt` con el contenido exacto:

```text
CONFIGURATION_TEMPLATES_REVIEWED_FOR_DISTRIBUTION
```

El empaquetador rechaza `webengine.json`, credenciales de AdminCP/Mercado Pago, locks, temporales, logs y archivos `.env`. No inspecciona el contenido de configuraciones privadas del checkout. El marcador es una constancia del mantenedor, no un análisis automático de secretos.

Además, antes de generar cualquier paquete de release, crea `RELEASE_GATES_APPROVED.txt` en la copia externa con el valor exacto ligado a la versión solicitada:

```text
RELEASE_GATES_APPROVED_FOR_VERSION=1.0.0
```

El propietario solo debe crear este marcador después de revisar/rotar las credenciales expuestas, resolver la configuración privada versionada, completar las pruebas de cPanel/SQL/pagos y revisar la distribución. El empaquetador exige que la versión del marcador coincida con `-Version`; no crea este archivo automáticamente. El fixture usa valores sintéticos y no aprueba un release real.

## Candidato de prueba para cPanel

`tools/package-release.ps1 -Preview` genera un candidato de QA sin `DISTRIBUTION_APPROVED.txt` ni `RELEASE_GATES_APPROVED.txt`. La versión debe contener `preview`, `pre`, `rc`, `beta`, `alpha` o `qa`. El empaquetador excluye por nombre configuraciones runtime/privadas y temporales antes de leerlas, valida el resto de XML/JSON y rechaza valores privados bajo nombres sensibles. Ambos ZIP incluyen `CANDIDATO_PREVIEW.txt`; no se deben redistribuir como release. Esta modalidad permite validar instalación y actualización en un cPanel de pruebas sin marcar puertas pendientes como aprobadas.

## Paquetes que prepara el script

- El ZIP de instalación contiene la copia revisada, un seed generado con `webengine_cms_installed=false`, dependencias Composer ya instaladas y las instrucciones de cPanel.
- El ZIP de actualización conserva la configuración existente: no incluye `webengine.json`, XML/JSON de configuración, uploads, caché ni el frontend del instalador. Incluye `install/sql/` para las migraciones web y `api/mercadopago/vendor/` para no pedir Composer al cliente.
- Cada ZIP incorpora `MANIFEST.sha256`; la salida externa contiene ambos manifiestos y `SHA256SUMS.txt` con los hashes de los ZIPs y manifiestos.
- No se sobrescriben directorios de salida existentes. El empaquetador debe ejecutarse fuera del checkout y no publica ni sube artefactos.

## Validación local del empaquetador

`tools/test-package-release.ps1` crea plantillas sintéticas fuera del checkout y comprueba los dos ZIP, sus manifiestos, la inclusión de dependencias/SQL, la coincidencia entre la versión instalada de Mercado Pago y `composer.lock`, y la exclusión de configuración runtime y uploads. Esta prueba no aprueba las plantillas reales ni habilita distribución.

No generar un ZIP final hasta completar la revisión de configuración, la rotación de credenciales históricamente expuestas y las pruebas de cPanel, SQL Server y pagos listadas en `INFORME_PRUEBAS.md`.

El empaquetador rechaza archivos, directorios y componentes de ruta que sean enlaces simbólicos o junctions, tanto en el checkout como en la copia externa revisada. La comprobación ocurre antes de leer plantillas y antes de copiar archivos a los ZIP. El fixture de empaquetado incluye una prueba negativa con un junction en la copia externa.

El fixture de distribución exige que las tablas de fallos de login, créditos y GiftCode se creen vacías. No se distribuyen historiales ni códigos canjeables precargados.
El empaquetador valida XML y JSON de la copia externa revisada o de las plantillas públicas seleccionadas para un preview. Rechaza valores no vacíos bajo nombres de campos que indiquen contraseñas, secretos, tokens o claves, y limita cada plantilla a 1 MiB y 64 niveles anidados. Los ajustes `change_password_email_verification` y `change_password_request_timeout` no son credenciales y se permiten de forma explícita. Los mensajes identifican solo la ruta del archivo, nunca el valor. La detección es deliberadamente conservadora, pero no sustituye la revisión humana: un secreto bajo un nombre inesperado todavía requiere ser detectado por el mantenedor antes de crear `DISTRIBUTION_APPROVED.txt`.
