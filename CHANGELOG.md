# Changelog

Todos los cambios de la rama en desarrollo se registran aquí.

## v1.0.0-beta.1 (2026-12-28)
- El instalador identifica Open Source Restructuring v1.0.0 en el título, la cabecera y el pie, y conserva la atribución de WebEngine/ConfigServerMU.
- El empaquetador permite los valores sintéticos de ajustes no secretos de cifrado y longitud, manteniendo el rechazo de credenciales; queda cubierto por el fixture del paquete.
- Se incorpora la fuente completa del SDK Mercado Pago 3.17.0 fijada en composer.lock para que la integración de pagos funcione en cPanel sin ejecutar Composer.
- Se prepara esta versión como pre-release de pruebas para cPanel; no se declara estable y quedan pendientes la instalación real, las pruebas Sandbox completas y la rotación de credenciales históricamente expuestas.
- El instalador ahora puede usar la conexión Windows Integrated Authentication existente solo cuando el selector QA explícito, loopback, Windows y PDO_SQLSRV están activos; propaga el modo por los pasos SQL y persiste el archivo QA seleccionado. La autenticación convencional de cPanel conserva sus campos.
- Se retiró de la verificación IPN de PayPal la rama heredada de `get_magic_quotes_gpc()`, eliminada de PHP moderno. El fixture de correlación detecta futuras referencias a esa función.
- README, SECURITY y la guía de compatibilidad PHP ahora reflejan el estado reciente de lint, fixtures y empaquetado sintético, y distinguen QA local no instalado de validación autenticada o cPanel pendiente.
- The main and AJAX bootstraps enforce the configured HTTPS origin before starting sessions; HTTP GET/HEAD requests redirect safely and other methods fail closed. Trusted TLS proxies are honored, while loopback HTTP remains available for development.
- El detalle público de guías filtra el HTML enriquecido mediante una allowlist; descarta contenido activo y escapa el contenido si no está disponible `DOMDocument`.
- Los enlaces nuevos de verificación de cuenta usan un token aleatorio de 24 bytes; la comprobación ahora compara el token en tiempo constante y aplica el plazo de verificación configurado.
- El canje de GiftCode reserva el uso con bloqueo SQL Server y agrupa el contador, el log y las recompensas en una transacción; los fallos revierten el lote.
- Los métodos placeholder de entrega de objetos GiftCode ahora fallan explícitamente, para que la transacción revierta el canje en lugar de consumir un código sin entregar la recompensa. La entrega de Warehouse/Gremory requiere validar el contrato de la versión MU objetivo.
- The preliminary internal test notes were replaced with a public, limited-scope report. Install and update packages must include it, and the synthetic harness rejects internal environment details.
- El AdminCP puede crear de forma idempotente la tarea maestra mediante el API 2 autorizado de cPanel; la clave temporal solo se usa en la solicitud y se conserva la alternativa manual cuando el API no está disponible.
- Las portadas y miniaturas de guías guardadas bajo `includes/` se entregan mediante un endpoint que restringe nombres, tipo de imagen, tamaño y contención de ruta; el archivo `.htaccess` anidado deniega HTTP directo a esa carpeta.

- El instalador comprueba que la función `chmod` esté habilitada y bloquea la instalación si el hosting no puede aplicar permisos privados; los almacenes sensibles y cron fallan de forma segura cuando la función no está disponible.

### Seguridad y autenticación

- El login público y el AdminCP solo establecen el estado autenticado después de que `session_regenerate_id(true)` confirme la renovación. Si falla, la autenticación no se concede y el AdminCP registra el fallo de renovación por separado.
- Los formularios de login, registro, cambio de correo, recuperación y cierre de sesión usan POST con token CSRF.
- El instalador solo considera disponible un controlador SQL Server cuando está cargada su extensión y PDO lo registra en `PDO::getAvailableDrivers()`.
- El almacenamiento privado de recuperación rechaza locks y estados que sean enlaces simbólicos, verifica la identidad del archivo abierto y limita la lectura a 1 MiB; el fixture cubre tokens de un solo uso, límites y enlaces cuando el sistema permite crearlos.
- Los fallos de login para cuentas inexistentes también se limitan por IP y reciben el mismo error público; los errores al consultar el limitador bloquean el acceso.

