# Plan de migración y estabilización

## Alcance y checkpoint

- Repositorio: `configservermu-collab/-Open-source-Restructuring-v1.0.0`, rama remota `main`.
- Commit inicial: `5bce155a14ca79146986750c3ede4e8c100715c1` (20-11-2026).
- Única ubicación oficial de desarrollo e integración: `D:\Webfullstack\workspace\Open-source-Restructuring-v1.0.0`.
- Rama local: `codex/php86-installer-security`. El repositorio es anidado e independiente; preservar el repositorio padre `D:\Webfullstack`.
- El árbol de trabajo contiene cambios locales y archivos sin seguimiento de esta migración y de trabajo coordinado. No implica que estén publicados ni que deban agregarse todos al mismo commit. No se ha hecho commit ni push.
- Las reglas del proyecto están en `AGENTS.md`. La documentación actual incluye el plan, compatibilidad PHP, instalación/actualización cPanel, seguridad, distribución e informe público de pruebas. Los archivos históricos `docs/ARCHITECTURE.md` y `docs/DEVELOPMENT.md` no están presentes en este checkout.
- Runtime de validación disponible: PHP 8.6.1 aislado. No se reinstalan PHP, XAMPP, Apache ni SQL Server desde este proyecto.

## Inventario inicial

- 1 173 archivos versionados; 581 archivos PHP, incluidos los dependientes de Composer; 294 archivos PHP de aplicación fuera de `vendor/`.
- Entrada pública: `index.php`; administración: `admincp/`; módulos y cuentas: `modules/`; lógica compartida: `includes/`.
- Instalador web: `install/index.php`, `loader.php` y pasos 1–5. Los 38 esquemas instalables están en `install/sql/`.
- Pagos: PayPal y Mercado Pago bajo `api/`; Mercado Pago incluye su SDK Composer y dependencias versionadas.
- Cron: `api/cron.php`, `admincp/modules/cronmanager.php` e implementaciones bajo `includes/cron/`.
- No se encontró una suite de pruebas propia fuera de `vendor/`.

## Observaciones estáticas iniciales

- El login de cuenta del juego llama a `session_regenerate_id()` al autenticar; el arranque compartido inicia sesión sin configurar explícitamente `Secure`, `HttpOnly` o `SameSite`. El AdminCP comprueba una sesión de cuenta y el nivel configurado para esa cuenta; no apareció una implementación MFA en el código PHP propio. Hay que comprobar plugins y flujos completos antes de fijar el cambio.
- `includes/webengine.php` valida el peer de proxies con rangos CIDR configurados en `includes/config/trusted_proxies.json`; sin archivo valido ignora CF-Connecting-IP y X-Forwarded-Proto. La detección HTTPS de la cookie ocurre antes de iniciar la sesión y aplica la misma confianza.
- El instalador ya genera token CSRF de sesión y protege los pasos POST; la auditoría debe verificar orden, bloqueo, escritura de configuración y acceso directo a cada paso.
- El árbol usa archivos PHP propios y plantillas; no se identificó un framework ni una suite de pruebas propia. La revisión sintáctica no sustituye pruebas de flujos y base de datos.
- El paso 1 calculaba `$hasIssues` pero permitía avanzar aunque faltaran PHP/extensiones/permisos; la selección de driver SQL Server aparecía como opcional.
- Los pasos 3 y 4 escribían en SQL Server al cargar GET. El paso 3 además aceptaba `?force=1` para borrar tablas sin CSRF. Las mutaciones se están moviendo a acciones POST protegidas; la recreación exige confirmación y nonce de un solo uso.
- La ruta antigua `api/mercadopago/mercadopago.php` no tiene callers en el árbol versionado fuera de sí misma. Su código inicial contenía un token literal con forma de credencial y un callback HTTP fijado a una dirección pública; no se contactó ese host ni el proveedor. El flujo vigente de donaciones usa `mconfig('access_token')` en la configuración privada del módulo.

## Evidencia del entorno

- La última versión oficial consultada es PHP 8.6.1, publicada el 17-12-2026. Apache Friends publica XAMPP para Windows con PHP 8.6.1; Microsoft documenta el controlador SQLSRV/PDO_SQLSRV 5.14.0 para PHP 8.6.
- El PHP CLI activo es 7.4.22 y carga `sqlsrv` y `pdo_sqlsrv`. No hay servicio Apache registrado. Hay instancias SQL Server locales, incluida `LINEAGE2` en ejecución; no se usarán para esta prueba porque no son una base aislada de la CMS.
- `php -l` pasó para los 294 archivos de aplicación con PHP 7.4.22. Esto comprueba sintaxis con ese intérprete y no demuestra compatibilidad con PHP 8.6 ni funcionamiento web.

## Fases y criterios de salida

1. **Auditoría del workspace:** mapear arquitectura, contratos de DB, dependencias, módulos, autenticación, pagos, cron, configuración y permisos. Registrar límites de validación y conservar evidencia del estado inicial.
2. **PHP 8.6 y entorno aislado:** preparar XAMPP 8.6.1 fuera de instalaciones existentes; habilitar los drivers SQL Server compatibles; crear y verificar una base de pruebas dedicada; validar el runtime web además del CLI.
3. **Instalador:** verificar requisitos, conexión, escritura mínima, configuración, creación de administrador, bloqueo de reinstalación y mensajes sin secretos; ajustar el SQL instalable junto con cualquier contrato de datos que cambie.
4. **Autenticación:** separar el acceso administrativo del login del juego sin romperlo; comprobar segundo factor existente, limitación de intentos, cookies/sesiónes, recuperación y auditoría.
5. **Seguridad:** revisar límites de entrada, consultas, salida HTML/JS, CSRF, autorización, archivos, exposición de configuración y pagos; validar idempotencia y condiciones de carrera con fixtures y datos exclusivamente de prueba.
6. **cPanel y permisos:** definir archivos públicos/privados, rutas escribibles, protección `.htaccess` y permisos mínimos que el instalador pueda verificar.
7. **Cron:** soportar configuración manual segura en cPanel cuando no haya una API autorizada; impedir solapamientos y duplicados y mostrar estado verificable.
8. **Modernización:** retirar o cambiar componentes solo tras comprobar referencias; conservar funcionalidades y SDK necesario para el paquete instalable.
9. **Pruebas:** instalación y actualización en DB aislada, flujos de cuenta y administración, módulos, pagos simulados, cron, permisos y seguridad de sesión. Registrar como pendientes las pruebas que requieran servicio, credenciales o navegador no disponibles.
10. **GitHub:** revisar diff y secretos antes de cada commit; no publicar ni hacer push hasta que las validaciones terminen.
11. **Distribución:** producir ZIP de instalación y actualización, changelog, guías, compatibilidad, pruebas, rollback y manifiestos SHA-256; comprobar el contenido de ambos ZIP.

