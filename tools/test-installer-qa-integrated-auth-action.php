<?php

if(!class_exists('WebEngineInstallerDatabase')) {
	class WebEngineInstallerDatabase {
		public static function isDriverAvailable($driver) {
			return (string)$driver === '2';
		}

		public static function uniqueDatabaseNames($primary, $secondary = null) {
			if(!is_string($primary) || $primary === '' || ($secondary !== null && !is_string($secondary))) return false;
			return $secondary !== null && $secondary !== '' && $secondary !== $primary
				? array($primary, $secondary)
				: array($primary);
		}
	}
}

if(!class_exists('dB')) {
	class dB {
		public $dead = false;

		public function __construct($host, $port, $database, $user, $password, $driver, $integratedAuth = false) {
			$GLOBALS['installerFixtureConnections'][] = array($host, $port, $database, $user, $password, $driver, $integratedAuth);
		}
	}
}

function webengineIsWindowsIntegratedAuthEnabled($config = null) {
	return isset($GLOBALS['installerFixtureIntegratedAuth']) && $GLOBALS['installerFixtureIntegratedAuth'] === true;
}

function webengineValidateCsrf($token, $key = 'csrf_token') {
	return is_string($token) && hash_equals('synthetic-installer-csrf-token', $token);
}

function webengineCsrfToken($key = 'csrf_token') {
	return 'synthetic-installer-csrf-token';
}

function installerFixtureRunWorker($workerMode) {
	define('access', 'install');
	$GLOBALS['installerFixtureConnections'] = array();
	$GLOBALS['installerFixtureIntegratedAuth'] = true;
	$GLOBALS['installerFixtureMode'] = $workerMode;
	$install = array('PDO_PWD_ENCRYPT' => array('none', 'sha256'));
	$webengineInstallerQaMode = $workerMode !== 'qa-disabled';
	$webengineInstallConfig = array(
		'SQL_DB_HOST' => '127.0.0.1',
		'SQL_DB_PORT' => '1433',
		'SQL_DB_NAME' => 'SyntheticPrimary',
		'SQL_USE_2_DB' => false,
		'SQL_PASSWORD_ENCRYPTION' => 'none',
		'SQL_SHA256_SALT' => '',
	);
	$_SESSION = array(
		'install_cstep' => 1,
		'install_csrf_token' => 'synthetic-installer-csrf-token',
	);
	$_POST = array(
		'install_step_2_qa_local_submit' => '1',
		'csrf_token' => $workerMode === 'invalid-csrf' ? 'invalid-synthetic-token' : 'synthetic-installer-csrf-token',
	);
	register_shutdown_function(function() {
		$connections = isset($GLOBALS['installerFixtureConnections']) ? $GLOBALS['installerFixtureConnections'] : array();
		$connection = isset($connections[0]) ? $connections[0] : array();
		$mode = isset($GLOBALS['installerFixtureMode']) ? $GLOBALS['installerFixtureMode'] : '';
		if($mode === 'invalid-csrf' || $mode === 'qa-disabled') {
			$blocked = isset($_SESSION['install_cstep']) && $_SESSION['install_cstep'] === 1
				&& count($connections) === 0 && !isset($_SESSION['install_sql_integrated_auth']);
			if($blocked) {
				echo 'QA_INTEGRATED_AUTH_' . strtoupper(str_replace('-', '_', $mode)) . "_BLOCKED\n";
				return;
			}
			echo "QA_INTEGRATED_AUTH_GUARD_FAILED\n";
			exit(1);
		}
		$valid = isset($_SESSION['install_cstep']) && $_SESSION['install_cstep'] === 2
			&& isset($_SESSION['install_sql_integrated_auth']) && $_SESSION['install_sql_integrated_auth'] === true
			&& count($connections) === 1 && count($connection) === 7
			&& $connection[2] === 'SyntheticPrimary' && $connection[3] === '' && $connection[4] === ''
			&& (string)$connection[5] === '2' && $connection[6] === true;
		if($valid) {
			echo "QA_INTEGRATED_AUTH_ACTION_OK\n";
			return;
		}
		echo "QA_INTEGRATED_AUTH_ACTION_FAILED\n";
		exit(1);
	});
	ob_start();
	include __DIR__ . '/../install/install_step_2.php';
	ob_end_clean();
	return 0;
}

if(isset($argv[1]) && strpos($argv[1], '--worker-') === 0) {
	$workerMode = substr($argv[1], strlen('--worker-'));
	exit(installerFixtureRunWorker($workerMode));
}

if(DIRECTORY_SEPARATOR !== '\\') {
	echo "Acción del instalador QA omitida fuera de Windows.\n";
	exit(0);
}
if(!function_exists('proc_open')) throw new RuntimeException('proc_open no está disponible para el fixture aislado.');

function installerFixtureRunChild($mode, $expectedOutput) {
	$command = escapeshellarg(PHP_BINARY) . ' -d error_reporting=-1 -d display_errors=1 '
		. escapeshellarg(__FILE__) . ' --worker-' . escapeshellarg($mode);
	$descriptors = array(
		0 => array('pipe', 'r'),
		1 => array('pipe', 'w'),
		2 => array('pipe', 'w'),
	);
	$pipes = array();
	$process = proc_open($command, $descriptors, $pipes, dirname(__DIR__));
	if(!is_resource($process)) throw new RuntimeException('No se pudo iniciar el proceso PHP sintético.');
	fclose($pipes[0]);
	$stdout = stream_get_contents($pipes[1]);
	$stderr = stream_get_contents($pipes[2]);
	fclose($pipes[1]);
	fclose($pipes[2]);
	$exitCode = proc_close($process);
	if($exitCode !== 0 || !is_string($stdout) || strpos($stdout, trim($expectedOutput)) === false) {
		if(is_string($stderr) && trim($stderr) !== '') throw new RuntimeException('Falló el proceso hijo del fixture QA integrado.');
		throw new RuntimeException('El handler QA no cumplió el caso sintético ' . $mode . '.');
	}
}

installerFixtureRunChild('success', "QA_INTEGRATED_AUTH_ACTION_OK\n");
installerFixtureRunChild('invalid-csrf', "QA_INTEGRATED_AUTH_INVALID_CSRF_BLOCKED\n");
installerFixtureRunChild('qa-disabled', "QA_INTEGRATED_AUTH_QA_DISABLED_BLOCKED\n");
echo "Acción del instalador QA: éxito simulado; CSRF inválido y QA desactivado bloqueados.\n";
