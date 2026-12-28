<?php

require_once __DIR__ . '/../includes/classes/class.publicorigin.php';

$cases = array(
	array('https://example.com', 'https://example.com'),
	array('https://EXAMPLE.COM:443/', 'https://example.com'),
	array('https://example.com:8443', 'https://example.com:8443'),
	array('http://localhost:8086', 'http://localhost:8086'),
	array('http://127.0.0.1:8086', 'http://127.0.0.1:8086'),
	array('http://example.com', false),
	array('https://user:pass@example.com', false),
	array('https://example.com/path', false),
	array('https://example.com/?next=attacker.test', false),
	array('https://example.com#fragment', false),
	array("https://example.com\r\nHost: attacker.test", false),
	array('https://attacker.example.com@example.com', false),
	array('https://example..com', false),
	array('https://example.com:70000', false),
);
foreach($cases as $index => $case) {
	if(WebEnginePublicOrigin::normalize($case[0]) !== $case[1]) throw new RuntimeException('Falló la validación del origen público en el caso ' . ($index + 1) . '.');
}

if(WebEnginePublicOrigin::configuredBaseUrl('https://example.com', '/') !== 'https://example.com/'
	|| WebEnginePublicOrigin::configuredBaseUrl('https://example.com', '/cms/') !== 'https://example.com/cms/'
	|| WebEnginePublicOrigin::configuredBaseUrl('https://example.com', '/~member/') !== 'https://example.com/~member/'
	|| WebEnginePublicOrigin::configuredBaseUrl('https://example.com', '/../admin/') !== false
	|| WebEnginePublicOrigin::configuredBaseUrl('https://example.com', '/%2e%2e/admin/') !== false) {
	throw new RuntimeException('La ruta base pública no se normalizó o rechazó traversal.');
}

if(!WebEnginePublicOrigin::isRequestSecure(array('HTTPS' => 'on'))
	|| !WebEnginePublicOrigin::isRequestSecure(array('SERVER_PORT' => '443'))
	|| WebEnginePublicOrigin::isRequestSecure(array('HTTPS' => 'off', 'SERVER_PORT' => '80'))
	|| !WebEnginePublicOrigin::requiresHttps('https://example.com', array('HTTPS' => 'off', 'SERVER_PORT' => '80'))
	|| WebEnginePublicOrigin::requiresHttps('https://example.com', array('HTTPS' => 'on'))
	|| WebEnginePublicOrigin::requiresHttps('http://localhost:8086', array('HTTPS' => 'off', 'SERVER_PORT' => '8086'))) {
	throw new RuntimeException('La política HTTPS no distingue el origen público seguro del entorno local HTTP.');
}
if(WebEnginePublicOrigin::httpsRequestUrl('https://example.com', '/login/?next=%2Fadmincp%2F') !== 'https://example.com/login/?next=%2Fadmincp%2F'
	|| WebEnginePublicOrigin::httpsRequestUrl('https://example.com', '//attacker.example/path') !== false
	|| WebEnginePublicOrigin::httpsRequestUrl('https://example.com', 'https://attacker.example/path') !== false
	|| WebEnginePublicOrigin::httpsRequestUrl('https://example.com', "/login/\r\nHost:attacker.example") !== false
	|| WebEnginePublicOrigin::httpsRequestUrl('http://localhost', '/login/') !== false) {
	throw new RuntimeException('La URL de redirección HTTPS debe ser canónica y rechazar destinos externos.');
}

foreach(array('../includes/webengine.php', '../includes/ajax_bootstrap.php') as $bootstrapPath) {
	$bootstrapSource = file_get_contents(__DIR__ . '/' . $bootstrapPath);
	$originLoad = is_string($bootstrapSource) ? strpos($bootstrapSource, 'WebEnginePublicOrigin::fromConfigFile') : false;
	$transportGuard = is_string($bootstrapSource) ? strpos($bootstrapSource, 'WebEnginePublicOrigin::requiresHttps(') : false;
	$sessionStart = is_string($bootstrapSource) ? strpos($bootstrapSource, 'webengineStartSession();') : false;
	if($originLoad === false || $transportGuard === false || $sessionStart === false || $transportGuard < $originLoad || $transportGuard > $sessionStart) {
		throw new RuntimeException('El bootstrap debe aplicar HTTPS antes de iniciar la sesión.');
	}
}

echo 'Origen público: validación HTTPS, localhost de prueba y traversal verificados.' . PHP_EOL;