## Estado al abrir el plan

La fase 1 está en progreso. Falta validar arquitectura y contratos en código, resolver un entorno web PHP 8.6 aislado y disponer de un SQL Server de pruebas independiente. No se instalaron dependencias ni se inició una instancia de base de datos. No hay cambios en producción.

## Progreso y pendientes de seguridad

- 27-12-2026: se retiró la lógica autónoma de la ruta antigua de Mercado Pago y ahora redirige al flujo configurado de donaciones. El formulario del AdminCP dejó de volver a imprimir el token, permite conservarlo al dejar el campo vacío y exige CSRF para guardar.
- El callback configurado en el AdminCP ahora debe usar HTTPS; el flujo activo se deshabilita con un mensaje claro si la URL guardada no cumple esa condición.
- El literal de credencial ya no está en el árbol de trabajo. El commit upstream público consultado sí lo contiene; además, durante la revisión una salida de diff mostró el texto eliminado en la conversación. Tratarlo como comprometido: el propietario debe revocarlo/rotarlo en Mercado Pago y coordinar una limpieza de historia con mantenedores antes de cualquier push. No se accedió a la cuenta ni se hizo push.
- La clasificación del callback antiguo es: URL de despliegue fija y pública, transmitida por HTTP; su legitimidad actual no se verificó porque no se hizo una solicitud de red. No quedan usos internos detectados y la ruta dirige al flujo activo.
- Pendientes funcionales: validar el redirect y la configuración del módulo con el token nuevo, completar el entorno XAMPP/PHP 8.6.1 y SQL Server aislado, y ejecutar las pruebas de instalación, pagos y regresión.

## Checkpoint de continuidad — 27-12-2026

- El checkout activo y aislado continúa en `D:\Webfullstack\tmp\Open-source-Restructuring-v1.0.0-upstream`, remoto `configservermu-collab/-Open-source-Restructuring-v1.0.0`, rama `codex/php86-installer-security`. La ruta `workspace/Open-source-Restructuring-v1.0.0` apunta a otro remoto (`Webengine-Coing`) y no se modificó.
- El PHP existente en `C:\xampp\php\php.exe` informa versión 8.6.1. Sin instalar ni cambiar servicios, `php -n -l` pasó en los 294 archivos PHP de aplicación, excluyendo `vendor/`, configuración, logs y caché. Es evidencia sintáctica, no funcional.
- El lint ampliado de PHP 8.6.1 pasó en 843 archivos PHP combinando el índice Git y archivos nuevos del worktree, con vendor incluido y excluyendo configuración, logs y caché. No ejecuta dependencias ni valida APIs/extensiones en el SAPI web.
- Una solicitud HTTP `HEAD` a `127.0.0.1:8086/` respondió 200 desde Apache 2.4.72 con PHP 8.6.1. Solo confirma que el servicio local responde; no demuestra instalación, conectividad SQL, rutas del CMS ni comportamiento funcional.
- Continúan en el worktree las correcciones de autenticación AdminCP, CSRF en AJAX e instalador, secretos de Mercado Pago, validación de callbacks, ledger idempotente y migración SQL. Los archivos privados no se inspeccionaron. La guía de cPanel y la guía de actualización siguen marcadas como preliminares.
- El almacenamiento privado de autenticación y Mercado Pago aplica permisos antes de escribir los temporales y sustituye los archivos atómicamente. No se ejecutaron esos flujos en el servidor porque el objetivo de ejecución aislada y SQL de prueba no está disponible en este checkout.
- El ejecutor de cron y el endpoint tokenizado comparten un lock privado; los archivos de tarea se validan dentro de `includes/cron/`. El AdminCP protege cambios con POST+CSRF, envía la clave en POST para la acción manual y muestra estado, última/próxima ejecución y error genérico. La clave ahora se trata como contraseña en Settings; las claves nuevas se restringen a caracteres seguros para el comando shell cPanel, manteniendo las existentes hasta que se roten. La guía incluye el comando desde Cron Jobs; falta validarlo en una cuenta cPanel real.
- La expresión para claves nuevas pasó 7 casos de límite/charset; `php -n -l` pasó en `admincp/modules/website_settings.php` y `api/cron.php`. La guía cPanel ahora prioriza su interfaz Cron Jobs con encabezado Bearer y deja el servicio externo como alternativa.
- Pendientes de publicación: revisar fuera de este flujo el contenido potencialmente privado de `includes/config/webengine.json`, retirar cualquier dato sensible del índice/historial y confirmar rotación de credenciales Mercado Pago expuestas. No hacer push ni generar ZIP distribuible hasta resolverlos.
- Pendientes técnicos: probar instalación/actualización y SQL Server aislado, completar AdminCP/UserCP y pagos simulados, validar cron y permisos en un hosting de prueba, completar compatibilidad/regresión y producir ZIPs, informes y manifiestos SHA-256. El GOAL permanece activo.

## Seguimiento — 27-12-2026

- El paso 2 del instalador ya valida tipos y límites de host, puerto, usuario, bases, driver y algoritmo; escapa valores al devolverlos al formulario y no vuelve a imprimir ni conserva en sesión la contraseña cuando falla la conexión.
- El loader valida `HTTP_HOST` y rechaza componentes adicionales antes de crear URLs del instalador; queda pendiente la comprobación HTTP real del instalador en Apache/cPanel.
- “Reiniciar instalación” ahora exige POST y CSRF antes de destruir la sesión. La protección real de `.htaccess` todavía necesita una petición HTTP desde el runtime desplegado; la guía de cPanel también necesita concretar la configuración inicial del cron y su validación.
- El paso 1 ya no crea archivos al renderizar un GET: valida rutas relativas y materializa archivos faltantes después del POST con CSRF, aplicando `0600` y verificándolo en Unix. Las carpetas que falten siguen bloqueando el avance para que el operador las prepare de forma verificable.
- En esta iteración, `php -n -l` pasó para los pasos 1–2 y el loader; comprobaciones aisladas pasaron 7 casos de `HTTP_HOST` y 7 casos de rutas de escritura. `git diff --check` pasó; persisten avisos de conversión LF/CRLF en varios archivos. No hubo prueba HTTP del instalador ni prueba funcional de SQL.
- PayPal valida el IPN reenviando el cuerpo original, limita su tamaño y fija timeouts. Errores de red o respuestas inesperadas devuelven 503 para permitir reintentos; falta comprobar este flujo en Sandbox.
- El `php.ini` normal de `C:\xampp\php\php.exe` emitió errores por extensiones/rutas ausentes al arrancar CLI. `php -n -l` pasó en el sweep completo de **868 archivos PHP** (con vendor; sin configuración privada, logs ni caché). El estado del `php.ini` quedó registrado para infraestructura; no se modificó `C:\xampp`.
- No se ejecutó el validador Python del repositorio porque `python` no está disponible en esta sesión. La validación actual incluye lint PHP completo, pruebas aisladas de host/rutas/clave, `git diff --check` y revisiones estáticas; no demuestra instalación, SQL, pagos ni cron en runtime.
- Revisión de pagos: el índice único histórico de Mercado Pago se migra solo si no hay IDs repetidos. El ledger evita doble crédito; PayPal todavía registra el movimiento histórico después de acreditar y requiere validar fallo/reintento en una base de prueba.
- El esquema nuevo ya tiene índice único por `id_compra`. La migración AdminCP ahora comprueba si la tabla existente ya tiene un índice único equivalente; si no, busca duplicados antes de crearlo y conserva los datos cuando requiere revisión manual. Falta validar las consultas de catálogo e índice en SQL Server de pruebas.
- `registerPayDb()` ahora devuelve el resultado del insert y el callback de Mercado Pago actualiza la fila si detecta que otra solicitud la insertó durante la carrera. Fallo de lectura/actualización devuelve 503 para reintento; falta una prueba de concurrencia real.

