<?php
/**
 * WebEngine CMS
 * https://webenginecms.org/
 *
 * @version 1.2.6
 * @author Lautaro Angelico <http://lautaroangelico.com/>
 * @copyright (c) 2013-2026 Lautaro Angelico, All Rights Reserved
 * @modified-by ConfigServerMU <https://configservermu.net/>
 * @copyright (c) 2026 ConfigServerMU, All Rights Reserved
 *
 * Licensed under the MIT license
 * http://opensource.org/licenses/MIT
 */

if(!defined('access') or !access or access != 'install') die();

header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

require_once(__DIR__ . '/../includes/session.php');
webengineStartSession('WebEngineInstaller126');
ob_start();

@ini_set('default_charset', 'utf-8');

$requestHost = isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST']) ? trim($_SERVER['HTTP_HOST']) : '';
$requestHostSyntaxValid = $requestHost !== '' && strlen($requestHost) <= 255 && preg_match('/\A[A-Za-z0-9.\-:\[\]]+\z/D', $requestHost) === 1 && strpos($requestHost, '..') === false;
$parsedRequestHost = false;
if($requestHostSyntaxValid) {
	try {
		$parsedRequestHost = parse_url('http://' . $requestHost);
	} catch(Throwable $ex) {
		$parsedRequestHost = false;
	}
}
if(
	!$requestHostSyntaxValid
	|| !is_array($parsedRequestHost)
	|| empty($parsedRequestHost['host'])
	|| isset($parsedRequestHost['user'])
	|| isset($parsedRequestHost['pass'])
	|| isset($parsedRequestHost['path'])
	|| isset($parsedRequestHost['query'])
	|| isset($parsedRequestHost['fragment'])
	|| (isset($parsedRequestHost['port']) && ((int)$parsedRequestHost['port'] < 1 || (int)$parsedRequestHost['port'] > 65535))
) {
	http_response_code(400);
	exit;
}
define('__ROOT_DIR__', str_replace('\\','/',dirname(dirname(__FILE__))).'/');
define('__RELATIVE_ROOT__', str_ireplace(rtrim(str_replace('\\','/', realpath(str_replace($_SERVER['SCRIPT_NAME'], '', $_SERVER['SCRIPT_FILENAME']))), '/'), '', __ROOT_DIR__));// /
define('HTTP_HOST', '');
define('SERVER_PROTOCOL', '');
define('__BASE_URL__', __RELATIVE_ROOT__);
define('__PATH_INCLUDES__', __ROOT_DIR__.'includes/');
define('__PATH_CLASSES__', __PATH_INCLUDES__.'classes/');
define('__PATH_CRON__', __PATH_INCLUDES__.'cron/');
define('__PATH_CONFIGS__', __PATH_INCLUDES__.'config/');
define('__INSTALL_ROOT__', __ROOT_DIR__ . 'install/');
define('__INSTALL_URL__', __BASE_URL__ . 'install/');