- Se añadió una credencial administrativa independiente con hash de contraseña, TOTP, control de repetición y limitación de intentos.
- El limitador del AdminCP reserva cada intento bajo bloqueo por IP y cuenta antes de validar las credenciales para que solicitudes concurrentes no superen el umbral.
- Se protegieron las mutaciones AJAX del AdminCP con autorización, POST y CSRF.
- El importador de plugins limita el manifiesto a XML de 256 KB, bloquea acceso de red durante el parseo y restringe los archivos incluidos a la carpeta del plugin. Los plugins deshabilitados ya no se cargan; se eliminó una consulta de versión por HTTP que enviaba la URL pública del sitio.
- El runtime implementa los validadores de ruta del plugin que usan el importador y el loader; rechaza traversal, separadores no admitidos y enlaces antes de incluir un archivo. En una validación anterior, PHP 8.6.1 validó 478 archivos PHP y pasaron los 26 fixtures `tools/test-*.php`.
- Se detectó que el contenido de `vendor/mercadopago/dx-php` no coincidía con los metadatos de Composer: contenía código 2.2.1 aunque `composer.lock` fija 3.17.0. Se conservó un respaldo verificado y se reinstaló solo ese paquete desde el lock; el checkout de preferencia ahora se prueba con el cliente HTTP simulado de SDK 3.
- Las cargas privadas de guías bajo `includes/uploads/guides/` quedan bloqueadas para todo acceso HTTP; las imágenes públicas se entregan por el endpoint validado `api/guideimage.php`.
- La prueba sintética concurrente de ledger ejecutó 16 intentos por proveedor y verificó un único crédito por transacción para Mercado Pago y PayPal. El harness sintético de empaquetado también pasó; estas pruebas no sustituyen las callbacks Sandbox ni aprueban la publicación de ZIPs.
- Un fixture de runtime Cron verifica helpers definidos, contención de rutas, lock exclusivo y persistencia de estado con archivos temporales sintéticos.
- Los 26 fixtures se volvieron a ejecutar en PHP 8.6.1 con `error_reporting=-1`; terminaron sin fallos ni diagnósticos de runtime.
- El wrapper heredado de Mercado Pago ya no escribe detalles de configuración en `mp_debug.log`, no crea tablas de pagos sin el índice único mediante DDL automático y solo acredita mediante el ledger cuando recibe una referencia de transacción. Apache deniega `.log` heredados y el acceso HTTP directo a la biblioteca.
- La prueba de concurrencia del ledger también confirmó que PDO_SQLSRV ejecuta la consulta de metadatos `OBJECT_ID` del wrapper sin modificar datos.
- El empaquetador rechaza vendor de Mercado Pago desincronizado con `composer.lock` y el fixture verifica la versión instalada dentro de ambos ZIP sintéticos.
- El controlador del AdminCP exige CSRF en las solicitudes POST y añade el token a los formularios locales. Las acciones de borrado, cambios de estado y mantenimiento que antes modificaban datos mediante GET ahora usan POST.
- El selector de configuración del administrador de módulos acepta solo nombres de archivo simples y rechaza rutas manipuladas.
- Se reparó el guardado de traducciones de guías: las pantallas usan el bootstrap y la autenticación AdminCP existentes, y el endpoint JSON valida POST, CSRF, ID, idioma y límites de datos.
- El guardado de traducciones serializa cambios por guía y reemplaza el JSON mediante un archivo temporal; el modo “añadir” rechaza idiomas existentes para evitar sobrescrituras silenciosas.
- Las rutas de alta, edición y eliminación de guías usan escritura atómica y locks compartidos por guía; las subidas validan contenido de imagen, tamaño y permisos antes de aceptar el archivo.
- Se añadieron reglas Apache para configuración, logs, módulos administrativos, SQL de instalación y ejecución de scripts dentro de uploads.
- Se externalizan las credenciales de Mercado Pago a almacenamiento privado. Las credenciales históricamente expuestas deben revocarse y rotarse por el propietario antes de publicar.