## Seguimiento — 28-12-2026

- La migración de pagos reconoce un índice único equivalente aunque tenga otro nombre, verifica que esté habilitado y no filtrado, y no intenta crear el índice si detecta IDs históricos duplicados. El módulo PHP pasó lint; faltan la ejecución de catálogo/DDL y pruebas de duplicados sobre SQL Server dedicado.
- El callback de Mercado Pago ahora distingue el éxito real del `INSERT`; si pierde una carrera, actualiza la fila existente antes de continuar con el ledger. Los archivos editados pasaron lint; la atomicidad y el reintento aún requieren prueba de integración.

- AdminCP: el limitador reserva cada intento bajo bloqueo por IP y cuenta antes de validar credenciales; `admincp/auth.php` y la clase de autenticación pasan lint. Falta prueba de concurrencia en aislamiento. La IP efectiva sigue dependiendo de la confianza del proxy que configura el hosting.
- Continuación 28-12-2026: se reparó el flujo de traducción de guías, que apuntaba a un archivo de configuración inexistente y a un endpoint AJAX ausente. Las pantallas ahora usan WebEngine y exigen autorización AdminCP/MFA; el endpoint valida POST, CSRF, ID, idioma y límites. PHP 8.6.1 `-n -l` pasó en los cuatro archivos afectados. El GET a `/README.md` en 8086 identifica una CMS WebEngine, pero el README servido difiere del worktree, por lo que ese runtime no queda asociado a esta rama.

## Seguimiento de seguridad — 28-12-2026

- El secreto de reCAPTCHA del XML versionado se retiró sin reproducirlo; la nueva clave se guarda en JSON privado y el AdminCP no vuelve a imprimirla. El propietario debe rotar la clave anterior.
- El SQL de instalación de FLA ya no incluye filas de usuario/IP. El artefacto ZIP de revisión local señalado contiene esas filas y queda fuera de cualquier distribución; no se modificó ni se inspeccionó su contenido.
- La recuperación ahora usa token aleatorio de un solo uso, caduca en 30 minutos, se limita por IP/correo y cambia la contraseña mediante POST con CSRF. Falta validación funcional con correo y SQL Server aislado.
- La migración de recuperación, la rotación real del secreto, el flujo de registro y la compatibilidad cPanel siguen pendientes de prueba funcional autorizada.
- Login: los formularios normal y lateral, cambio de correo y cierre de sesión usan POST con CSRF. Cuentas inexistentes tambien cuentan por IP y los errores de consulta del limitador cierran el acceso. La carrera de solicitudes FLA y los encabezados de proxy siguen pendientes de prueba/configuracion.

- Revalidacion final de seguridad: registro/recovery y flujos CSRF pasaron lint; stores privados pasaron harness sintetico; el empaquetador rechazo configuracion secreta sintetica y genero dos paquetes de fixture con hashes. No publicar: faltan rotaciones del propietario, SQL funcional y correspondencia del runtime 8086.


## Seguimiento de autenticación — 28-12-2026

- El registro de fallos por IP ahora obtiene un sp_getapplock transaccional de SQL Server antes de leer e insertar/actualizar, para evitar incrementos perdidos y filas duplicadas en la ruta concurrente. La falla al reservar el lock o consultar/actualizar la tabla corta el registro en modo seguro. php -n -l pasó en includes/classes/class.login.php; el fixture sintético del empaquetador y git diff --check pasaron. No se ejecutó SQL Server de prueba; la concurrencia y compatibilidad del driver quedan pendientes de integración.

- El callback Mercado Pago ahora exige data.id en la URL y verifica la firma con ese valor, tras confirmar que coincide con el ID del cuerpo. Esto sigue el contrato documentado por Mercado Pago; lint pasó en el callback y la clase de firma. La prueba sintética usa una firma HMAC local y no llama a la API ni modifica pagos.

## Seguimiento de proxy y sesión - 28-12-2026

- Se anadio `includes/classes/class.proxytrust.php` y una plantilla vacia `includes/config/trusted_proxies.json.example`. El operador puede copiarla y editarla con el Administrador de archivos. Solo se usa CF-Connecting-IP/X-Forwarded-Proto si REMOTE_ADDR coincide con la lista CIDR privada. Sin SQL ni proxy configurado, el origen directo conserva su IP y HTTPS observado por PHP.
- Se anadieron pruebas sinteticas de rangos IPv4/IPv6 y rechazo/aceptacion de encabezados por peer. Falta validar configuracion real de proxy y despliegue cPanel.

- El loader rechaza JSON vacio, malformado o sin el marcador booleano de instalacion; permite false y bloquea true. install/install_step_2.php valida que el campo de password SQL exista como texto. El test sintetico del estado del instalador cubre seis casos y paso en PHP 8.6.1.

## Continuidad - 28-12-2026 01:18 UTC

