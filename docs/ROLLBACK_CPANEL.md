# Reversión en cPanel

## Antes de actualizar

1. Programa una ventana y detén temporalmente cron, Webhooks e IPN desde sus paneles. No desactives pagos en producción sin coordinarlo con su responsable.
2. Desde cPanel o el proveedor, guarda una copia completa de los archivos del sitio y un respaldo de cada base SQL Server configurada. Conserva los respaldos fuera del `public_html` y confirma que se pueden leer; no continúes con un respaldo fallido.
3. Registra la versión anterior, la fecha y hora, el estado de las notificaciones y los pagos que aún puedan estar en tránsito.
4. Conserva por separado `includes/config/`, archivos privados de autenticación y Mercado Pago, uploads y logs. No los incluyas en un ZIP de distribución.

## Si falla la actualización

1. Deshabilita la tarea de cron de cPanel y pausa temporalmente las notificaciones de pagos.
2. Mantén el sitio en mantenimiento o restringe el acceso administrativo mientras se restaura el código.
3. Restaura los archivos desde la copia de la versión anterior. Preserva la configuración privada actual y los uploads; no reemplaces esos datos con una copia pública del paquete.
4. No elimines el ledger de pagos ni el índice único de Mercado Pago añadidos por la migración. No hay un rollback SQL destructivo automatizado; las tablas e índices se conservan hasta que un DBA apruebe una operación específica.
5. Si después de la actualización entró o pudo entrar un pago, no restaures una base anterior ni reactives callbacks hasta reconciliar esos pagos con Mercado Pago/PayPal y el ledger. Restaurar una base puede borrar evidencia o permitir una acreditación duplicada.
6. Comprueba login/logout, acceso AdminCP, estado SQL, tareas programadas y pagos pendientes en un entorno autorizado. Luego reactiva cron y notificaciones de forma coordinada.

## Límite actual

Este procedimiento no se ha ensayado con una cuenta cPanel ni con un respaldo restaurado. La prueba de rollback y la reconciliación deben completarse en un entorno aislado antes de publicar una actualización como estable.
