# Instalación en cPanel

**Estado:** hay un candidato `cpanel-preview` para que el responsable lo instale y pruebe manualmente en un cPanel de QA. La instalación completa en cPanel sigue pendiente; el candidato no está aprobado como versión estable.

## Requisitos del hosting

PHP debe detectar HTTPS mediante la variable de servidor HTTPS o el puerto 443. La CMS ignora encabezados reenviados salvo que el peer figure en `includes/config/trusted_proxies.json`. Para Cloudflare u otro proxy TLS, copia `includes/config/trusted_proxies.json.example` a `includes/config/trusted_proxies.json`, añade los rangos CIDR oficiales de los proxies, limita el archivo a permisos 600 y configura el proxy para sobrescribir CF-Connecting-IP y X-Forwarded-Proto. Restringe además el origen para aceptar tráfico solo desde esos proxies.

- PHP 8.6.x (probado localmente con 8.6.1), `PDO` y `pdo_sqlsrv` o `pdo_dblib`. La CMS requiere además `OpenSSL`, `cURL`, `GD`, `XML`, `SimpleXML`, `DOM`, `mbstring`, `iconv` y `JSON`; el instalador comprueba estas extensiones. Microsoft Drivers for PHP 5.14.0 admite PHP 8.6 y requiere Microsoft ODBC Driver 17 o 18. El proveedor debe habilitar una compilación que coincida con la versión, arquitectura y modo TS/NTS del PHP web, no solo el CLI. Revisa la [matriz oficial de compatibilidad](https://learn.microsoft.com/en-us/sql/connect/php/microsoft-php-drivers-for-sql-server-support-matrix?view=sql-server-ver17) y los [requisitos del driver](https://learn.microsoft.com/en-us/sql/connect/php/system-requirements-for-the-php-sql-driver). En un host Linux, la compatibilidad publicada del driver 5.14.0 requiere SQL Server 2016 o posterior; confirma la versión de la instancia antes de elegir `pdo_sqlsrv`. Consulta la [información oficial del driver Microsoft](https://github.com/microsoft/msphpsql).
- SQL Server accesible desde la cuenta web. Confirma con el proveedor el host, puerto, credenciales, permisos y salida de red hacia SQL Server; MySQL no sustituye este requisito.
- Apache con reglas `.htaccess` activas. En Nginx sin Apache, el proveedor debe aplicar reglas equivalentes para proteger las rutas descritas abajo y toda la ruta HTTP `/includes/`.
- HTTPS activo antes de configurar pagos o autenticación administrativa. Cuando `website_origin` usa HTTPS, los bootstraps de la CMS redirigen solicitudes GET/HEAD HTTP al origen HTTPS canónico y rechazan otros métodos antes de iniciar la sesión. Los orígenes HTTP quedan limitados a loopback para desarrollo local.

La CMS no incluye credenciales de despliegue. No copies valores privados a archivos del repositorio, capturas, tickets ni logs.

El SAPI web debe mantener habilitada la función `chmod`: el instalador la comprueba antes de continuar porque necesita aplicar permisos privados a configuración y secretos. Los almacenamientos privados y el cron también fallan de forma segura si no pueden aplicar permisos. Si el proveedor la deshabilita en `disable_functions`, pide que la habilite para el dominio; la CMS no guardará esos archivos con permisos más amplios.

## Preparar archivos y permisos

EasyApache 4 admite PHP 8.6; el perfil predeterminado de cPanel puede no incluirlo. Si la opción no aparece en MultiPHP Manager, pide al proveedor que habilite PHP 8.6.x y los controladores PDO SQL Server para la cuenta. El runtime web debe cargar las mismas extensiones; consultar `php -v` en CLI no lo demuestra. Consulta la [documentación de EasyApache 4](https://docs.cpanel.net/ea4/basics/about-easyapache-4/) para confirmar las versiones disponibles en el servidor.

1. Sube y extrae el ZIP de instalación marcado `cpanel-preview` mediante el Administrador de archivos de cPanel. El paquete es solo candidato de QA e incluye `CANDIDATO_PREVIEW.txt`; no lo redistribuyas como versión estable.
2. Configura la versión y extensiones PHP desde las herramientas de cPanel disponibles para tu cuenta. Si PHP 8.6.1 o el controlador SQL Server no aparecen, solicita su habilitación al proveedor.
3. Mantén como propietario de los archivos la cuenta cPanel. Evita permisos `777` y no hagas directorios escribibles para otros usuarios del servidor.
4. Permite escritura del usuario PHP durante la instalación en `includes/config/`. La aplicación también necesita escribir en `includes/logs/`, `includes/cache/` y `includes/uploads/` para las funciones que usan esos directorios. Ajusta permisos mediante el Administrador de archivos a los mínimos que permita el modo de ejecución del hosting.
5. El paso 1 verifica que `includes/config/` permita escritura al propietario y no conceda escritura grupal ni acceso a otros; acepta directorios como `0700` y `0750`. La configuración web y los archivos JSON de autenticación y secretos se guardan con objetivo `0600`. Si el hosting no permite esos permisos privados, el instalador o el almacenamiento de secretos deben fallar en lugar de guardar una copia con permisos más amplios.


| Recurso | Permiso objetivo | Acceso necesario |
| --- | --- | --- |
| Archivos públicos | 0644 | Lectura del servidor web |
| Directorios públicos | 0755 | Recorrido y lectura del servidor web |
| includes/config/ | 0700 o 0750 | Escritura del usuario PHP durante instalación y guardado privado |
| Configuración, autenticación y secretos | 0600 | Solo el usuario PHP/propietario |
| includes/logs/, includes/cache/, includes/uploads/ | 0750 | Escritura del usuario PHP y lectura funcional de la CMS |
| Archivos privados de logs/caché | 0600 o 0640 | Según el usuario/grupo asignado por cPanel |
| .htaccess | 0644 | Lectura de Apache para aplicar la regla |

Si la cuenta del hosting ejecuta PHP con otra identidad, pide al proveedor un grupo/ACL limitado en lugar de ampliar permisos a todos los usuarios.

Apache bloquea el acceso HTTP a todo `includes/`, además de `admincp/modules/`, `install/sql/` y la biblioteca interna `api/mercadopago/resource/class/`. El paso 1 del instalador comprueba las reglas de denegación en las tres primeras rutas. Las imágenes de guías dentro de `includes/uploads/guides/` se sirven mediante `api/guideimage.php` con validación de ruta, tipo y tamaño; el `.htaccess` anidado conserva el bloqueo total y no permite acceso HTTP directo. No abras `/includes/` para publicarlas. `guides/.htaccess` bloquea los JSON de guías, locks y temporales de escritura. `api/mercadopago/resource/.htaccess` deniega archivos `.log` heredados. Verifica que el proveedor aplique estas reglas.

## Ejecutar el instalador

La contraseña administrativa, los secretos de Mercado Pago y reCAPTCHA, y los tokens activos de recuperación requieren que PHP pueda escribir con permisos privados en `includes/config/`. No descargues ni copies esos JSON. Si el hosting no conserva permisos de propietario, la operación debe detenerse y el proveedor debe corregir la cuenta.

El paso 1 verifica que cada ruta de escritura resuelva dentro de `includes/` antes de aceptarla o crear el archivo pendiente; una ruta que salga de esa carpeta mediante un enlace se marca para revisión.

En Nginx sin Apache, deniega toda la ruta `/includes/`, `admincp/modules/`, `install/sql/` y `/api/mercadopago/resource/class/`; dentro de `api/mercadopago/resource/` deniega los archivos `.log` y conserva accesible solo el callback `success.php` que necesite el proveedor. `api/guideimage.php` entrega las imágenes validadas sin exponer `/includes/`. Dentro de `/guides/`, deniega `.json`, `.lock` y nombres temporales. Una regla `.htaccess` no protege una ruta servida directamente por Nginx.

1. Abre `/install/install.php` por HTTPS.
2. Revisa los requisitos de PHP y completa la conexión a SQL Server con los datos del proveedor.
3. En el paso de tablas, crea las tablas que falten. La opción de recreación solicita confirmación y protege las tablas de pagos contra borrado.
4. En la configuración final, selecciona la cuenta de juego autorizada para AdminCP, define una contraseña administrativa independiente y añade la clave TOTP a una aplicación autenticadora. Confirma el código de seis dígitos antes de terminar.
5. Al completar, el instalador guarda la configuración de forma atómica, genera una clave aleatoria de cron y marca la instalación como terminada. La entrada directa al instalador debe quedar restringida o retirada según la política del hosting.
6. Inicia sesión en el AdminCP con la cuenta de juego y completa el desafío de contraseña administrativa y TOTP.

## Mercado Pago y PayPal

Configura cada proveedor desde su módulo en el AdminCP. Mercado Pago requiere un token privado, un secreto de firma de Webhooks, una URL HTTPS pública y paquetes cuyos precios y créditos coincidan con el pago confirmado por la API. El token y el secreto de firma se guardan fuera del XML público del módulo. PayPal valida su respuesta IPN, correo receptor, moneda y paquete configurado.

Si usas reCAPTCHA para proteger el registro, rota cualquier secreto anterior que haya estado en el repositorio y vuelve a guardarlo desde **AdminCP → Settings → Registration** por HTTPS. El AdminCP lo guarda en configuración privada y deja vacío el campo XML legado; la clave pública puede permanecer en el XML.

Cada pago aprobado se registra en un ledger SQL con clave única por proveedor y transacción. El instalador crea las tablas y el índice único de compras de Mercado Pago para instalaciones nuevas. Si el instalador usa una base secundaria, también crea allí el ledger para que las acreditaciones guardadas en esa base mantengan la misma protección idempotente. En instalaciones existentes, usa **AdminCP → Tools → Migración de pagos** para crear tablas faltantes y añadir el índice único de compras cuando no existan duplicados históricos. Si se detectan duplicados, la herramienta los conserva y pide revisión manual antes de completar la migración.

No apuntes los endpoints a una cuenta real durante una prueba. La integración con SQL Server y notificaciones de prueba todavía necesita validación en un entorno autorizado.

## Tareas programadas y validación

El paso 4 registra las tareas internas. La opción preferida es **cPanel → Advanced → Cron Jobs**, que permite elegir el intervalo y guardar el comando desde el panel, sin SSH. cPanel requiere completar los campos del horario y el comando; consulta su [guía oficial de Cron Jobs](https://docs.cpanel.net/cpanel/advanced/cron-jobs/) si la interfaz del proveedor usa otros nombres.

En **AdminCP → Tools → Cron Job Manager** también puedes solicitar la configuración automática: introduce el host DNS completo de cPanel, el usuario y un token temporal creado en **Manage API Tokens**. La CMS comprueba `Cron::listcron` y solo llama `Cron::add_line` si no existe el comando; la clave de API cPanel se usa en esa solicitud y no se guarda. Revoca el token temporal en cPanel después de configurar la tarea. Esta opción usa cPanel API 2 por HTTPS en el puerto 2083; cPanel lo considera obsoleto y documenta que Cron no tiene equivalente UAPI. Si el proveedor deshabilitó la API, el certificado no valida o el host no es accesible desde PHP, usa los pasos manuales siguientes. [API Tokens de cPanel](https://api.docs.cpanel.net/cpanel/tokens) · [Cron::add_line](https://api.docs.cpanel.net/cpanel-api-2/cpanel-api-2-modules-cron/cpanel-api-2-functions-cron-add_line)

1. En **AdminCP → Tools → Cron Job Manager**, copia el endpoint HTTPS y la clave privada de cron. En **AdminCP → Settings → Website**, el campo de clave queda en blanco para conservarla; para rotarla, introduce una clave aleatoria de 32–512 caracteres ASCII alfanuméricos o `. _ ~ -`.
2. En **Cron Jobs**, selecciona **Once Per Minute** y pega un comando de una sola línea en el campo **Command**. Sustituye ambos marcadores por los valores del AdminCP y usa la ruta absoluta a `curl` que confirme el proveedor:

   ```text
   /usr/bin/curl --silent --show-error --fail --max-time 55 --output /dev/null --header 'Authorization: Bearer PEGA_LA_CLAVE_PRIVADA' 'PEGA_EL_ENDPOINT_HTTPS'
   ```

3. La clave viaja en el encabezado, no en la URL. El comando queda guardado en la configuración privada de tareas de la cuenta cPanel; protege esa cuenta con MFA y no compartas capturas o el comando con el token.
4. Después de actualizar desde una versión anterior, reemplaza cualquier comando que enviara la clave como `?key=...` por el encabezado Bearer de arriba. El endpoint ya no acepta claves en la URL porque los servidores pueden guardarlas en logs; si una clave se usó en una URL, rótala desde Settings.
5. Configura el correo de notificación de cron para la cuenta propietaria. `curl --fail` devuelve error ante respuestas HTTP fallidas y `--show-error` conserva el mensaje de error sin imprimir la clave.
6. Usa **Run** en el AdminCP para la primera ejecución y revisa estado, última ejecución y error genérico. Después comprueba que la tarea de cPanel esté habilitada. El CMS respeta el intervalo interno de cada tarea; una llamada concurrente devuelve HTTP 409.

El runner heredado includes/cron/cron.php solo admite CLI y devuelve 404 en solicitudes HTTP. Para cPanel sin acceso SSH, usa el endpoint público api/cron.php con Authorization Bearer y una clave privada, como en el comando anterior.

Si el proveedor no permite usar `curl` desde Cron Jobs, se puede usar un servicio programador autorizado que admita encabezados HTTP personalizados con `Authorization: Bearer <clave privada>`. Por ejemplo, cron-job.org documenta métodos HTTP, encabezados y un historial de ejecuciones; protege esa cuenta con MFA. No pongas la clave en la URL.

El AdminCP muestra estado, última ejecución, próxima ejecución y el último error genérico registrado. El endpoint y el instalador todavía requieren validación con SQL Server de pruebas y una cuenta cPanel autorizada. No marques la instalación lista para producción hasta completar esas pruebas.

Esta guía no demuestra por sí sola compatibilidad funcional con una cuenta cPanel. La rama sigue pendiente de pruebas de instalación, login/logout, UserCP, AdminCP y pagos Sandbox completos. La carrera sintética del ledger SQL pasó, pero no valida los callbacks de proveedor ni sustituye las pruebas integrales en cPanel. El harness de empaquetado sintético pasó; aún no existe un ZIP definitivo aprobado.

El instalador comprueba que la cuenta seleccionada para AdminCP ya exista en la base de cuentas SQL Server antes de asignarle el rol. Si no aparece, crea primero esa cuenta en el servidor del juego y vuelve al instalador; una cuenta futura no debe heredar acceso administrativo.


En instalaciones con dos bases SQL, el paso 3 prepara tanto WEBENGINE_PAYMENT_CREDIT_LEDGER como WEBENGINE_MERCADOPAGO_TRANSACTIONS en ambas. El callback de Mercado Pago escribe el historial en MuOnline; por eso el instalador comprueba tipos, longitudes, nulabilidad, identidad e índices únicos del historial en cada base antes de permitir continuar. Un esquema existente incompatible se informa para revisión y no se reemplaza.


## Origen público del sitio

En el paso final del instalador, indica el origen canónico HTTPS del sitio, por ejemplo `https://ejemplo.com`, sin ruta, credenciales ni parámetros. HTTP solo se permite para `localhost` o loopback durante desarrollo local. Este valor se guarda en la configuración privada y se usa para los enlaces de verificación de cuenta, cambios de correo/contraseña y recuperación. No depende del encabezado `Host` enviado por el visitante.