- La recuperacion usa tokens aleatorios de un solo uso, caducidad, limite por IP y correo, POST con CSRF y una contrasena elegida por el usuario.

### Instalador y pagos

- Se tradujeron al español la bienvenida, la navegación, las etiquetas de compatibilidad y las tareas programadas que se registran en una instalación nueva.
- Se actualizo el SDK oficial de Mercado Pago de 2.2.1 a 3.17.0 y el checkout usa PreferenceClient; el enlace emitido respeta el modo Sandbox y se valida como HTTPS.
- El cliente de distribucion incluye las dependencias Composer del SDK v3; el audit del lock actualizado no reporta advisories.

- Se guarda la clave privada de reCAPTCHA fuera del XML, en `includes/config/register.secrets.json`; el AdminCP usa un campo de contrasena y limpia el valor legado. El propietario debe rotar la clave expuesta.
- Se retiraron del SQL de instalacion las filas con usuario e IP del historial de intentos fallidos; la tabla comienza vacia.

- El instalador configura la autenticación administrativa y escribe la configuración mediante archivo temporal, permisos privados y renombrado atómico.
- El inicio del instalador avanza el asistente mediante POST protegido con CSRF, no mediante una acción GET.
- El paso final no activa la instalación si no puede registrar el evento de configuración AdminCP; si falla la activación posterior, elimina la credencial administrativa temporal.
- El paso 3 del instalador resuelve los archivos SQL desde su propio directorio, sin depender del directorio de trabajo de PHP.
- El instalador solo considera disponible un controlador SQL Server cuando su extensión está cargada y PDO lo registra en `PDO::getAvailableDrivers()`.
- El instalador valida que la cuenta elegida para AdminCP ya exista en SQL Server y conserva el nombre canónico devuelto por la base.
- Los callbacks PayPal correlacionan reembolsos con el pago original, guardan la auditoría de forma idempotente y responden 503 si necesitan un reintento.
- El callback de Mercado Pago valida firma, pago, moneda, paquete e importe consultando la API del proveedor.
- Mercado Pago y PayPal usan un ledger idempotente para acreditar cada transacción una vez.
- El ledger normaliza IDs enteros nativos a texto antes de registrar créditos y reconocer reintentos correlacionados.
- El webhook de Mercado Pago solo acepta POST y rechaza otros métodos antes de cargar WebEngine.
- El instalador y el AdminCP preparan tablas de pagos faltantes sin borrar registros existentes. La migración inspecciona duplicados antes de añadir el índice único de compras de Mercado Pago en tablas antiguas.
- El instalador y la migración AdminCP verifican tipos, longitudes, nulabilidad, valor predeterminado y unicidad de la pareja del ledger antes de marcarlo como listo; aceptan ambos órdenes de clave y usan el mismo script SQL.
- El webhook de Mercado Pago actualiza la fila de historial cuando detecta una inserción concurrente y devuelve 503 si la actualización no queda confirmada.
- La clave del cron se oculta en Settings; las claves nuevas admiten el formato seguro del comando cPanel y el campo vacío conserva claves instaladas.
- El endpoint de cron ya no acepta su clave en la URL; los Cron Jobs anteriores deben migrarse al encabezado Bearer y las claves usadas en URL deben rotarse.
- Se eliminó `api/mercadopago/probando.php`, un endpoint de prueba sin dependencias funcionales.
- Los callbacks públicos de PayPal y Mercado Pago limitan a 65.536 bytes lo que leen del cuerpo HTTP antes de procesarlo.
- El selector de módulos AdminCP acepta solo segmentos simples, impide rutas fuera del directorio y conserva las rutas anidadas existentes.
- El empaquetador analiza XML y JSON revisados para rechazar valores no vacíos en campos sensibles y limita cada plantilla a 1 MiB.

### Estado de validación

- La sintaxis de los PHP modificados se valida con PHP 8.6.1.
- Las pruebas funcionales contra SQL Server, los flujos completos del instalador, las notificaciones reales de prueba y el empaquetado siguen pendientes.
- Se retiraron códigos de regalo precargados del SQL de instalación; la tabla se crea vacía y el fixture del paquete verifica esa condición.
- Los historiales de intentos fallidos, créditos y canjes de GiftCode se crean vacíos; la prueba de distribución rechaza semillas de datos en esas tablas.


