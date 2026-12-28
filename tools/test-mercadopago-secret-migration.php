<?php

$fixtureRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'webengine-mp-secret-' . bin2hex(random_bytes(8));
$configDirectory = $fixtureRoot . DIRECTORY_SEPARATOR . 'config';
$moduleDirectory = $configDirectory . DIRECTORY_SEPARATOR . 'modules';
if(!mkdir($moduleDirectory, 0700, true)) {
	fwrite(STDERR, "No se pudo crear el directorio temporal del fixture.\n");
	exit(1);
}
define('__PATH_CONFIGS__', $configDirectory . DIRECTORY_SEPARATOR);
define('__PATH_MODULE_CONFIGS__', $moduleDirectory . DIRECTORY_SEPARATOR);
require_once __DIR__ . '/../includes/classes/class.mercadopagosecrets.php';

$modulePath = __PATH_MODULE_CONFIGS__ . 'donation.mercadopago.xml';
$secretPath = __PATH_CONFIGS__ . MercadoPagoSecretStore::FILE_NAME;
$legacyToken = 'fixture-token-value';
$legacyWebhook = 'fixture-webhook-value';

try {
	$xml = '<config><access_token>' . $legacyToken . '</access_token><webhook_secret>' . $legacyWebhook . '</webhook_secret></config>';
	if(file_put_contents($modulePath, $xml) !== strlen($xml)) throw new RuntimeException('No se pudo preparar el XML sintético.');
	if(MercadoPagoSecretStore::migrateLegacy('access_token', $legacyToken) !== $legacyToken) throw new RuntimeException('Falló la migración del token sintético.');
	if(MercadoPagoSecretStore::migrateLegacy('webhook_secret', $legacyWebhook) !== $legacyWebhook) throw new RuntimeException('Falló la migración del secreto sintético.');
	$xmlAfterMigration = file_get_contents($modulePath);
	$secretContents = file_get_contents($secretPath);
	$secretData = is_string($secretContents) ? json_decode($secretContents, true) : null;
	if(!is_string($xmlAfterMigration) || strpos($xmlAfterMigration, $legacyToken) !== false || strpos($xmlAfterMigration, $legacyWebhook) !== false
		|| !is_array($secretData) || ($secretData['access_token'] ?? null) !== $legacyToken || ($secretData['webhook_secret'] ?? null) !== $legacyWebhook) {
		throw new RuntimeException('El resultado privado de la migración no coincide.');
	}
	if(DIRECTORY_SEPARATOR !== '\\') {
		$mode = fileperms($secretPath);
		if(!is_int($mode) || ($mode & 0777) !== 0600) throw new RuntimeException('El archivo privado no tiene permisos 0600.');
	}

	$remainingLegacy = str_repeat('x', 4097);
	$xml = '<config><access_token>' . $remainingLegacy . '</access_token><webhook_secret></webhook_secret></config>';
	if(file_put_contents($modulePath, $xml) !== strlen($xml)) throw new RuntimeException('No se pudo preparar el caso de migración fallida.');
	$withoutAccessToken = array('webhook_secret' => $legacyWebhook);
	if(file_put_contents($secretPath, json_encode($withoutAccessToken)) === false) throw new RuntimeException('No se pudo preparar el almacén sintético.');
	if(MercadoPagoSecretStore::migrateLegacy('access_token', $remainingLegacy) !== false) throw new RuntimeException('Se informó éxito para un token heredado demasiado largo.');
	$xmlAfterFailure = file_get_contents($modulePath);
	if(!is_string($xmlAfterFailure) || strpos($xmlAfterFailure, $remainingLegacy) === false) throw new RuntimeException('La migración fallida borró el valor heredado.');
} finally {
	foreach(array($secretPath . '.lock', $secretPath, $modulePath) as $path) if(is_file($path)) unlink($path);
	if(is_dir($moduleDirectory)) rmdir($moduleDirectory);
	if(is_dir($configDirectory)) rmdir($configDirectory);
	if(is_dir($fixtureRoot)) rmdir($fixtureRoot);
}

echo 'Mercado Pago: migración privada correcta y fallo sin borrar el secreto heredado verificados.' . PHP_EOL;
