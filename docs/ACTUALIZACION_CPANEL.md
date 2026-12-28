# Actualización en cPanel

**Estado:** el ZIP de actualización `cpanel-preview` está disponible para pruebas manuales en un cPanel de QA. No está validado para instalaciones de producción ni aprobado como versión estable.

La actualización incluye reglas para bloquear los logs heredados de Mercado Pago y el acceso HTTP directo a su biblioteca interna. Si `api/mercadopago/resource/mp_debug.log` existe en el hosting, mantenlo fuera de publicaciones y tickets; revísalo de forma privada y retíralo con el Administrador de archivos cuando ya no sea necesario.

1. Programa la actualización en una ventana autorizada y detén temporalmente las notificaciones de pago desde los paneles de los proveedores.
2. Usa las funciones de respaldo de cPanel o del proveedor para guardar los archivos y las bases SQL Server. Conserva la configuración privada fuera del paquete y fuera del repositorio.
3. Sube la versión nueva con el Administrador de archivos. No sobrescribas `includes/config/webengine.json`, `includes/config/admincp_auth.json`, `includes/config/mercadopago.secrets.json` ni otros valores privados del despliegue.
4. Revisa los permisos y conserva las reglas `.htaccess` de protección. No uses permisos `777`.
5. Entra al AdminCP. Ejecuta **Tools → Migración de pagos** para crear tablas que falten y añadir el índice único de compras de Mercado Pago cuando no existan IDs históricos duplicados. La pantalla informa el estado por cada base lógica y conserva los registros cuando la migración requiere revisión. El paso 3 del instalador y esta migración comprueban también que un ledger existente tenga las columnas, tipos, longitudes, nulabilidad, valor predeterminado de `created_at` y clave única compuesta esperados; si no coincide, se detienen sin alterar la tabla para revisión manual.
6. Si actualizas desde una versión que contenía las credenciales históricamente expuestas, revoca y rota en Mercado Pago el token y las demás credenciales identificadas en el historial. Actualízalas desde la configuración privada del módulo en AdminCP; no copies valores a documentación, capturas ni tickets.
7. Si la instalación conserva el secreto de reCAPTCHA de la versión XML anterior, rótalo desde Google reCAPTCHA y guárdalo mediante la configuración privada del módulo de registro en AdminCP.
8. Verifica el acceso administrativo con contraseña independiente y TOTP. Valida la configuración privada de los proveedores sin mostrar credenciales.
9. Actualiza los Cron Jobs que envíen la clave como `?key=...` para usar `Authorization: Bearer ...`; la versión nueva rechaza la clave en URL. Rota desde Settings cualquier clave que se haya usado en una URL, porque pudo quedar registrada en logs HTTP.
10. Solo después de validar la aplicación en un entorno de prueba autorizado y confirmar las rotaciones necesarias, reactiva los Webhooks/IPN.

## Reversión

Un rollback de código después de recibir pagos puede volver a activar lógica anterior que no usa el ledger. No restaures una versión antigua mientras haya pagos en tránsito o sin reconciliar. Conserva respaldos de archivos y SQL, registra la hora de la actualización y coordina cualquier reversión con el responsable de pagos.

Las pruebas de rollback y la reconciliación con transacciones reales no se han realizado. Sigue el procedimiento detallado en [ROLLBACK_CPANEL.md](ROLLBACK_CPANEL.md) y completa las pruebas antes de publicar el paquete de actualización.


El historial WEBENGINE_MERCADOPAGO_TRANSACTIONS también se comprueba por esquema en cada base lógica. La migración de AdminCP puede crear la tabla ausente y añadir el índice único de compra si no hay duplicados; un esquema existente incompatible queda pendiente de revisión sin borrado automático.


## Origen canónico

Después de actualizar, abre **AdminCP → Website Settings** y guarda el origen público HTTPS exacto del sitio (sin ruta ni parámetros). Las instalaciones existentes pueden dejar el campo vacío durante la transición; en ese caso se conservan rutas relativas y se desactivan los enlaces de correo hasta configurarlo. El instalador de instalaciones nuevas solicita este valor en el paso final.
