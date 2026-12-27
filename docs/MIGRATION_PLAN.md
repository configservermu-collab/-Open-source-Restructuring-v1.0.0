# Plan de migración y estabilización

## Alcance y checkpoint

- Repositorio: `configservermu-collab/-Open-source-Restructuring-v1.0.0`, rama remota `main`.
- Commit inicial: `5bce155a14ca79146986750c3ede4e8c100715c1` (20-11-2026).
- Rama local aislada: `codex/php86-installer-security`.
- El checkout de trabajo está separado de `workspace/Open-source-Restructuring-v1.0.0`, directorio ignorado por el repositorio raíz, y no altera los 36 354 cambios existentes en ese repositorio.
- `README.md` documenta PHP 8.2 o superior, SQL Server y PDO_SQLSRV. No se encontraron `AGENTS.md` ni documentos de arquitectura/desarrollo dentro del checkout; `docs/` estaba vacío.

## Inventario inicial

- 1 173 archivos versionados; 581 archivos PHP, incluidos los dependientes de Composer; 294 archivos PHP de aplicación fuera de `vendor/`.
- Entrada pública: `index.php`; administración: `admincp/`; módulos y cuentas: `modules/`; lógica compartida: `includes/`.
- Instalador web: `install/index.php`, `loader.php` y pasos 1–5. Los 38 esquemas instalables están en `install/sql/`.
- Pagos: PayPal y Mercado Pago bajo `api/`; Mercado Pago incluye su SDK Composer y dependencias versionadas.
- Cron: `api/cron.php`, `admincp/modules/cronmanager.php` e implementaciones bajo `includes/cron/`.
- No se encontró una suite de pruebas propia fuera de `vendor/`.

## Observaciones estáticas iniciales

- El login de cuenta del juego llama a `session_regenerate_id()` al autenticar; el arranque compartido inicia sesión sin configurar explícitamente `Secure`, `HttpOnly` o `SameSite`. El AdminCP comprueba una sesión de cuenta y el nivel configurado para esa cuenta; no apareció una implementación MFA en el código PHP propio. Hay que comprobar plugins y flujos completos antes de fijar el cambio.
- `includes/webengine.php` copia `HTTP_CF_CONNECTING_IP` a `REMOTE_ADDR` y deriva `HTTPS` de `HTTP_X_FORWARDED_PROTO` sin verificar ahí una lista de proxies confiables. La explotación depende de la topología real del hosting y queda pendiente de validar antes de clasificarlo como hallazgo confirmado.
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
4. **Autenticación:** separar el acceso administrativo del login del juego sin romperlo; comprobar segundo factor existente, limitación de intentos, cookies/sesiones, recuperación y auditoría.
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
