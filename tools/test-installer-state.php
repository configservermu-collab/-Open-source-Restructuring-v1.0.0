<?php

require_once __DIR__ . '/../includes/classes/class.installerstate.php';

$cases = array(
	'not json' => array('not-json', 'invalid'),
	'empty' => array('', 'invalid'),
	'missing marker' => array('{"admins":{}}', 'invalid'),
	'non boolean marker' => array('{"webengine_cms_installed":1}', 'invalid'),
	'not installed' => array('{"webengine_cms_installed":false}', 'ready'),
	'already installed' => array('{"webengine_cms_installed":true}', 'installed'),
);

foreach($cases as $name => $case) {
	$actual = WebEngineInstallerState::classifyConfiguration($case[0]);
	if($actual !== $case[1]) {
		fwrite(STDERR, 'Caso de instalador fallido: ' . $name . "\n");
		exit(1);
	}
}

$installStepFive = file_get_contents(__DIR__ . '/../install/install_step_5.php');
$setupLogGuard = is_string($installStepFive) ? strpos($installStepFive, 'if(!AdminCPAuth::logEvent($adminUsername, \'setup_success\')') : false;
$configActivation = is_string($installStepFive) ? strpos($installStepFive, 'rename($tempConfigPath, $webengineConfigsPath)') : false;
if($setupLogGuard === false || $configActivation === false || $setupLogGuard >= $configActivation
	|| strpos($installStepFive, 'AdminCPAuth::logEvent($rollbackAdminUsername, \'setup_failure\')') === false) {
	fwrite(STDERR, "El instalador puede activar la configuración sin un registro AdminCP válido.\n");
	exit(1);
}

$installIntro = file_get_contents(__DIR__ . '/../install/install_intro.php');
$startActionPosition = is_string($installIntro) ? strpos($installIntro, 'if(isset($_POST[\'action\'])') : false;
$startCsrfPosition = is_string($installIntro) ? strpos($installIntro, 'webengineValidateCsrf(') : false;
$startStepPosition = is_string($installIntro) ? strpos($installIntro, '$_SESSION[\'install_cstep\']++') : false;
if($startActionPosition === false || $startCsrfPosition === false || $startStepPosition === false
	|| $startActionPosition >= $startCsrfPosition || $startCsrfPosition >= $startStepPosition
	|| strpos($installIntro, '$_GET[\'action\']') !== false
	|| strpos($installIntro, 'name="csrf_token"') === false) {
	fwrite(STDERR, "El inicio del instalador debe usar POST con CSRF antes de cambiar el paso.\n");
	exit(1);
}

$installStepOne = file_get_contents(__DIR__ . '/../install/install_step_1.php');
if(!is_string($installStepOne)
	|| strpos($installStepOne, 'Verificar en servidor') === false
	|| strpos($installStepOne, 'el acceso HTTP efectivo no se confirma') === false) {
	fwrite(STDERR, "El instalador no debe presentar las reglas .htaccess como protección HTTP ya comprobada.\n");
	exit(1);
}

echo "Estado, activación administrativa e inicio POST+CSRF del instalador verificados estáticamente.\n";
