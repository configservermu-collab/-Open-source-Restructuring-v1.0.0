<?php
/**
 * Compatibilidad con la antigua ruta de inicio de Mercado Pago.
 * El flujo vigente se configura desde el AdminCP y conserva sus credenciales
 * en la configuración privada del módulo.
 */

header('Cache-Control: no-store');
header('Location: ../../donation/mercadopago/', true, 302);
exit;
