<?php

$endpointFiles = glob(__DIR__ . '/../admincp/ajax/*.php');
if(!is_array($endpointFiles) || count($endpointFiles) < 1) {
	throw new RuntimeException('No se pudieron inventariar los endpoints AJAX del AdminCP.');
}

$readOnlyEndpoints = array('list_guides.php' => true);
foreach($endpointFiles as $endpointPath) {
	$endpointName = basename($endpointPath);
	$source = file_get_contents($endpointPath);
	if(!is_string($source)) throw new RuntimeException('No se pudo leer un endpoint AJAX del AdminCP.');

	if(isset($readOnlyEndpoints[$endpointName])) {
		if(strpos($source, 'admincpAjaxAuthorized(false, false)') === false) {
			throw new RuntimeException($endpointName . ' debe exigir autenticación administrativa para su lectura.');
		}
		continue;
	}

	$usesCentralGuard = strpos($source, 'admincpAjaxAuthorized(true, true)') !== false;
	$usesExplicitGuards = strpos($source, "\$_SERVER['REQUEST_METHOD'] !== 'POST'") !== false
		&& strpos($source, 'isLoggedIn()') !== false
		&& strpos($source, 'isAdmincpAuthenticated()') !== false
		&& strpos($source, 'webengineValidateCsrf(') !== false;
	if(!$usesCentralGuard && !$usesExplicitGuards) {
		throw new RuntimeException($endpointName . ' debe exigir sesión AdminCP, POST y CSRF.');
	}
}

echo 'AdminCP AJAX: ' . count($endpointFiles) . ' endpoints con autorización y mutaciones POST+CSRF comprobados.' . PHP_EOL;