- Checkout de trabajo: rama `codex/php86-installer-security`, HEAD `769cde3`, worktree con cambios locales no publicados. No cambiar `workspace/Open-source-Restructuring-v1.0.0`, no stage/commit/push y no tocar C:\xampp.
- Instalador: `install/install_step_5.php` verifica que la cuenta elegida para AdminCP exista en la base de cuentas y guarda el nombre canonico del registro. PHP 8.6.1 `-n -l` paso. Falta ejecutar la consulta en SQL Server aislado.
- PayPal: `api/paypal.php` usa `parent_txn_id` para reversos y responde 503 si la auditoria del pago no persiste. `includes/classes/class.common.php` reconoce reintentos solo cuando cuenta, centavos, correo e item coinciden; valida anchos existentes de 50/200/50. PHP 8.6.1 `-n -l` paso en ambos y en `tools/test-paypal-reversal-correlation.php`. El fixture ampliado no se ejecuto en esta sesión; requiere un sandbox de ejecucion aislado.
- Documentacion actualizada en `docs/INFORME_PRUEBAS.md` y `docs/INSTALACION_CPANEL.md`. `git diff --check` paso; quedan avisos de normalizacion LF/CRLF en archivos previos.
- Siguiente: validar el instalador y los callbacks con SQL Server/PHP del entorno de infraestructura cuando su runtime 8086 tenga document root y TLS confirmados; luego completar regresion en navegador, pagos Sandbox y empaquetado con plantillas revisadas. No generar ZIP final ni publicar antes de cerrar gates de credenciales y pruebas.
- Empaquetador: `tools/package-release.ps1` valida ahora componentes de rutas en el checkout y la copia externa de configuración y rechaza enlaces/junctions antes de leer o copiar. El parser PowerShell no reporta errores. El fixture de empaquetado no se ejecutó por falta de sandbox de archivos aislado.- La prueba de empaquetado ahora prepara un junction sintético y espera que se rechace. En esta sesión solo pasaron los parsers de PowerShell; el fixture no se ejecutó porque no hay sandbox de escritura aislado.- SQL de GiftCode: se quitaron datos precargados de `install/sql/WEBENGINE_GIFT_CODE.sql`, se conserva el esquema y el fixture de distribucion ahora exige tabla vacia. No se ejecutaron scripts SQL.
## Continuidad - 28-12-2026 01:45 UTC

- Revisión de seguridad de SQL de instalación: inventario de destinos de inserciones realizado sin mostrar filas. Se retiraron semillas de `WEBENGINE_CREDITS_LOGS`, `WEBENGINE_GIFT_CODE` y `WEBENGINE_GIFT_CODE_LOGS`; `WEBENGINE_FLA` ya se había saneado. Las cuatro tablas deben instalarse vacías. Se conservaron DDL y datos de referencia ajenos a historiales/códigos.
- `tools/test-package-release.ps1` ahora comprueba ambos ZIP contra inserciones iniciales en esas cuatro tablas. PHP/SQL no se ejecutó; PowerShell parser pasó y las comprobaciones booleanas de los archivos fuente confirmaron ausencia de semillas en créditos y GiftCode.
- Sigue pendiente ejecutar el fixture completo en sandbox aislado, integración SQL Server/cPanel y resolver la configuración privada versionada antes de distribuir.

## Continuidad - 28-12-2026

- La ruta `api/mercadopago/mercadopago.php` está clasificada en `SECURITY.md` como endpoint público legítimo de compatibilidad que responde 302 hacia `/donation/mercadopago/`; la ruta no contiene credenciales ni difiere de HEAD.
- Con PHP 8.6.1 aislado y `-n` pasaron los fixtures de firma HMAC, migración de secretos sintéticos, preferencia Mercado Pago con cliente HTTP mock y correlación/idempotencia de reversos PayPal. El fixture `tools/test-package-release.ps1` pasó y limpió su salida temporal; verificó ZIPs sintéticos y sus hashes. No valida plantillas reales ni produce ZIPs finales.
- Se detuvieron los intentos adicionales de instalación de XAMPP/PHP. Durante la preparación se registró una modificación accidental en `C:\xampp`; desde entonces no se hicieron cambios globales. La verificación de impacto y la recuperación quedan delegadas al chat de infraestructura. Este chat no tiene un canal directo para notificarlo; el impacto no debe considerarse verificado hasta recibir evidencia de ese entorno.
- Siguiente paso: mantener los gates abiertos hasta disponer de runtime/SQL Server de prueba asociado al checkout, pruebas de instalación, navegador y pagos Sandbox, plantillas de distribución revisadas y rotación de credenciales históricamente expuestas por su propietario. No publicar ni generar ZIP final antes de esos gates.
- Después de este checkpoint pasaron, con lint y ejecución en PHP 8.6.1 aislado (`-n`), los fixtures de AdminCP TOTP, selección de créditos, estado del instalador, contención de plugins, proxy trust, enlaces de contacto y propiedades WebShop. Son pruebas unitarias/sintéticas; el test TOTP omitió la variante POSIX en Windows y no sustituyen integración SQL, navegador o servidor.
- También pasó `tools/test-session-cookie-policy.php`: la política de sesión sintética marca Secure bajo HTTPS, conserva HttpOnly/SameSite=Lax y destruye la sesión CLI. La entrega efectiva de cookies en navegador y la configuración real del proxy siguen pendientes.
- El paso 1 del instalador ahora rechaza rutas de escritura cuyo `realpath()` salga de `includes/`, y comprueba de nuevo archivos pendientes antes de crearlos. El fixture pasó para rutas internas/externas y un harness PowerShell creó un junction temporal que PHP rechazó. La validación POSIX en Linux/cPanel queda pendiente. La prueba sintética completa de distribución pasó después de añadir una aserción para exigir la clase en ambos ZIP.
- El barrido sintáctico actual pasó en 643 archivos PHP (317 de aplicación y 326 de vendor), incluyendo `ajax/`, `guides/` y archivos PHP de la raíz. Se excluyeron configuración privada, caché, logs y subidas.
- Mercado Pago: la vista ya no crea preferencias durante GET. El checkout requiere POST+CSRF y el servidor revalida el índice contra el catálogo; se rechazan packs sin destino acreditable y moneda vacía. El builder comprueba que `external_reference` coincida con créditos e ID del destino. El fixture SDK mock y el lint incremental pasaron; no se llamó al proveedor ni a SQL Server.
- Ledger: `tools/test-credit-ledger-once.php` pasó con base fixture en memoria para acreditación única y rollback ante duplicado SQL Server 2627. No valida la constraint, PDO_SQLSRV ni carreras concurrentes reales; la integración sigue pendiente.

## Continuidad - 28-12-2026

- El ledger de donaciones ahora confirma la tupla proveedor/transacción/configuración/cuenta/importe al reconocer una clave duplicada. El fixture sintético pasó para acreditación única, reintento correlacionado, duplicado incoherente rechazado y fallos de `INSERT`/`UPDATE` con rollback. La consulta y la constraint siguen pendientes de integración SQL Server aislada.
## Continuidad - 28-12-2026

- El paso 1 ya no crea un archivo de prueba al renderizar GET. La verificación de escritura privada `0600` se realiza tras el CSRF del POST; el fixture aislado pasó y el harness Windows rechazó el junction externo. Falta validar el modo POSIX en Linux/cPanel y el flujo HTTP del instalador.
## Continuidad - 28-12-2026

