<?php

$testRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'webengine-cron-runtime-' . bin2hex(random_bytes(8));
$configPath = $testRoot . DIRECTORY_SEPARATOR . 'config';
$cronPath = $testRoot . DIRECTORY_SEPARATOR . 'cron';
$runtimeLock = $configPath . DIRECTORY_SEPARATOR . 'cron_runtime.lock';
$statusLock = $configPath . DIRECTORY_SEPARATOR . 'cron_runtime_status.lock';
$statusPath = $configPath . DIRECTORY_SEPARATOR . 'cron_runtime_status.json';
$firstLock = false;

if(!mkdir($testRoot, 0700) || !mkdir($configPath, 0700) || !mkdir($cronPath, 0700)) {
	throw new RuntimeException('No se pudo preparar el fixture local de Cron.');
}

try {
	define('__PATH_CONFIGS__', $configPath . DIRECTORY_SEPARATOR);
	define('__PATH_CRON__', $cronPath . DIRECTORY_SEPARATOR);
	if(file_put_contents($cronPath . DIRECTORY_SEPARATOR . 'fixture.php', "<?php return;\n") === false) {
		throw new RuntimeException('No se pudo crear el archivo sintético de Cron.');
	}
	require_once __DIR__ . '/../includes/functions.php';

	foreach(array('webengineAcquireCronLock', 'webengineReleaseCronLock', 'webengineCronFilePath', 'webengineRecordCronRunStatus', 'webengineReadCronRunStatus') as $functionName) {
		if(!function_exists($functionName)) throw new RuntimeException('Falta el helper de runtime Cron: ' . $functionName);
	}
	$expectedCronPath = realpath($cronPath . DIRECTORY_SEPARATOR . 'fixture.php');
	if($expectedCronPath === false || webengineCronFilePath('fixture.php') !== $expectedCronPath) {
		throw new RuntimeException('No se resolvió el archivo Cron permitido.');
	}
	if(webengineCronFilePath('../fixture.php') !== false || webengineCronFilePath('cron.php') !== false) {
		throw new RuntimeException('Se permitió una ruta Cron no válida.');
	}

	$firstLock = webengineAcquireCronLock();
	if(!is_resource($firstLock)) throw new RuntimeException('No se adquirió el lock Cron sintético.');
	if(webengineAcquireCronLock() !== false) throw new RuntimeException('Se permitió una ejecución Cron concurrente.');
	if(!webengineReleaseCronLock($firstLock)) throw new RuntimeException('No se liberó el lock Cron sintético.');
	$firstLock = false;

	if(!webengineRecordCronRunStatus('fixture.php', 'running') || !webengineRecordCronRunStatus('fixture.php', 'success')) {
		throw new RuntimeException('No se pudo escribir el estado Cron sintético.');
	}
	$status = webengineReadCronRunStatus();
	if(!is_array($status) || !isset($status['fixture.php']['status'], $status['fixture.php']['last_success']) || $status['fixture.php']['status'] !== 'success') {
		throw new RuntimeException('No se pudo verificar el estado Cron sintético.');
	}
	echo 'Runtime Cron: helpers, contención, lock exclusivo y estado persistido verificados.' . PHP_EOL;
} finally {
	if(is_resource($firstLock)) webengineReleaseCronLock($firstLock);
	foreach(array($statusPath, $runtimeLock, $statusLock, $cronPath . DIRECTORY_SEPARATOR . 'fixture.php') as $filePath) {
		if(is_file($filePath) && !is_link($filePath)) @unlink($filePath);
	}
	foreach(array($cronPath, $configPath, $testRoot) as $directoryPath) {
		if(is_dir($directoryPath) && !is_link($directoryPath)) @rmdir($directoryPath);
	}
}
