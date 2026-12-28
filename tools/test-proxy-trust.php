<?php

require_once __DIR__ . '/../includes/classes/class.proxytrust.php';
require_once __DIR__ . '/../includes/classes/class.publicorigin.php';

$configDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'webengine-proxy-test-' . bin2hex(random_bytes(8));
if(!mkdir($configDirectory, 0700) || !chmod($configDirectory, 0700)) {
	fwrite(STDERR, "No se pudo crear el directorio temporal de prueba.\n");
	exit(1);
}
define('__PATH_CONFIGS__', $configDirectory . DIRECTORY_SEPARATOR);
$configPath = $configDirectory . DIRECTORY_SEPARATOR . 'trusted_proxies.json';

try {
	if(WebEngineProxyTrust::isTrustedProxy('192.0.2.10')) {
		throw new RuntimeException('Se confio un proxy sin configurar.');
	}
	if(WebEngineProxyTrust::getForwardedClientIp('192.0.2.10', '198.51.100.10') !== false
		|| WebEngineProxyTrust::getForwardedProtocol('192.0.2.10', 'https') !== false) {
		throw new RuntimeException('Se aceptaron encabezados de un proxy sin configurar.');
	}
	if(!WebEngineProxyTrust::ipMatchesRange('192.0.2.10', '192.0.2.0/24')) {
		throw new RuntimeException('Se rechazo una IPv4 dentro del rango.');
	}
	if(WebEngineProxyTrust::ipMatchesRange('192.0.3.10', '192.0.2.0/24')) {
		throw new RuntimeException('Se acepto una IPv4 fuera del rango.');
	}
	if(!WebEngineProxyTrust::ipMatchesRange('2001:db8:abcd::1', '2001:db8:abcd::/48')) {
		throw new RuntimeException('Se rechazo una IPv6 dentro del rango.');
	}
	if(WebEngineProxyTrust::ipMatchesRange('2001:db8:abce::1', '2001:db8:abcd::/48')) {
		throw new RuntimeException('Se acepto una IPv6 fuera del rango.');
	}

	file_put_contents($configPath, json_encode(array('192.0.2.0/24', '2001:db8:abcd::/48')));
	chmod($configPath, 0600);
	if(!WebEngineProxyTrust::isTrustedProxy('192.0.2.10') || WebEngineProxyTrust::isTrustedProxy('198.51.100.10')) {
		throw new RuntimeException('La lista de proxies configurada no se aplico correctamente.');
	}
	if(WebEngineProxyTrust::getForwardedClientIp('192.0.2.10', '203.0.113.4') !== '203.0.113.4'
		|| WebEngineProxyTrust::getForwardedClientIp('198.51.100.10', '203.0.113.4') !== false
		|| WebEngineProxyTrust::getForwardedProtocol('192.0.2.10', 'https') !== 'https'
		|| WebEngineProxyTrust::getForwardedProtocol('198.51.100.10', 'https') !== false
		|| !WebEnginePublicOrigin::isRequestSecure(array('REMOTE_ADDR' => '192.0.2.10', 'HTTP_X_FORWARDED_PROTO' => 'https', 'SERVER_PORT' => '80'))
		|| WebEnginePublicOrigin::isRequestSecure(array('REMOTE_ADDR' => '198.51.100.10', 'HTTP_X_FORWARDED_PROTO' => 'https', 'SERVER_PORT' => '80'))) {
		throw new RuntimeException('Los encabezados reenviados no respetan el peer confiable.');
	}
	echo "Proxies confiables: IPv4/IPv6, rangos configurados y encabezados reenviados verificados.\n";
} catch(Throwable $exception) {
	fwrite(STDERR, $exception->getMessage() . "\n");
	$exitCode = 1;
} finally {
	if(is_file($configPath)) unlink($configPath);
	if(is_dir($configDirectory)) rmdir($configDirectory);
}

if(isset($exitCode)) exit($exitCode);
