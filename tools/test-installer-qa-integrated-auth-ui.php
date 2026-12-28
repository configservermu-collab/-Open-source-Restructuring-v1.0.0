<?php

if(!defined('access')) define('access', 'install');

class WebEngineInstallerDatabase {
	public static function isDriverAvailable($driver, $loadedExtensions = null, $availableDrivers = null) {
		return $driver === '2';
	}
}

function webengineIsWindowsIntegratedAuthEnabled($config = null) {
	return isset($GLOBALS['fixtureIntegratedAuth']) && $GLOBALS['fixtureIntegratedAuth'] === true;
}

function webengineCsrfToken($key = 'csrf_token') {
	return 'synthetic-installer-token';
}

function webengineValidateCsrf($token, $key = 'csrf_token') {
	return is_string($token) && hash_equals('synthetic-installer-token', $token);
}

$install = array('PDO_PWD_ENCRYPT' => array('none', 'sha256'));
$webengineInstallConfig = array();
$webengineInstallerQaMode = true;
$fixtureIntegratedAuth = true;
$_POST = array();
$_SESSION = array();

ob_start();
include __DIR__ . '/../install/install_step_2.php';
$qaHtml = ob_get_clean();

if(DIRECTORY_SEPARATOR === '\\') {
	if(strpos($qaHtml, 'install_step_2_qa_local_submit') === false || strpos($qaHtml, 'Usar conexión integrada QA local') === false) {
		throw new RuntimeException('El instalador QA local con PDO_SQLSRV debe ofrecer el botón de conexión integrada.');
	}
} elseif(strpos($qaHtml, 'install_step_2_qa_local_submit') !== false) {
	throw new RuntimeException('La opción integrada del instalador no debe mostrarse fuera de Windows.');
}
if(strpos($qaHtml, 'install_step_2_submit') === false || strpos($qaHtml, 'install_step_2_2') === false) {
	throw new RuntimeException('El formulario SQL convencional debe permanecer disponible.');
}

$webengineInstallerQaMode = false;
ob_start();
include __DIR__ . '/../install/install_step_2.php';
$hostingHtml = ob_get_clean();
if(strpos($hostingHtml, 'install_step_2_qa_local_submit') !== false || strpos($hostingHtml, 'install_step_2_submit') === false) {
	throw new RuntimeException('El instalador de hosting no debe exponer la acción QA y debe conservar SQL convencional.');
}

echo "UI del instalador: conexión integrada limitada a QA local; SQL convencional conservado.\n";
