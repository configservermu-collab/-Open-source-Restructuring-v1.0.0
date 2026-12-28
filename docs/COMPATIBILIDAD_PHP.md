# Compatibilidad PHP

**Estado:** validación estática realizada; la integración funcional en cPanel sigue pendiente.

## Versión y extensiones

La versión objetivo es PHP 8.6.x. El lint de esta rama se ejecutó con PHP 8.6.1 aislado. La CMS requiere PDO y al menos uno de `pdo_sqlsrv` o `pdo_dblib`, además de OpenSSL, cURL, GD, XML, SimpleXML, DOM, mbstring, iconv y JSON. El instalador comprueba las extensiones requeridas.

EasyApache 4 ofrece PHP 8.6, pero la versión y sus extensiones deben estar habilitadas para la cuenta en MultiPHP. Comprueba el SAPI web por separado: que el CLI encuentre PHP o cargue una extensión no demuestra que Apache o PHP-FPM del dominio la tengan habilitada.

## SQL Server en cPanel

Microsoft Drivers for PHP 5.14.0 admite PHP 8.4, 8.5 y 8.6 y requiere Microsoft ODBC Driver 17 o 18. El proveedor debe habilitar una compilación compatible con la versión, arquitectura y modo TS/NTS del PHP web. En un cliente Linux, esta versión del driver requiere SQL Server 2016 o posterior; confirma la versión de la instancia antes de elegir `pdo_sqlsrv`. `pdo_dblib` es otra opción si el proveedor la ofrece y la configura para la instancia.

El usuario cPanel no necesita consola para completar el asistente; sí necesita que el proveedor habilite el runtime, el driver PDO y las bibliotecas requeridas. La CMS también necesita que PHP pueda aplicar permisos privados mediante `chmod` y escribir en las rutas que el instalador valida. Consulta [Instalación en cPanel](INSTALACION_CPANEL.md) para permisos y pasos desde el Administrador de archivos.

## Autenticación integrada solo para QA local

La configuración QA local se selecciona únicamente cuando el proceso web recibe el flag explícito `WEBENGINE_QA_LOCAL_CONFIG=1` y la conexión entrante real procede de loopback. Si el flag está presente con otro valor o la solicitud no es loopback, el arranque falla cerrado y no carga `webengine.json` como alternativa. Windows Integrated Authentication requiere PDO_SQLSRV, credenciales vacías y una ruta de named pipe local, que puede estar en el campo de host o de puerto. Sin el flag, incluido cPanel, se usa exclusivamente `webengine.json` y permanece el flujo SQL convencional con usuario y contraseña. En la instalación QA, el botón de conexión integrada solo se muestra con ese selector, loopback, Windows y PDO_SQLSRV; reutiliza la configuración privada sin renderizar sus campos y guarda el resultado en el archivo QA seleccionado. El instalador convencional de cPanel mantiene los campos SQL de usuario y contraseña.

## Dependencias de Mercado Pago

`api/mercadopago/composer.lock` fija `mercadopago/dx-php` 3.17.0, compatible con PHP 8.2 o superior. El paquete de cliente debe conservar las dependencias incluidas; el empaquetador no ejecuta Composer al crear los ZIP.

## Evidencia local

- PHP 8.6.1 aislado ejecutó `-n -l` sobre 487 archivos PHP enumerados desde el árbol oficial, sin errores. Se excluyeron archivos de configuración/datos privados ignorados por Git, `vendor`, logs, caché y subidas; el lint no prueba extensiones ni comportamiento en SAPI web.
- Pasaron 28 fixtures PHP con `error_reporting=-1` y `display_errors=1`, sin fallos ni diagnósticos. Cubren instalador, rutas, sesión, CSRF, AdminCP, registro, recuperación, GiftCode y pagos. El fixture SQL de concurrencia también pasó por separado: 16 workers sintéticos por proveedor produjeron un solo crédito por transacción en tablas globales temporales QA, que se eliminaron al finalizar.
- El handler del paso 2 del instalador pasó con una base de datos simulada: validó la ruta QA, el token CSRF y el modo desactivado sin abrir PDO ni modificar SQL.
- `tools/test-package-release.ps1` pasó después de las últimas correcciones y actualizaciones documentales. Verificó ZIP temporales de instalación y actualización, dependencias, migraciones SQL, exclusiones y manifiestos SHA-256. El harness no genera ZIP finales de distribución.
- El runtime aislado conectó con SQL Server QA mediante Windows Integrated Authentication y una consulta de solo lectura `SELECT 1`; la configuración QA se selecciona solo por activación explícita de loopback. No se conectó a bases externas.
- El servidor HTTP QA respondió a GET: portada y login 200; la ruta de instalación redirigió al asistente; AdminCP redirigió al instalador; UserCP respondió 200 sin probar una sesión autenticada. El indicador privado consultado de forma acotada mostró que esa configuración local aún no marca la CMS como instalada. No se ejecutó el instalador ni se enviaron formularios.
- En WSL Ubuntu 22.04 con PHP 8.2 y `/tmp` nativo, pasaron los fixtures de permisos POSIX, TOTP, recuperación, secretos de Mercado Pago, proxy y lock de cron. Esto no sustituye validación en hosting cPanel.
- `composer validate --no-check-publish` y `composer check-platform-reqs --lock` pasaron con PHP 8.6.1 aislado. Composer mostró una deprecación interna del PHAR, no atribuida al CMS.

## Validación pendiente

Esta evidencia no certifica que la CMS funcione en producción. Siguen pendientes una instalación/actualización funcional en un entorno desechable autorizado, AdminCP y UserCP con una cuenta de prueba, comprobación de extensiones y permisos desde el SAPI web de cPanel, configuración real de cron y pruebas Sandbox de Mercado Pago y PayPal. También debe completarse la rotación de credenciales históricamente expuestas y revisarse el historial antes de distribuir o publicar.

## Referencias oficiales

- [PHP 8.6.1](https://www.php.net/news/2026-12-17-1/php-8-2-37-php-8-3-38-php-8-4-29-php-8-5-14-and-php-8-6-1-released)
- [EasyApache 4](https://docs.cpanel.net/ea4/basics/about-easyapache-4/)
- [Matriz de compatibilidad Microsoft SQLSRV/PDO_SQLSRV](https://learn.microsoft.com/en-us/sql/connect/php/microsoft-php-drivers-for-sql-server-support-matrix?view=sql-server-ver17)
- [Requisitos de Microsoft Drivers for PHP](https://learn.microsoft.com/en-us/sql/connect/php/system-requirements-for-the-php-sql-driver)
