<?php

require_once __DIR__ . '/../includes/session.php';

$loginSource = file_get_contents(__DIR__ . '/../includes/classes/class.login.php');
$regenerationPosition = is_string($loginSource) ? strpos($loginSource, 'session_regenerate_id(true)') : false;
$authenticatedSessionPosition = is_string($loginSource) ? strpos($loginSource, "\$_SESSION['valid'] = true;") : false;
if($regenerationPosition === false || $authenticatedSessionPosition === false || $regenerationPosition > $authenticatedSessionPosition) {
	throw new RuntimeException('El login debe regenerar el ID de sesión antes de autenticarla.');
}
$adminAuthSource = file_get_contents(__DIR__ . '/../admincp/auth.php');
if(!is_string($adminAuthSource)) {
	throw new RuntimeException('No se pudo leer el flujo de autenticación AdminCP.');
}
$findPositions = function($source, $needle) {
	$positions = array();
	$searchOffset = 0;
	while(($position = strpos($source, $needle, $searchOffset)) !== false) {
		$positions[] = $position;
		$searchOffset = $position + strlen($needle);
	}
	return $positions;
};
$adminRegenerationPositions = $findPositions($adminAuthSource, 'session_regenerate_id(true)');
$adminVerificationPositions = $findPositions($adminAuthSource, "\$_SESSION['admincp_auth_verified'] = true;");
if(count($adminRegenerationPositions) !== 2 || count($adminVerificationPositions) !== 2
	|| $adminRegenerationPositions[0] > $adminVerificationPositions[0] || $adminRegenerationPositions[1] > $adminVerificationPositions[1]) {
	throw new RuntimeException('El desafío AdminCP debe rotar la sesión en alta y login.');
}
$logoutSource = file_get_contents(__DIR__ . '/../modules/logout.php');
if(!is_string($logoutSource) || strpos($logoutSource, "\$_SERVER['REQUEST_METHOD'] !== 'POST'") === false
	|| strpos($logoutSource, 'webengineValidateCsrf(') === false) {
	throw new RuntimeException('La ruta de logout debe exigir POST y CSRF.');
}
$logoutCallers = array(
	'../templates/default/index.php',
	'../templates/default/inc/modules/sidebar.php',
	'../modules/home.php',
	'../admincp/index.php',
	'../admincp/auth.php',
);
$logoutLinkPattern = <<<'REGEX'
~href\s*=\s*(?:"[^"]*logout[^"]*"|'[^']*logout[^']*')~i
REGEX;
foreach($logoutCallers as $logoutCaller) {
	$callerSource = file_get_contents(__DIR__ . '/' . $logoutCaller);
	if(!is_string($callerSource) || strpos($callerSource, 'logout') === false
		|| strpos($callerSource, 'method="post"') === false || strpos($callerSource, 'name="csrf_token"') === false
		|| preg_match($logoutLinkPattern, $callerSource) === 1) {
		throw new RuntimeException('Cada botón de logout debe usar POST con CSRF; GET está prohibido.');
	}
}

if(session_save_path(sys_get_temp_dir()) === false) {
	throw new RuntimeException('No se pudo configurar el directorio temporal de sesiones.');
}

$cases = array(
	array('https' => true, 'port' => '443'),
	array('https' => false, 'port' => '80'),
);

foreach($cases as $case) {
	$_SERVER['HTTPS'] = $case['https'] ? 'on' : 'off';
	$_SERVER['SERVER_PORT'] = $case['port'];
	$_SERVER['REMOTE_ADDR'] = '203.0.113.10';

	if(!webengineStartSession('WebEngineCookieFixture')) {
		throw new RuntimeException('No se pudo iniciar la sesión sintética.');
	}

	$params = session_get_cookie_params();
	if((bool)$params['secure'] !== $case['https'] || empty($params['httponly'])
		|| !isset($params['samesite']) || strtolower($params['samesite']) !== 'lax'
		|| $params['path'] !== '/' || ini_get('session.use_strict_mode') !== '1'
		|| ini_get('session.use_only_cookies') !== '1' || ini_get('session.use_trans_sid') !== '0') {
		webengineDestroySession();
		throw new RuntimeException('La política de cookie de sesión no coincide con el transporte.');
	}

	if(!webengineDestroySession()) {
		throw new RuntimeException('No se pudo destruir la sesión sintética.');
	}
}

echo 'Sesión: cookies seguras, rotación de ID y logout POST con CSRF comprobados.' . PHP_EOL;
