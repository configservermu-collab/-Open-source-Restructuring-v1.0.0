# Seguridad

## Sesiones de autenticación

El login público y el AdminCP no marcan una sesión como autenticada hasta que `session_regenerate_id(true)` confirma la renovación del identificador. Si la renovación falla, ambos flujos rechazan la autenticación; el AdminCP registra el error de renovación por separado de un fallo de credenciales.

## Configuración de Cron en cPanel

La automatización opcional usa cPanel API 2 porque cPanel no documenta una función UAPI equivalente para `Cron::add_line`; API 2 está obsoleto. El AdminCP usa HTTPS con validación del certificado, limita el host DNS a IPv4 pública y no sigue redirecciones. Los parámetros de la operación van en el cuerpo POST, no en la URI; el token temporal viaja en el encabezado Authorization, no se guarda ni se incorpora a la tarea cron. Los errores mostrados no incluyen la respuesta de cPanel. El operador debe revocar el token temporal después de configurar la tarea. La configuración manual sigue disponible si API 2 está deshabilitado.

La comprobacion y el alta de la tarea automatica usan `includes/config/cpanel_cron_setup.lock` con permisos POSIX `0600`; el archivo queda fuera de Git y se libera al terminar la solicitud.

## Mercado Pago

El token de acceso y el secreto de firma de Webhooks se configuran desde el AdminCP. Los campos son de contraseña, no vuelven a imprimir sus valores y, al dejarlos vacíos, se conservan. Se migran desde la configuración XML anterior a `includes/config/mercadopago.secrets.json`, con permisos privados y excluido de Git; el XML se limpia al poder escribirlo. La URL de notificaciones debe usar HTTPS. El token se envía al API de Mercado Pago en un encabezado Bearer. El callback valida `x-signature` y `x-request-id` con HMAC-SHA256 antes de consultar el pago.

La ruta antigua `api/mercadopago/mercadopago.php` es un endpoint público de compatibilidad que responde con una redirección HTTP 302 al flujo activo `/donation/mercadopago/`; la ruta actual no lee ni emite credenciales del proveedor. El callback consulta el API con el token del módulo y valida el identificador, la cuenta, el paquete, el importe y la moneda antes de acreditar. Mercado Pago y PayPal usan un ledger con clave única por proveedor y transacción; la inserción del ledger y el incremento atómico del saldo comparten una transacción SQL. El instalador crea el ledger en ambas bases configuradas y el AdminCP ofrece la migración web para instalaciones existentes. Los callbacks y el wrapper heredado ya no escriben logs de depuración ni payloads, emails o configuración de créditos; `api/mercadopago/resource/.htaccess` deniega archivos `.log` heredados y `resource/class/.htaccess` bloquea el acceso HTTP directo a la biblioteca interna. PayPal reenvía el cuerpo IPN original a la URL de verificación con límite de tamaño y timeouts; ante errores de red o respuesta HTTP inesperada responde 503 para permitir reintentos. El endpoint PayPal IPN `api/paypal.php` acepta solo POST y devuelve 405 con `Allow: POST` ante otros métodos; también limita el cuerpo a 64 KiB y responde 413 antes de cargar WebEngine o contactar a PayPal. El webhook de Mercado Pago acepta solo POST y limita el cuerpo a 64 KiB, con respuestas 405/413 antes de cargar WebEngine.

La vista de donaciones crea una preferencia solo tras una solicitud POST con CSRF. El servidor selecciona de nuevo el pack desde su configuración y no confía en precio, moneda, créditos o cuenta enviados por el navegador. Los packs sin destino de créditos configurado y las monedas sin código válido no se ofrecen; el builder verifica que la referencia externa coincida con los créditos y el ID del destino antes de solicitar checkout.

El formulario SQL del instalador no vuelve a renderizar la contraseña enviada, usa un campo de tipo contraseña y escapa los demás valores reflejados en HTML. Si falla la validación o la conexión, elimina la contraseña de la sesión y el operador debe introducirla de nuevo.

El loader del instalador usa rutas relativas para sus enlaces y no refleja `HTTP_HOST` en la URL base.

El reinicio del instalador requiere POST y el token CSRF de sesión; un enlace GET externo ya no borra el progreso de instalación.

El paso 1 no crea archivos de aplicación al mostrar el formulario. Verifica los directorios padre y crea los archivos faltantes solo tras la acción POST protegida con CSRF; limita las rutas de destino a rutas relativas bajo `includes/` y aplica `0600` en Unix a los archivos nuevos; limpia la caché de estado antes de verificar los permisos resultantes.