try {

	if(!@include_once(__PATH_CONFIGS__ . 'webengine.tables.php')) throw new Exception('Could not load WebEngine CMS tables.');
	if(!@include_once(__INSTALL_ROOT__ . 'definitions.php')) throw new Exception('Could not load WebEngine CMS Installer definitions.');
	if(!@include_once(__PATH_CLASSES__ . 'class.installerstate.php')) throw new Exception('Could not load WebEngine CMS Installer state validation.');
	if(!@include_once(__PATH_CLASSES__ . 'class.installerpaths.php')) throw new Exception('Could not load WebEngine CMS Installer path validation.');
	if(!@include_once(__PATH_CLASSES__ . 'class.installerdatabase.php')) throw new Exception('Could not load WebEngine CMS Installer database driver validation.');
	if(!@include_once(__PATH_CLASSES__ . 'class.publicorigin.php')) throw new Exception('Could not load WebEngine CMS runtime configuration selector.');

	$installerConnectionPeer = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
	$webengineConfigsPath = WebEngineRuntimeConfig::selectedPath(__PATH_CONFIGS__, $installerConnectionPeer);
	$webengineInstallerQaMode = basename($webengineConfigsPath) === 'webengine.qa.local.json';
	if(!file_exists($webengineConfigsPath)) throw new Exception('WebEngine CMS configuration file missing.');
	if(!is_readable($webengineConfigsPath)) throw new Exception('WebEngine CMS configuration file is not readable.');
	if(!is_writable($webengineConfigsPath)) throw new Exception('WebEngine CMS configuration file is not writable.');

	$webengineConfigsFile = file_get_contents($webengineConfigsPath);
	$installerState = WebEngineInstallerState::classifyConfiguration($webengineConfigsFile);
	if($installerState === 'invalid') throw new Exception('WebEngine CMS configuration file is invalid.');
	if($installerState === 'installed') throw new Exception('WebEngine CMS installation is complete, it is recommended to rename or delete this directory.');
	$webengineInstallConfig = json_decode($webengineConfigsFile, true);
	if(!is_array($webengineInstallConfig) || json_last_error() !== JSON_ERROR_NONE) throw new Exception('WebEngine CMS configuration file is invalid.');

	$webengineDefaultConfigsPath = __PATH_CONFIGS__.WEBENGINE_DEFAULT_CONFIGURATION_FILE;
	if(!file_exists($webengineDefaultConfigsPath)) throw new Exception('WebEngine CMS default configuration file missing.');
	if(!is_readable($webengineDefaultConfigsPath)) throw new Exception('WebEngine CMS default configuration file is not readable.');
	$webengineDefaultConfigsFile = file_get_contents($webengineDefaultConfigsPath);
	if(!$webengineDefaultConfigsFile) throw new Exception('WebEngine CMS default configuration file could not be loaded.');
	$webengineDefaultConfig = json_decode($webengineDefaultConfigsFile, true);
	if(!is_array($webengineDefaultConfig)) throw new Exception('WebEngine CMS default configuration file could not be decoded.');
	if($webengineInstallerQaMode) $webengineDefaultConfig = array_replace($webengineDefaultConfig, $webengineInstallConfig);

	if(!@include_once(__PATH_INCLUDES__ . 'functions.php')) throw new Exception('Could not load WebEngine CMS functions.');
	if(!@include_once(__PATH_INCLUDES__ . 'classes/class.admincpauth.php')) throw new Exception('Could not load AdminCP authentication support.');
	if(!@include_once(__PATH_CLASSES__ . 'class.validator.php')) throw new Exception('Could not load WebEngine CMS validator library.');
	if(!@include_once(__PATH_CLASSES__ . 'class.database.php')) throw new Exception('Could not load WebEngine CMS database library.');
	if(!@include_once(__PATH_CONFIGS__ . 'compatibility.php')) throw new Exception('Could not load WebEngine CMS files compatibility.');
	if(!@include_once(__PATH_CONFIGS__ . 'timezone.php')) throw new Exception('Could not load WebEngine CMS timezone.');

	$writablePaths = loadJsonFile(__PATH_CONFIGS__.WEBENGINE_WRITABLE_PATHS_FILE);
	if(!is_array($writablePaths)) throw new Exception('Could not load WebEngine CMS writable paths list.');

	if(!isset($_SESSION['install_cstep'])) {
		$_SESSION['install_cstep'] = 0;
	}
	if(!isset($_SESSION['install_csrf_token'])) {
		$_SESSION['install_csrf_token'] = bin2hex(random_bytes(32));
	}

	function stepListSidebar() {
		global $install;
		if(is_array($install['step_list'])) {
			echo '<ul class="list-group">';
			foreach($install['step_list'] as $key => $row) {
				if($key == $_SESSION['install_cstep']) {
					echo '<li class="list-group-item active">'.$row[1].'</li>';
					continue;
				}
				echo '<li class="list-group-item">'.$row[1].'</li>';
			}
			echo '</ul>';
		}
		if($_SESSION['install_cstep'] > 0) {
			echo '<form method="post" action="'.htmlspecialchars(__INSTALL_URL__ . 'install.php', ENT_QUOTES, 'UTF-8').'">';
			echo '<input type="hidden" name="action" value="restart">';
			echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
			echo '<button type="submit" class="btn btn-danger">Reiniciar instalación</button>';
			echo '</form>';
		}
	}

	if(isset($_POST['action']) && is_string($_POST['action'])) {
		if($_POST['action'] == 'restart') {
			if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'install_csrf_token')) {
				http_response_code(400);
				die('Token de seguridad no válido.');
			}
			# restart install process
			webengineDestroySession();
			header('Location: install.php');
			die();
		}
	}

} catch (Exception $ex) {
	die($ex->getMessage());
}
