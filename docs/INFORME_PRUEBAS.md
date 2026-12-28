# Informe de pruebas

**Fecha de revisión:** 28 de diciembre de 2026
**Estado:** parcial; no autoriza una publicación estable ni un despliegue.

## Cobertura ejecutada

- PHP 8.6.1 validó la sintaxis de **487 archivos PHP** con `-n -l` y cero errores. El barrido excluyó configuración/datos privados ignorados por Git, vendor, logs, caché y subidas; no ejecuta la aplicación ni prueba el SAPI de hosting.
- Pasaron los **28 fixtures PHP** `tools/test-*.php`, incluidos instalador, sesión, CSRF, AdminCP (incluida la asociación y expiración de su sesión), UserCP, rutas de plugins, registro, GiftCode, ledger, Mercado Pago, PayPal, recuperación, proxy y cron. Las comprobaciones de permisos POSIX se ejecutaron aparte con PHP 8.2 en Ubuntu 22.04/WSL y `sys_temp_dir=/tmp` de forma local; las capacidades de symlink siguen dependiendo del sistema.
- Los 28 fixtures se ejecutaron con `error_reporting=-1` y `display_errors=1`: cero fallos y sin warnings, notices ni deprecaciones emitidos por las pruebas.
- El fixture del paso 2 del instalador ejecutó el handler con una base de datos simulada: el camino QA avanzó la sesión sin credenciales SQL, y los casos de CSRF inválido y QA desactivado quedaron bloqueados. No abrió PDO ni escribió en SQL.
- Seis fixtures relacionados con permisos POSIX pasaron con PHP 8.2 en Ubuntu 22.04/WSL y temporales nativos `/tmp`: instalador, TOTP AdminCP, recuperación, secretos Mercado Pago, proxy y lock de Cron. Se verificaron modos 0700/0750, rechazo de 0755/0770, archivo 0600 y enlaces simbólicos según disponibilidad. Esto no sustituye cPanel real.
- Un probe con Windows Integrated Authentication ejecutó `SELECT 1` en la base QA configurada; fue de solo lectura y no modificó tablas ni datos.
- Apache aislado sirvió el workspace oficial. La raíz y login respondieron HTTP 200; `/install/` respondió 302 hacia `install.php`, y `/admincp/` respondió 302 hacia `/install/`, por lo que la instalación QA aún no está lista para validar paneles. `/?page=usercp` respondió 200; el código fuente exige sesión, pero el estado HTTP por sí solo no prueba el flujo autenticado. No se ejecutó una instalación ni se envió un formulario por navegador; el handler del paso 2 se probó aparte mediante un POST sintético y una base de datos simulada.
- `tools/test-payment-idempotency-concurrency.php` pasó en QA local con 16 workers sintéticos por proveedor: un ledger ganador y un crédito sintético único por transacción de Mercado Pago y PayPal. Usó tablas globales temporales con nombres aleatorios y confirmó que se eliminaron. También ejecutó la consulta de metadatos `OBJECT_ID` usada por el wrapper, en modo de solo lectura y sin mostrar su resultado. Esto prueba el primitivo SQL bajo concurrencia, no callbacks completos ni la integración con los proveedores.
- `tools/test-cron-runtime-state.php` pasó: confirmó que los helpers del runner existen, que el path queda bajo el directorio Cron, que el lock exclusivo rechaza concurrencia y que el estado sintético se persiste y se lee.
- `tools/test-mercadopago-legacy-credit-once.php` pasó: el helper legado de crédito requiere una referencia de transacción y delega al ledger; la clase ya no crea tablas con DDL desde el callback ni escribe logs de depuración. Los `.log` heredados quedan bloqueados por Apache.
- Apache devolvió 403 en una petición HEAD a la biblioteca interna de Mercado Pago y a la ruta del log heredado; no se solicitó ni imprimió contenido del archivo de log.
- El harness `tools/test-package-release.ps1` pasó con plantillas sintéticas: ZIP, hashes, dependencias, SQL, exclusiones y detección de secretos XML/JSON. También confirma SDK `mercadopago/dx-php` acorde con `composer.lock`, presencia de `vendor/autoload.php` y exclusión de paquetes Doctrine residuales no instalados. No se generaron ZIP finales desde la configuración real.
- `git diff --check` pasó en los cambios revisados.

## Límites de estas pruebas

Los fixtures son sintéticos; el handler del instalador se probó con una base de datos simulada y el test concurrente usa tablas temporales QA. Las comprobaciones POSIX se ejecutaron en WSL, no en el SAPI Linux de cPanel. Las pruebas no demuestran el comportamiento del SAPI cPanel ni sustituyen las pruebas funcionales completas de instalación, autenticación y pagos.

Todavía no se validaron una instalación desde cero ni una actualización por navegador, la carga de extensiones en cPanel, permisos en el SAPI de cPanel, la configuración real del Cron, entrega de correo, navegación automatizada autenticada de la CMS ni callbacks Sandbox completos de Mercado Pago o PayPal. La carrera SQL sintética no ejecuta la lógica de los callbacks. No se ejecutaron callbacks contra proveedores ni se acreditaron saldos reales.

## Puertas pendientes para liberar

- Completar instalación, autenticación, AdminCP, UserCP y actualización en un entorno de prueba autorizado con SQL Server.
- Validar HTTPS, reglas de acceso HTTP y permisos en el SAPI y la configuración cPanel de destino.
- Probar notificaciones y reintentos de pagos Sandbox sin usar cuentas de producción.
- Conciliar manualmente los pagos históricos aprobados que no tengan ledger antes de reactivar callbacks reales; la migración no reconstruye acreditaciones ni acredita automáticamente.
- Revocar y rotar las credenciales Mercado Pago y reCAPTCHA que aparecieron en el historial público; coordinar con los mantenedores la revisión de limpieza del historial.
- Revisar las plantillas de configuración de distribución y aprobar la versión final.

Hasta que estas puertas tengan evidencia, la rama y este informe permanecen en estado parcial. No hay ZIP estable aprobado para instalaciones nuevas o actualizaciones.
