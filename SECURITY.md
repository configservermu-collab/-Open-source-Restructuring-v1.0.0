# Seguridad

## Configuración de Mercado Pago

El token de acceso se configura desde el AdminCP, en la configuración del módulo de donaciones de Mercado Pago. El formulario lo recibe como campo de contraseña y no vuelve a imprimir el valor almacenado. Si se guarda otra configuración y el campo del token queda vacío, se conserva el token existente. La URL de notificaciones se valida como HTTPS y el flujo de donación no crea preferencias mientras no haya un token y una URL HTTPS válidos. La configuración permanece en el directorio privado de módulos de `includes/config/`, protegido por las reglas de acceso de `includes/.htaccess`.

La ruta antigua `api/mercadopago/mercadopago.php` ya no crea preferencias con datos incrustados; redirige al flujo activo `/donation/mercadopago/`.

## Credencial expuesta en el historial público

La revisión del commit upstream `5bce155a14ca79146986750c3ede4e8c100715c1` encontró un literal con forma de token de Mercado Pago dentro del código versionado. No se reproduce el valor aquí. Debe tratarse como comprometido y revocarse/rotarse desde la cuenta del propietario en Mercado Pago.

La corrección local elimina el literal del árbol de trabajo, pero no modifica el historial público existente. Durante la revisión, una salida de diff mostró el texto eliminado en la conversación; también debe tratarse como divulgado. No publicar cambios ni distribuir paquetes hasta confirmar la rotación y coordinar con los mantenedores la limpieza del historial público. No se intentó autenticar contra Mercado Pago ni verificar el estado del token.

## Límites de validación

La revisión del endpoint fue estática. No se contactó el callback antiguo ni se enviaron notificaciones de pago. La rotación de credenciales, la configuración privada del despliegue y la entrega real de webhooks requieren validación por el propietario en un entorno de prueba autorizado.