- El acceso AdminCP ahora exige guardar `setup_success`/`login_success` antes de marcar la sesión administrativa como verificada. El logger comprueba archivo regular, identidad del descriptor y modo privado POSIX. El fixture TOTP/log pasó; Windows omitió los checks POSIX y de symlink. Integración de sesión y almacenamiento en cPanel pendientes.
## Continuidad - 28-12-2026

- El instalador identifica `pdo_dblib` y `pdo_sqlsrv` por separado y bloquea la conexión si el driver escogido no está cargado en el PHP web. Las etiquetas ya no clasifican SQLSRV como exclusivo de Windows; la guía cPanel aclara que el proveedor debe ofrecer el módulo y ODBC compatibles.
## Continuidad - 28-12-2026

- Las escrituras de configuración AdminCP y Mercado Pago comprueban ahora el modo privado POSIX efectivo; el paso 5 del instalador valida `0600` antes de activar la configuración. Los fixtures sintéticos pasaron, pero los bits POSIX requieren verificación en Linux/cPanel.
## Continuidad - 28-12-2026

- El ledger de pagos se verifica ahora en cada base distinta del instalador, alineado con la base elegida por `CreditSystem` para el saldo. Pasó lint y análisis estático; el fixture ampliado y SQL Server no se ejecutaron por falta de sandbox OS aislado y entorno SQL de prueba.
## Continuidad - 28-12-2026

- El paso 3 del instalador resuelve los scripts SQL desde `install/` mediante `__DIR__`, independiente del directorio de trabajo de Apache/PHP-FPM; verifica que sean archivos legibles antes de abrirlos. `php -n -l` pasó. La instalación SQL y el flujo HTTP siguen pendientes de entorno aislado.

## Continuidad - 28-12-2026

- Barrido actual con PHP 8.6.1 aislado (php -n -l): 330 archivos PHP presentes enumerados desde Git, cero errores de sintaxis. Se excluyeron configuración privada, logs, cachés y subidas. No fue una prueba funcional; el puerto 8086 no tenía listener durante la comprobación.

## Continuidad - 28-12-2026

- El webhook de Mercado Pago ahora limita el procesamiento a POST antes de cargar WebEngine. El fixture estático exige la guarda; lint de callback y fixture pasó, pero no se ejecutó. La integración síncrona debe medirse en Sandbox/SQL Server respecto del plazo oficial de 22 segundos y los reintentos.

## Continuidad - 28-12-2026

- Revisión estática del autoload de Mercado Pago: la raíz PSR-4 del SDK existe, están presentes `PreferenceClient` y sus dependencias directas, y 344 imports internos revisados en 253 archivos PHP no apuntan a archivos ausentes. No se cargó ni ejecutó el SDK; este resultado no sustituye una creación de preferencia en Sandbox.
- `php -n -l` pasó en `install/install_step_1.php`, la vista de donación, el webhook, el builder, la clase de acceso a datos y `PreferenceClient.php`. Es validación sintáctica puntual; no se ejecutó el SDK ni se contactó Mercado Pago.
- El estado actual conserva modificaciones y eliminaciones previas amplias, sobre todo dentro de `vendor/`; no se restauraron ni reinterpretaron. La ruta pública antigua de Mercado Pago continúa documentada como redirect de compatibilidad.

## Continuidad - 28-12-2026

- Revisión estática de autenticación: logout requiere POST+CSRF; login de juego regenera el ID de sesión; la política de cookies configura HttpOnly/SameSite y marca Secure según HTTPS directo o proxy confiable. AdminCP usa credencial separada, TOTP, límite de intentos y expiración por inactividad. `php -n -l` pasó en ocho archivos relacionados. La entrega de cookies, login/logout y MFA aún necesitan prueba HTTP en entorno aislado.

## Continuidad - 28-12-2026

- `CreditSystem::addCreditsOnce()` ahora normaliza a string una copia de identificadores enteros nativos antes de usarlos en el ledger y el saldo. Antes, el guard `is_string()` rechazaba ese tipo y un callback de pago podía devolver error aunque la cuenta fuera valida. El fixture `tools/test-credit-ledger-once.php` agrega acreditación y reintento con ID entero `42`; PHP 8.6.1 `-n -l` pasó en la clase y el fixture. No se ejecutó el fixture ni SQL Server; la cobertura funcional aún requiere sandbox aislado.

## Continuidad - 28-12-2026

- El paso 5 del instalador ahora requiere que el log `setup_success` se escriba antes de activar la configuración final; si falla, limpia el temporal y no marca el CMS como instalado. Si la activación falla tras ese log, elimina el usuario AdminCP temporal e intenta registrar `setup_failure`. `tools/test-installer-state.php` incorpora una aserción estática del orden. PHP 8.6.1 `-n -l` pasó en paso 5 y fixture; el fixture no se ejecutó.

## Continuidad - 28-12-2026

- Se tradujeron al español la bienvenida, las etiquetas de pasos, el botón de conexión, la compatibilidad de archivos y los nombres/descripciones de tareas cron para instalaciones nuevas. `php -n -l` pasó en los cuatro archivos PHP editados, UTF-8 estricto confirmó archivos sin BOM y la búsqueda dirigida no encontró las etiquetas inglesas detectadas inicialmente. No se ejecutó el instalador.

## Continuidad - 28-12-2026

- El botón de inicio dejó de avanzar el asistente mediante GET; ahora usa POST con el token CSRF de sesión y solo incrementa el paso después de validarlo. `tools/test-installer-state.php` cubre el orden y rechaza la antigua acción GET. Lint y UTF-8 estricto pasaron en introducción y fixture; el flujo web sigue pendiente.

## Continuidad - 28-12-2026

- Revalidación del checkout actual con PHP 8.6.1 aislado y `-n -l`: 330 archivos PHP enumerados por `rg`, cero errores de sintaxis. No se leyeron configuraciones privadas ni se ejecutaron fixtures o entrypoints.
- El listener `127.0.0.1:8086` está activo y anuncia Apache 2.4.72 con PHP 8.6.1; un `HEAD /` respondió 200. Su `DocumentRoot` es `artifacts/opensource-cms-local/site`, una copia distinta: el helper `class.publicorigin.php`, `includes/webengine.php`, `install/install_step_5.php` y la ruta antigua de Mercado Pago no coinciden con este checkout. No se sobrescribió ni se usó esa copia como prueba de la rama.
- El código actual clasifica `api/mercadopago/mercadopago.php` como endpoint público de compatibilidad que redirige con 302 al flujo de donación; no contiene credenciales en su estado actual. La rotación de valores que aparecieron en historial público sigue a cargo del propietario antes de publicar.
- Se creó `AGENTS.md` en la raíz del checkout con continuidad segura, externalización de secretos y prohibición de cambios globales. La verificación funcional de instalador, autenticación, SQL Server, pagos, cPanel y ZIP sigue pendiente; no hubo acceso directo al chat de infraestructura.