El ledger evita volver a acreditar una transacción aunque el callback se repita. El SQL para instalaciones nuevas define un índice único sobre `id_compra`; la migración AdminCP inspecciona el esquema existente y agrega un índice único equivalente solo cuando no detecta duplicados. Si encuentra IDs repetidos, marca la migración pendiente y conserva los registros para revisión manual, sin borrar ni cambiar pagos. En Mercado Pago, si un insert de historial pierde una carrera contra otra solicitud, el callback vuelve a leer y actualizar la fila antes de continuar; si no puede hacerlo devuelve 503. PayPal correlaciona reembolsos con el pago original mediante `parent_txn_id` y exige persistir una fila de auditoría equivalente antes de confirmar el IPN; los fallos de persistencia devuelven 503 para reintento. El instalador solo asigna AdminCP a una cuenta existente en SQL Server.

## Sesiones y AdminCP

Los formularios públicos de inicio de sesión, registro, cambio de correo y recuperación de contraseña validan CSRF; cerrar sesión también requiere POST y CSRF en las vistas públicas y del AdminCP. Las operaciones de cambio de clave de juego conservan el esquema de credenciales de MU Online.

El login cuenta fallos de nombres de usuario inexistentes por IP y responde con el mismo error que una contraseña incorrecta. Si SQL Server no puede consultar el limitador, el login falla cerrado; la carrera entre solicitudes de la tabla FLA todavía requiere prueba con SQL Server y revisión de su esquema existente.

El inicio de sesión configura cookies HttpOnly, SameSite=Lax y Secure cuando la solicitud llega por HTTPS, activa el modo estricto de sesiones y renueva el identificador después de autenticar. El AdminCP conserva la sesión de la cuenta del juego como identidad autorizada, y ahora exige además una contraseña administrativa independiente de 12 a 72 bytes con hash `password_hash()` y un código TOTP compatible con Google Authenticator; el mismo límite se valida al alta y al login. El primer alta solo está disponible para una sesión de juego con nivel AdminCP autorizado. El desafío administrativo vincula su identidad con la sesión principal, renueva la actividad en cada solicitud y caduca tras 15 minutos de inactividad; regenera el identificador de sesión al completarse y reserva de forma atómica intentos por IP y cuenta antes de validar credenciales; la IP efectiva solo usa cabeceras reenviadas cuando el peer coincide con los rangos CIDR privados de includes/config/trusted_proxies.json; si la lista falta o no es valida, se conserva REMOTE_ADDR. Las rutas AJAX administrativas revisadas exigen el desafío de AdminCP; las mutaciones exigen POST y CSRF. Las credenciales y los registros administrativos quedan en `includes/config/` e `includes/logs/`, protegidos por reglas `.htaccess`.

El almacenamiento administrativo es JSON privado en el servidor y no se incluye en el repositorio. Las reglas `.htaccess` protegen las carpetas en Apache; si el hosting atiende PHP con Nginx sin pasar por Apache, debe aplicar también una denegación HTTP equivalente para `includes/config/` e `includes/logs/`. La recuperación desde cPanel requiere al propietario y se describe a continuación; no se debe borrar el archivo de autenticación desde una sesión pública ni reutilizar la contraseña de juego como sustituto.

Para recuperar el segundo factor desde cPanel, el propietario debe detener el uso del AdminCP, abrir el Administrador de archivos y eliminar `includes/config/admincp_auth.json` y su archivo `.lock`. Esto restablece el enrolamiento para las cuentas que ya tienen acceso al AdminCP de WebEngine; cada una debe volver a registrar una contraseña administrativa y un TOTP desde `/admincp/auth.php` usando HTTPS. No se debe descargar ni compartir el JSON. Si el primer factor de una cuenta está comprometido, hay que resolverlo primero en el sistema de cuentas del juego. La restauración completa de un respaldo privado también restablece las credenciales anteriores.

## API de tareas programadas

El endpoint de cron compara la clave configurada con `hash_equals()`, acepta `Authorization: Bearer …` y serializa las ejecuciones con un lock privado. El AdminCP envía la clave en el cuerpo POST del botón manual y evita incluirla en la URL. La configuración general la presenta como campo de contraseña: dejarlo vacío conserva claves existentes; las claves nuevas o rotadas se limitan a 32–512 caracteres ASCII alfanuméricos o `. _ ~ -` para poder usarlas en el comando shell cPanel. El endpoint no acepta la clave por URL. Migra cualquier tarea programada antigua al encabezado Bearer; rota la clave si estuvo en una URL para que deje de ser válida aunque permanezca en logs HTTP. El estado de tarea guarda nombres de archivo, tiempos y mensajes genéricos, nunca mensajes crudos de PDO o SQL Server. El entrypoint heredado `includes/cron/cron.php` depende del bloqueo HTTP de toda la carpeta `includes/`; en Nginx sin Apache, el proveedor debe denegar `/includes/` por completo para impedir la ejecución directa sin token.