### Enlaces de contacto en donaciones

- Las vistas de Mercado Pago y PayPal aceptan correos y enlaces HTTP(S) como contacto; los demas valores se muestran escapados como texto y no se convierten en enlaces activos.


### Instalador de conexión SQL

- El paso 2 presenta en español la conexión a las bases principal/secundaria y el controlador PDO; los mensajes de fallo son genéricos y no incluyen parámetros de conexión.

- Los errores del instalador se escapan al renderizarlos en HTML para evitar inyección desde mensajes de excepción.

- Se completó la traducción al español de los textos visibles del instalador, incluidos requisitos, conexión SQL, tablas y cuenta administradora.

- La migración de secretos Mercado Pago conserva el XML heredado si el guardado privado falla.

- Se escapan los valores heredados del formulario de Mercado Pago y los títulos de moneda que genera el selector compartido del AdminCP.

- El instalador comprueba SimpleXML, requerido para leer configuraciones de módulos y migrar secretos heredados.

- El instalador comprueba el historial de Mercado Pago en ambas bases configuradas y valida sus columnas e índices antes de permitir continuar.

- El gate del empaquetador exige el SQL de historial de Mercado Pago en los dos ZIP y verifica la integración de su validador por base.

- La migración de pagos marca el historial como pendiente si falla la comprobación completa de esquema, aunque haya un índice único presente.

- AdminCP valida las columnas del historial antes de reparar el índice de compras, evitando cambiar tablas incompatibles.

- El fixture de sesiones comprueba el modo estricto, transporte por cookies y rotación de ID para el login y el segundo factor administrativo.

- El botón de logout del sidebar usa POST con CSRF en lugar de un enlace GET.

- Se añadió un fixture estático para exigir autorización de AdminCP y POST+CSRF en todos los endpoints AJAX que mutan datos.


### Origen canónico y enlaces de autenticación

- Los enlaces de verificación y recuperación se generan desde `website_origin`, nunca desde el encabezado `Host` del visitante. El instalador y Website Settings permiten configurar el origen HTTPS; sin él, las rutas generales quedan relativas y los correos que requieren enlaces se detienen de forma segura.

- Validación previa en PHP 8.6.1: 513 archivos PHP sintácticamente válidos (excluye vendor, configuración y datos privados) y 26 fixtures con E_ALL/display_errors, sin fallos ni diagnósticos. El test de empaquetado sintético también pasó tras reparar el filtro de vendor.
- El fixture del instalador y un comentario de ranking quedaron corregidos a UTF-8 válido; lint PHP y fixture del instalador pasaron de nuevo.
- Se implementó `isAdmincpAuthenticated()` para vincular la segunda sesión al usuario de WebEngine, renovar actividad y vencer autenticación administrativa tras 15 minutos inactivos. Se añadió un fixture de asociación, vencimiento y rechazo de marcas de tiempo futuras.
- Validación posterior: PHP 8.6.1 revisó 514 archivos sin errores; los 27 fixtures pasaron con E_ALL y `display_errors=1`, sin diagnósticos.
- La verificación de contraseña AdminCP aplica en el login el mismo rango de 12 a 72 bytes que el alta; un fixture rechaza sufijos que exceden el límite.
- Las comprobaciones POSIX usan clearstatcache() antes de verificar permisos después de chmod, para evitar que la caché stat reporte el modo anterior. Los seis fixtures de permisos/almacenes privados pasaron en Ubuntu 22.04/WSL con /tmp nativo.
- Validación actual con PHP 8.6.1: 487 archivos pasaron `-n -l`; 28 fixtures terminaron sin fallos ni diagnósticos; la carrera SQL sintética volvió a pasar con 16 workers por proveedor y tablas temporales eliminadas. El harness de paquetes sintéticos terminó con código 0 después de actualizar la documentación. La instalación completa, Sandbox, cPanel y ZIP final siguen pendientes.