## Continuidad - 28-12-2026

- El empaquetador ahora excluye el `AGENTS.md` interno de los ZIP de instalación y actualización; el fixture exige su ausencia en ambos. El parser PowerShell y las comprobaciones estáticas del filtro/gate pasaron. No se ejecutó el fixture, no se generaron ZIP y no se otorgó aprobación de release.

## Continuidad - 28-12-2026

- El flujo formal `security-audit` inició `run-2` fuera del checkout. El run terminó `incomplete`: los validadores obligatorios de ledger y hallazgos rechazaron lectura segura porque Node 22.22.0 en Windows no expone `O_NOFOLLOW`/`O_NONBLOCK`; en WSL hay Python, no Node. No se instaló software ni se ejecutó código objetivo. Los 16 work units quedan `deferred`; `findings.json` vacío no significa auditoría limpia. Evidencia y plan de reanudación: `C:\Users\bruno\security-audit-skill\open-source-restructuring-v1.0.0\run-2`.

## Continuidad - 28-12-2026

- Se resolvió parcialmente la barrera de validación del run-2 sin debilitar el CLI: WSL Python abrió `coverage-ledger.json`, `findings.json` y el schema como archivos regulares de enlace único con `O_NOFOLLOW`/`O_NONBLOCK`; el Node de Windows recibió bytes limitados por stdin y ejecutó las funciones puras exportadas. El ledger pasó con 16 unidades y el schema pasó para 0 hallazgos. Las rutas iniciales de directorio y el orden lexicográfico del ledger heredado se corrigieron antes de validar.
- El run-2 sigue `incomplete`, ahora por falta de un pase de hunting: las 16 unidades siguen diferidas. La validación estructural no es cobertura de seguridad ni una auditoría limpia.


## Continuidad - 28-12-2026

- Se añadió validación CSRF a las nueve mutaciones UserCP y token oculto en sus formularios. GiftCode verifica que el personaje seleccionado pertenezca a la cuenta de sesión; se retiró la activación de display_errors del módulo público.
- PHP 8.6.1 aislado con -n -l pasó en los diez archivos PHP modificados. Una comprobación estática dirigida confirmó los pares token/formulario y la comprobación de pertenencia. No se ejecutaron requests, SQL ni pruebas con datos reales; el sandbox OS requerido para pruebas integradas no está disponible.

## Continuidad - 28-12-2026

- Se corrigió el matcher del fixture tools/test-paypal-reversal-correlation.php: esperaba corchetes en nombres de columna que la consulta real no emite. No se modificó la lógica de producción de PayPal. Ocho fixtures sintéticos de instalación, driver SQL, sesión, firma webhook, preferencia Mercado Pago con mock, correlación PayPal, ledger y TOTP/AdminCP pasaron en PHP 8.6.1 aislado con -n. La comprobación de symlink del logger se omitió por permisos de Windows; no hubo llamadas externas ni acceso a SQL Server.

- En la misma tanda pasaron once fixtures adicionales: WebShop, origen y enlaces públicos, confianza de proxy, contención de plugins, recuperación, migración de secreto MP sintético, lock de cron cPanel, selección de créditos, guards AJAX AdminCP y contención del instalador. En Windows se omitieron comprobaciones de symlink donde el sistema no permitió crearlos. Total: 20 fixtures sintéticos pasaron, incluido tools/test-usercp-csrf.php; esto no acredita integración SQL, navegador, cPanel Linux ni pruebas de pago con proveedores.

- El harness tools/test-package-release.ps1 detectó aserciones de instalador colocadas por error en el bucle que también inspecciona el ZIP de actualización, y una plantilla sintética sin website_origin. Se acotaron los checks de instalador al ZIP de instalación y se dio al fixture un origen ficticio https://example.test; el empaquetador de producción no cambió. El harness completo pasó: verificó los dos ZIP sintéticos, manifiestos SHA-256, dependencias, exclusiones y gates de configuración; limpió su directorio temporal. No se generaron ZIP finales ni se aprobaron gates de distribución.

## Continuidad - 28-12-2026

- El formulario público de contacto ahora exige CSRF y limita a cinco envíos por IP en una hora. `PasswordRecoveryStore` guarda solo el hash de IP y marcas de tiempo bajo su lock privado, en un namespace separado del límite de recuperación y con tope de 5000 claves. El fixture `tools/test-password-recovery-store.php` y el harness sintético de empaquetado pasaron con PHP 8.6.1 aislado/PowerShell; no se envió correo ni se probó MTA/cPanel Linux.

## Continuidad - 28-12-2026

- El débito de créditos ahora condiciona el UPDATE a que el saldo actual cubra el importe y eleva error si no actualiza la fila. addCredits conserva la creación de fila y suma en SQL de forma aritmética para no perder incrementos simultáneos. BuyZen limita el Zen dentro de su UPDATE, comprueba el resultado y devuelve créditos cuando el driver confirma que la fila no se pudo actualizar; ante un resultado ambiguo, pide verificar el personaje antes de reintentar. El fixture de ledger cubre estas guardas y pasó con PHP 8.6.1 aislado. No se ejecutó SQL Server ni concurrencia real.

## Continuidad - 28-12-2026

- La ruta de configuración runtime `includes/config/webengine.json` se retiró exactamente del índice Git; la copia local se conserva y su contenido no se leyó. `.gitignore` ya cubría la ruta. El empaquetador ahora falla si reaparece en el índice. El harness sintético pasó y comprobó los paquetes limpios. La historia remota y la posible rotación de credenciales siguen pendientes; no hubo commit, push ni reescritura de historial.

## Continuidad - 28-12-2026

- El cron heredado bajo includes/cron/ ahora rechaza SAPI web antes de cargar WebEngine; queda reservado a CLI/phpdbg local. El endpoint público api/cron.php mantiene su autenticación Bearer/POST. El harness de distribución verifica que la guarda preceda la carga en ambos ZIP sintéticos. PHP 8.6.1 aislado pasó lint; no se ejecutó cron ni se probó HTTP.

- Barrido sintáctico completo del estado actual con PHP 8.6.1 aislado: 331 archivos PHP, cero errores. Se excluyeron `includes/config/`, logs, subidas y caché; el barrido no ejecuta la aplicación ni sustituye pruebas de integración.


## Continuidad - 28-12-2026

- En esta reanudación pasaron los 20 fixtures PHP `tools/test-*.php` con PHP 8.6.1 aislado (`-n`): instalador, AdminCP/UserCP, pagos sintéticos, ledger, almacenamiento, proxy, sesión y WebShop. Los fixtures que requieren enlaces simbólicos o permisos POSIX omitieron esos casos por las capacidades del sistema Windows. El test de empaquetado también pasó con ZIP temporales sintéticos; no se ejecutaron SQL Server, el instalador, callbacks ni ZIP final.

