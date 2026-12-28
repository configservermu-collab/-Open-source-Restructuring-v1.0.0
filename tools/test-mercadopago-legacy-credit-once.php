<?php

$sourcePath = __DIR__ . '/../api/mercadopago/resource/class/class.php';
$source = file_get_contents($sourcePath);
if(!is_string($source)) throw new RuntimeException('No se pudo leer el wrapper de Mercado Pago.');
if(stripos($source, 'mp_debug.log') !== false || stripos($source, 'file_put_contents(') !== false) {
	throw new RuntimeException('El wrapper de Mercado Pago no debe escribir logs de depuración junto al endpoint.');
}
$paymentSources = array(
	__DIR__ . '/../api/paypal.php',
	__DIR__ . '/../api/mercadopago/mercadopago.php',
	__DIR__ . '/../api/mercadopago/resource/success.php',
);
foreach($paymentSources as $paymentSourcePath) {
	$paymentSource = file_get_contents($paymentSourcePath);
	if(!is_string($paymentSource) || preg_match('/\b(?:error_log|file_put_contents|var_dump|print_r)\s*\(/i', $paymentSource) === 1) {
		throw new RuntimeException('Un endpoint de pago contiene un logger directo o una salida de depuración.');
	}
}
$resourceRulesPath = __DIR__ . '/../api/mercadopago/resource/.htaccess';
$classRulesPath = __DIR__ . '/../api/mercadopago/resource/class/.htaccess';
$resourceRules = file_get_contents($resourceRulesPath);
$classRules = file_get_contents($classRulesPath);
if(!is_string($resourceRules) || strpos($resourceRules, '<FilesMatch "\\.log$">') === false
	|| strpos($resourceRules, 'Require all denied') === false || strpos($resourceRules, 'Deny from all') === false
	|| !is_string($classRules) || strpos($classRules, 'Require all denied') === false || strpos($classRules, 'Deny from all') === false) {
	throw new RuntimeException('La distribución debe bloquear logs heredados y acceso HTTP directo a la biblioteca de Mercado Pago.');
}

$tableCheckStart = strpos($source, 'public static function checkMcDbStatus()');
$tableCheckEnd = strpos($source, 'public static function checkDbId(', $tableCheckStart === false ? 0 : $tableCheckStart);
$tableCheck = $tableCheckStart !== false && $tableCheckEnd !== false ? substr($source, $tableCheckStart, $tableCheckEnd - $tableCheckStart) : '';
if(strpos($tableCheck, 'OBJECT_ID(') === false || stripos($tableCheck, 'create table') !== false) {
	throw new RuntimeException('La comprobación de la tabla de pagos debe ser de solo lectura y no crear un esquema legado.');
}

$successStart = strpos($source, 'public static function success(');
$successEnd = strpos($source, 'public static function registerPayDb(', $successStart === false ? 0 : $successStart);
$success = $successStart !== false && $successEnd !== false ? substr($source, $successStart, $successEnd - $successStart) : '';
if(strpos($success, '$transactionId = null') === false
	|| strpos($success, 'creditOnce($userID, $Credits, $configId, \'mercadopago\', $transactionId)') === false
	|| strpos($success, '->addCredits(') !== false) {
	throw new RuntimeException('El helper legado de crédito debe exigir un ID de transacción y usar el ledger idempotente.');
}

echo 'Pagos: sin logs directos ni DDL automático, y crédito legado delegado al ledger idempotente.' . PHP_EOL;