El logger de consultas de respaldo guarda solo SQLSTATE y código del controlador, con permisos `0600`; los mensajes crudos del proveedor no se escriben en ese archivo ni se devuelven como error de conexión.

Los encabezados CF-Connecting-IP y X-Forwarded-Proto solo se aceptan cuando REMOTE_ADDR coincide con un rango CIDR de includes/config/trusted_proxies.json. Mantén la lista actualizada y configura el proxy para sobrescribir ambos encabezados; sin un archivo válido se ignoran.

## Dependencias

La auditoría de `api/mercadopago/composer.lock` del 27-12-2026 no encontró avisos de vulnerabilidad publicados. Detectó `doctrine/reflection` como paquete abandonado, incluido transitivamente por `doctrine/common` 2.13.3 y `doctrine/persistence` 1.3.8; Composer sugiere `roave/better-reflection`. No se actualizó el árbol porque requiere revisar compatibilidad del SDK y validar el flujo de pagos.

`guides/.htaccess` deja disponibles las imágenes públicas y bloquea los JSON de guías, locks y temporales de escrituras atómicas. `includes/uploads/guides/.htaccess` deniega HTTP para todos los archivos privados; las imágenes solo se exponen mediante `api/guideimage.php`, que valida tipo, tamaño y contención. Si Nginx sirve estas rutas sin pasar por Apache, el hosting debe denegar HTTP a `/includes/` y proteger los datos dentro de `/guides/` dejando públicas únicamente las imágenes permitidas. El fixture de distribución comprueba estas reglas en los ZIP de instalación y actualización.

El contenido enriquecido de una guía se filtra al renderizar con `includes/classes/class.guidehtml.php`: permite etiquetas y atributos acotados, descarta elementos activos y manejadores de eventos, y rechaza esquemas de URL inseguros. Si `DOMDocument` no está disponible o el HTML supera el límite de tamaño, se muestra escapado como texto. `tools/test-guide-html.php` verifica formato permitido y payloads sintéticos de XSS; no carga guías reales.

El importador de plugins acepta únicamente manifiestos XML subidos de hasta 256 KB, los analiza con `LIBXML_NONET` y valida que cada archivo resuelva dentro de la carpeta directa del plugin. Los validadores del runtime existen en `includes/functions.php`, rechazan traversal y enlaces y vuelven a resolver la ruta canónica justo antes de incluir el archivo. El loader no carga plugins cuyo estado sea deshabilitado. Los archivos PHP de plugins siguen siendo código ejecutable; instala únicamente plugins revisados y obtenidos de una fuente de confianza.

## Credenciales expuestas en el historial público

La revisión del commit upstream `5bce155a14ca79146986750c3ede4e8c100715c1` encontró literales con forma de credencial de Mercado Pago en código versionado, incluyendo el callback de pago. No se reproducen sus valores. El propietario debe revocar y rotar todas las credenciales Mercado Pago expuestas desde su cuenta y actualizar la configuración privada del despliegue.

La revisión del archivo versionado `includes/config/modules/register.xml` también encontró un valor en el campo de secreto de reCAPTCHA (línea 6). No se reproduce el valor. El propietario debe rotar el secreto desde Google reCAPTCHA y actualizar la configuración privada antes de distribuir la rama. El valor se retiró del XML versionado; la corrección no limpia el historial público, así que la clave anterior se trata como comprometida.

El secreto nuevo se configura desde el AdminCP en un campo de contraseña que nunca vuelve a mostrarlo y se guarda en `includes/config/register.secrets.json` con permisos privados. El XML conserva únicamente la clave pública. El JSON, su lock y sus temporales están excluidos de Git y protegidos por las reglas HTTP de `includes/`.

Los enlaces nuevos de verificación de cuenta se generan con 24 bytes aleatorios, se codifican en 48 caracteres hexadecimales y se comparan con `hash_equals()`. La comprobación aplica el plazo configurado en AdminCP y elimina solicitudes vencidas. Los enlaces pendientes anteriores siguen siendo compatibles hasta alcanzar ese plazo; no cambia el esquema SQL (`registration_key varchar(50)`).