- La sonda de solo lectura `HEAD /` en `127.0.0.1:8086` respondió HTTP 200 e identificó Apache 2.4.72/PHP 8.6.1; no confirma que ese document root corresponda a esta rama. El validador del workspace `scripts/agent_validate.py` no está presente y tampoco hay `python`/`py` disponible; no se instalaron dependencias.

- Barrido estático dirigido de APIs PHP eliminadas: no aparecieron usos activos en código propio; `get_magic_quotes_gpc()` permanece tras una comprobación `function_exists()` en la biblioteca PayPal heredada. Esto no sustituye pruebas de integración.

- El harness `tools/test-installer-path-containment.ps1 -PhpExecutable <PHP 8.6.1 aislado>` rechazó tanto un destino externo como un junction sintético que salía de `includes/`.

- Revisión documental cPanel con fuentes oficiales actuales: EasyApache 4 ofrece PHP 8.6; Microsoft Drivers 5.14.0 admite PHP 8.6, necesita ODBC 17/18 y en cliente Linux requiere SQL Server 2016 o posterior. `docs/INSTALACION_CPANEL.md` ahora distingue requisitos del CMS y del driver, y advierte que validar CLI no demuestra carga de extensiones en el SAPI web. Fuentes: [cPanel EasyApache 4](https://docs.cpanel.net/ea4/basics/about-easyapache-4/), [matriz Microsoft](https://learn.microsoft.com/en-us/sql/connect/php/microsoft-php-drivers-for-sql-server-support-matrix?view=sql-server-ver17) y [requisitos del driver](https://learn.microsoft.com/en-us/sql/connect/php/system-requirements-for-the-php-sql-driver).

- Después de actualizar la guía cPanel con los requisitos PHP/ODBC, se repitió `tools/test-package-release.ps1`: exit code 0; los ZIP fueron temporales y sintéticos y el harness aprobó sus hashes, dependencias, SQL, exclusiones y gates de secretos.

- PayPal IPN ahora rechaza solicitudes que no sean POST con 405 y `Allow: POST`, y limita el cuerpo a 64 KiB con respuesta 413, todo antes del bootstrap de WebEngine y de la petición de verificación a PayPal. `tools/test-paypal-reversal-correlation.php` comprueba ese orden y los errores SQL reintentables. Lint PHP 8.6.1 aislado y fixture sintético pasaron; no se ejecutó el callback ni se llamó a PayPal.

- Después de endurecer PayPal IPN, se repitió `tools/test-package-release.ps1`: exit code 0; el harness aprobó los ZIP temporales, hashes, dependencias, SQL y gates de exclusión/secreto. No se generaron ZIP finales.

- El harness de distribución se repitió tras actualizar el fixture PayPal y `SECURITY.md`: exit code 0; aprobó ZIP temporales, hashes, dependencias, SQL y gates de exclusión/secreto. No se crearon artefactos finales.

- El webhook de Mercado Pago también lee y limita el cuerpo a 64 KiB antes de incluir su clase de acceso a datos, que carga WebEngine. El fixture `tools/test-webhook-signature.php` comprueba método, tamaño y orden; lint y fixture pasan en PHP 8.6.1 aislado. No se llamó a Mercado Pago ni a SQL Server.

- Después de adelantar el límite de cuerpo del webhook de Mercado Pago, `tools/test-package-release.ps1` volvió a pasar (exit code 0) con ZIP temporales y sus checks de hashes, dependencias, SQL y gates de exclusión/secreto.

- El empaquetador ahora rechaza una carpeta de salida igual o anidada dentro de la copia de configuración revisada. `tools/test-package-release.ps1` cubre ese solapamiento y volvió a pasar con ZIP temporales, hashes, dependencias, SQL y gates de exclusión/secreto.

- Seguridad de transporte: los bootstraps principal y AJAX redirigen GET/HEAD al origen HTTPS canonico y rechazan otros metodos antes de iniciar la sesion; localhost/loopback HTTP continua disponible. La deteccion admite TLS directo y proxies configurados como confiables. Pasaron lint PHP 8.6.1 aislado, fixtures de origen, proxy y sesion, y el empaquetador sintetico. Falta validar el comportamiento HTTP con un SAPI/cPanel autorizado.

- Revalidacion tras las guardas HTTPS: PHP 8.6.1 aislado analizo 325 archivos sin errores y pasaron los 20 fixtures sinteticos; tambien paso el harness de distribucion con ZIP temporales despues de actualizar README/CHANGELOG. El README limita el requisito a PHP 8.6.x, evita enlazar el informe preliminar excluido y advierte que las credenciales presentes en el historial publico requieren revocacion/rotacion y revision de historial. No hubo HTTP funcional, SQL Server, cPanel ni pagos Sandbox.

- Se sustituyo el informe preliminar interno por un informe publico de alcance limitado, sin rutas ni puertos locales. El empaquetador lo incluye ahora en ambos ZIP y su harness sintetico comprueba presencia y ausencia de esos detalles; tambien paso UTF-8 estricto y diff-check. El informe no aprueba el release y mantiene pendientes SQL Server/cPanel, pagos Sandbox y rotacion de credenciales historicas.

- 28-12-2026: se encontró XSS almacenado en el HTML de guías. El render público ahora aplica una allowlist con `DOMDocument`, conserva formato básico y escapa el contenido si falta la extensión o excede el límite. En la iteración anterior pasaron 21 fixtures y el harness; después se añadieron una comprobación de empaquetado para el filtro y, más tarde, un helper de registro que requiere repetir el harness. El listener aislado `127.0.0.1:8086` responde con Apache 2.4.72/PHP 8.6.1, pero `HEAD /CHANGELOG.md` devuelve 404; no se atribuye ese document root a esta rama ni se usa como prueba funcional. No se modificó `C:\xampp`.

- Seguridad de registro y canje: se reemplazó `uniqid()` por 24 bytes aleatorios codificados en 48 caracteres, tamaño compatible con `registration_key varchar(50)`. La verificación compara el token con `hash_equals()` y aplica el plazo configurado antes de crear la cuenta; AdminCP rechaza plazos menores que una hora. En GiftCode, el bloqueo `UPDLOCK, HOLDLOCK` y una transacción agrupan reserva, log y recompensas; los errores revierten el lote. Seis archivos PHP pasaron lint aislado, pero los dos fixtures nuevos y el harness actualizado esperan ejecución.


- 2026-12-28: se verificó en fuentes oficiales que PHP 8.6.1 está publicado y que Microsoft Drivers for PHP 5.14.0 admite PHP 8.6; las referencias ya están en COMPATIBILIDAD_PHP.md. Esto acredita disponibilidad de versión, no el runtime web ni conexión a SQL Server. Revisión estática del flujo Mercado Pago: no se confirmó bypass de firma, manipulación del importe ni doble acreditación; la clave única del ledger y el saldo se actualizan dentro de una transacción. Sigue pendiente verificar con PDO_SQLSRV cómo expone el error nativo de duplicado y probar la integración en entorno aislado autorizado. Los métodos placeholder de entrega de objetos GiftCode ahora lanzan excepciones para forzar rollback; esta edición no volvió a pasar lint/fixtures y la entrega real de objetos sigue pendiente de un contrato MU compatible.

- 2026-12-28: el paso 1 del instalador ahora requiere que el driver dblib o sqlsrv figure en PDO::getAvailableDrivers(), además de que su extensión esté cargada. Se amplió el fixture del instalador para cubrir una extensión cargada sin driver registrado. El helper, el paso 1 y el fixture modificados quedan pendientes de lint y ejecución aislada; tampoco se repitió el harness de paquetes.
- 28-12-2026: barrido íntegro con PHP 8.6.1 del workspace oficial: 481 archivos PHP, cero errores. Pasaron los 23 fixtures `tools/test-*.php`. Este barrido detectó que el runtime llamaba validadores de ruta de plugins no definidos; se implementaron `webenginePluginDirectoryPath()` y `webenginePluginFilePath()` con contención canónica, rechazo de traversal y enlaces. El fixture de GiftCode también necesitó exponer `inTransaction()` en su mock para reflejar el contrato del adaptador de base real. La consulta SQL local `SELECT 1` con autenticación integrada pasó. El harness de paquetes aún debe repetirse tras estos cambios; no se generó una distribución final.

- 28-12-2026 (actualización posterior): el estado anterior de 481 archivos/23 fixtures y harness pendiente queda reemplazado por la validación completa actual: PHP 8.6.1 validó 477 archivos; los 25 fixtures pasaron tanto en ejecución normal como con `error_reporting=-1` y `display_errors=1`, sin diagnósticos. El fixture de runtime cron y la carrera SQL sintética de pagos pasaron. `tools/test-package-release.ps1` volvió a pasar después de las últimas actualizaciones de documentación. No se generó un ZIP con configuración real: siguen pendientes los callbacks Sandbox, la validación integral en cPanel, la aprobación de plantillas y la revisión/rotación de credenciales históricamente expuestas.
- 28-12-2026 (seguridad Mercado Pago): se eliminaron escrituras a `mp_debug.log` que podían dejar nombres de bases, tablas y columnas de crédito. El antiguo helper `success()` ahora exige un ID de transacción y delega al ledger idempotente; sin ID falla cerrado. La comprobación de la tabla es de solo lectura y no crea el esquema legado sin índice único. `.htaccess` bloquea logs heredados y la biblioteca PHP interna. Pasaron el fixture estático del helper y dos peticiones HEAD con HTTP 403. Pendiente repetir la suite completa y el harness de paquetes tras estos cambios.
- 28-12-2026 (validación posterior a seguridad de pagos): lint PHP 8.6.1 de 478 archivos con cero errores; 26 fixtures bajo E_ALL con cero fallos/diagnósticos; `test-package-release.ps1` aprobó los ZIP sintéticos con reglas de log y biblioteca internas incluidas. La observación anterior de pruebas pendientes queda resuelta para fixtures/harness, no para Sandbox, cPanel ni paquete real.
- 28-12-2026 (empaquetado posterior): `tools/test-package-release.ps1` ya comprueba que los ZIP de instalación y actualización empaqueten las reglas de denegación HTTP de logs heredados y biblioteca interna de Mercado Pago; exit code 0 en fixtures sintéticos. Los gates de configuración y release real siguen pendientes.
- 28-12-2026 (contrato PDO_SQLSRV): `test-payment-idempotency-concurrency.php` ejecutó la consulta parametrizada `OBJECT_ID` usada por el wrapper de Mercado Pago en modo de solo lectura; pasó junto con la carrera de 16 workers por proveedor. No se modificaron tablas permanentes.
- 28-12-2026 (confirmación de distribución): después del probe SQL `OBJECT_ID`, `test-package-release.ps1` volvió a terminar con exit code 0; los ZIP sintéticos incluyen el informe actualizado y las reglas Apache de privacidad. Release real sigue gateado.
- 28-12-2026 (dependencias): `composer validate --no-check-publish` y `composer check-platform-reqs --lock` pasaron con PHP 8.6.1 aislado. Composer PHAR mostró una deprecación propia; se dejó intacta la herramienta global. El SDK 3.17.0 instalado coincide con `composer.lock`, y el empaquetador ahora valida esta igualdad antes de crear cualquier ZIP.

- 28-12-2026 (continuidad del checkpoint oficial): se corrigió el encabezado de este plan, que aún señalaba el checkout temporal como espacio de trabajo; la ubicación oficial es `D:\Webfullstack\workspace\Open-source-Restructuring-v1.0.0`. Tras retirar el shim legado `get_magic_quotes_gpc()` de PayPal, PHP 8.6.1 validó 485 archivos PHP (fuentes listadas por `rg`, excluidos vendor/config runtime/cachés/datos), pasaron 26 fixtures PHP con `error_reporting=-1` y `display_errors=1`, y pasó `tools/test-package-release.ps1` con ZIP sintéticos. No se generaron ZIP finales. La carrera SQL sintética ya consta en el checkpoint previo y esta iteración no la volvió a ejecutar. Sandbox, cPanel real, verificación autenticada en el navegador, credenciales históricamente expuestas y publicación siguen pendientes.

- 28-12-2026 (instalador QA): se añadió una entrada WIA limitada al archivo de configuración seleccionado por flag explícito y loopback; los pasos 3 y 5 conservan esa marca y el cPanel convencional sigue usando usuario/contraseña. Pasaron 27 fixtures PHP, lint de 486 archivos, SELECT 1 de solo lectura y el harness de ZIP sintéticos con comprobación del flujo QA en el ZIP de instalación. Sin formularios, DDL, AdminCP autenticado ni ZIP final.
- 28-12-2026 (verificación posterior): el lint `-n -l` pasó en 487 archivos; 28 fixtures PHP terminaron sin fallos; el fixture SQL concurrente se repitió en QA con 16 workers por proveedor, un crédito sintético y tablas temporales eliminadas. Se añadió una prueba simulada del handler del instalador para éxito, CSRF inválido y QA desactivado; no abre PDO. README, SECURITY, CHANGELOG, compatibilidad e informe de pruebas reflejan la evidencia actual. El harness de paquetes sintéticos terminó con código 0 tras la actualización documental. No se completó instalación QA ni autenticación de paneles; Sandbox, cPanel y ZIP final siguen pendientes.
