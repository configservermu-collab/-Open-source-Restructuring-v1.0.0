<?php

$testRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'webengine-cron-setup-lock-' . bin2hex(random_bytes(8));
if(!mkdir($testRoot, 0700)) throw new RuntimeException('No se pudo crear el directorio temporal de prueba.');
$firstLock = null;
$secondLock = null;
$releasedLock = null;

try {
	define('__PATH_CONFIGS__', $testRoot . DIRECTORY_SEPARATOR);
	require_once __DIR__ . '/../includes/classes/class.cpanelcronapi.php';
	$apiSource = file_get_contents(__DIR__ . '/../includes/classes/class.cpanelcronapi.php');
	$listValidationPosition = is_string($apiSource) ? strpos($apiSource, 'if(!isset($existing[\'data\']) || !is_array($existing[\'data\']))') : false;
	$addLinePosition = is_string($apiSource) ? strpos($apiSource, 'self::call($host, $addresses[0], $username, $apiToken, \'add_line\'') : false;
	if($listValidationPosition === false || $addLinePosition === false || $listValidationPosition > $addLinePosition) {
		throw new RuntimeException('La respuesta de listcron debe validarse antes de crear la tarea.');
	}
	$lockMethod = new ReflectionMethod('WebEngineCpanelCronApi', 'acquireSetupLock');
	$firstLock = $lockMethod->invoke(null);
	if(!is_resource($firstLock)) throw new RuntimeException('No se obtuvo el primer lock de prueba.');

	if(DIRECTORY_SEPARATOR !== '\\') {
		$mode = @fileperms($testRoot . DIRECTORY_SEPARATOR . 'cpanel_cron_setup.lock');
		if(!is_int($mode) || (($mode & 0777) !== 0600)) throw new RuntimeException('El lock de prueba no quedó en modo 0600.');
	}

	$secondRequestRejected = false;
	try {
		$secondLock = $lockMethod->invoke(null);
		if(is_resource($secondLock)) {
			@flock($secondLock, LOCK_UN);
			fclose($secondLock);
		}
	} catch(ReflectionException $exception) {
		throw $exception;
	} catch(Throwable $exception) {
		$secondRequestRejected = strpos($exception->getMessage(), 'Otra solicitud') !== false;
	}
	if(!$secondRequestRejected) throw new RuntimeException('Se permitió una segunda configuración concurrente.');

	@flock($firstLock, LOCK_UN);
	fclose($firstLock);
	$releasedLock = $lockMethod->invoke(null);
	if(!is_resource($releasedLock)) throw new RuntimeException('No se pudo adquirir el lock después de liberarlo.');
	@flock($releasedLock, LOCK_UN);
	fclose($releasedLock);
	echo 'Lock de configuración Cron: modo privado, exclusión y liberación verificados.' . PHP_EOL;
} finally {
	foreach(array($firstLock, $secondLock, $releasedLock) as $openLock) {
		if(is_resource($openLock)) {
			@flock($openLock, LOCK_UN);
			fclose($openLock);
		}
	}
	$lockPath = $testRoot . DIRECTORY_SEPARATOR . 'cpanel_cron_setup.lock';
	if(is_file($lockPath) && !is_link($lockPath)) @unlink($lockPath);
	if(is_dir($testRoot) && !is_link($testRoot)) @rmdir($testRoot);
}