El canje de GiftCode reserva el uso con UPDLOCK, HOLDLOCK y agrupa el contador, el log y las recompensas SQL en una transacción de la conexión MuOnline. Si falla una operación, el flujo revierte la transacción. La concurrencia real y el comportamiento del driver siguen pendientes de prueba aislada con SQL Server.

La recuperación de contraseña usa tokens aleatorios de un solo uso con caducidad; solo se guarda el hash del token. Las solicitudes se limitan a 20 por IP y hora y a 5 por pareja IP/correo y hora, sin un contador global por correo que permita bloquear la recuperación desde otras IP. El token se entrega en el fragmento del enlace y se consume mediante POST con CSRF. La contraseña la elige el usuario y no se envía por correo. El estado privado se guarda en `includes/config/password_recovery.json`; en POSIX se exige modo `0600`, se rechazan enlaces simbólicos y hard links, y se verifica que el descriptor corresponda al archivo esperado. La lectura se limita a 1 MiB. Windows comprueba que la ruta sea un archivo regular y no un enlace, pero no puede verificar bits de permisos POSIX.

La corrección local elimina los literales del árbol de trabajo, pero no modifica el historial público existente. Durante la revisión, una salida de diff mostró texto eliminado en la conversación; también debe tratarse como divulgado. No publicar cambios ni distribuir paquetes hasta confirmar la rotación y coordinar con los mantenedores la limpieza del historial público. No se intentó autenticar contra Mercado Pago ni verificar el estado de las credenciales.

Además, `includes/config/webengine.json` se retiró del índice de esta rama de trabajo y la copia local se conservó intacta; no se inspeccionó su contenido. El empaquetador ahora bloquea la distribución si esa ruta vuelve a estar versionada. Esto no elimina versiones anteriores del historial ni demuestra si el archivo contiene credenciales activas. Debe revisarse en un entorno seguro, rotar cualquier credencial activa y coordinar la limpieza del historial antes de publicar. La retirada está preparada en el índice, pero no se ha hecho commit ni push.

## Límites de validación

Los 28 fixtures actuales cubren TOTP, hash, persistencia, bloqueo de repetición, límites por IP, sesiones, CSRF, permisos de rutas, instalador y cron. Una prueba SQL sintética ejecutó 16 workers por proveedor y verificó un crédito por transacción en tablas QA temporales; confirmó que se eliminaron al finalizar. Esto no acredita pagos reales ni sustituye callbacks Sandbox. No se contactaron los proveedores ni se ejecutaron callbacks reales. La rotación de credenciales históricamente expuestas, la limpieza de logs temporales anteriores, la configuración privada del despliegue y la entrega real de webhooks requieren validación por el propietario en un entorno de prueba autorizado.


Los archivos bajo `admincp/modules/` se cargan mediante el controlador autenticado del AdminCP y Apache niega su acceso HTTP directo con `.htaccess`. El SQL de instalación también queda bloqueado para descargas directas. En Nginx sin Apache se debe aplicar una denegación equivalente para `admincp/modules/`, `install/sql/`, `includes/config/` e `includes/logs/`.

Apache bloquea HTTP a todo `includes/`. Las imágenes de guías que se guardan bajo `includes/uploads/guides/` se entregan solo mediante `api/guideimage.php`, que acepta nombres simples, valida contención real, tamaño y MIME de raster; no expone JSON, temporales ni scripts. El `.htaccess` anidado conserva la denegación completa y no concede excepciones para imágenes. En Nginx sin Apache se debe aplicar una denegación equivalente para `/includes/`.


## Configuración privada versionada

El índice Git de esta rama tiene preparada la retirada de `includes/config/webengine.json`; el archivo local se conserva y no se leyó su contenido. Las versiones anteriores pueden seguir presentes en el historial remoto. El propietario debe revisar el archivo de forma segura, sustituir credenciales activas y coordinar la limpieza del historial antes de publicar. Esta rama no se debe subir ni distribuir hasta resolverlo.

El SQL de instalación deja vacía la tabla de códigos de regalo. No se distribuyen códigos canjeables precargados; el fixture de empaquetado falla si reaparece una instrucción de inserción para esa tabla.

Los SQL de instalación también dejan vacíos los historiales de intentos fallidos, créditos y canjes de GiftCode. El fixture del empaquetador verifica que no se vuelvan a incluir inserciones iniciales en esas tablas.

## Enlaces de contacto en donaciones

Los campos de contacto de Mercado Pago y PayPal solo se convierten en enlaces si son un correo válido o una URL HTTP(S) sin credenciales embebidas. Otros valores se muestran como texto escapado; no se aceptan esquemas ejecutables como javascript: o data:.
