<?php

$testRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'webengine-password-recovery-' . bin2hex(random_bytes(8));
if(!mkdir($testRoot, 0700)) throw new RuntimeException('No se pudo crear el directorio temporal de prueba.');

try {
	define('__PATH_CONFIGS__', $testRoot . DIRECTORY_SEPARATOR);
	require_once __DIR__ . '/../includes/classes/class.passwordrecovery.php';

	$email = 'recovery-fixture@example.test';
	$ipAddress = '192.0.2.31';
	for($attempt = 0; $attempt < PasswordRecoveryStore::MAX_PAIR_REQUESTS; $attempt++) {
		if(!PasswordRecoveryStore::allowRequest($ipAddress, $email)) throw new RuntimeException('El límite de solicitudes rechazó un intento permitido.');
	}
	$contactIp = '192.0.2.32';
	for($attempt = 0; $attempt < PasswordRecoveryStore::MAX_CONTACT_REQUESTS; $attempt++) {
		if(!PasswordRecoveryStore::allowContactRequest($contactIp)) throw new RuntimeException('El límite de contacto rechazó un intento permitido.');
	}
	if(PasswordRecoveryStore::allowContactRequest($contactIp)) throw new RuntimeException('El límite de contacto permitió demasiados mensajes por IP.');
	if(!PasswordRecoveryStore::allowRequest('192.0.2.33', $email)) throw new RuntimeException('El límite de contacto alteró el contador de recuperación de otra IP.');
	$contactSource = file_get_contents(__DIR__ . '/../modules/contact.php');
	if(!is_string($contactSource) || strpos($contactSource, 'webengineValidateCsrf(') === false
		|| strpos($contactSource, 'name="csrf_token"') === false
		|| strpos($contactSource, 'PasswordRecoveryStore::allowContactRequest($clientIp)') === false) {
		throw new RuntimeException('El formulario de contacto debe validar CSRF y limitar envíos por IP.');
	}
	if(PasswordRecoveryStore::allowRequest($ipAddress, $email)) throw new RuntimeException('Se permitió superar el límite por IP y correo.');

	for($attempt = 0; $attempt < PasswordRecoveryStore::MAX_IP_REQUESTS - PasswordRecoveryStore::MAX_PAIR_REQUESTS; $attempt++) {
		$otherEmail = 'recovery-' . $attempt . '@example.test';
		if(!PasswordRecoveryStore::allowRequest($ipAddress, $otherEmail)) throw new RuntimeException('El límite por IP se alcanzó antes de tiempo.');
	}
	if(PasswordRecoveryStore::allowRequest($ipAddress, 'recovery-ip-limit@example.test')) throw new RuntimeException('Se permitió superar el límite por IP.');

	$firstToken = PasswordRecoveryStore::issue(42);
	if(!is_string($firstToken) || strlen($firstToken) !== 64 || !PasswordRecoveryStore::isValid($firstToken)) {
		throw new RuntimeException('El token emitido no tiene formato válido o no se puede validar.');
	}
	$secondToken = PasswordRecoveryStore::issue(42);
	if(!is_string($secondToken) || !PasswordRecoveryStore::isValid($secondToken) || PasswordRecoveryStore::isValid($firstToken)) {
		throw new RuntimeException('Un token nuevo no invalidó el token anterior de la misma cuenta.');
	}
	if(PasswordRecoveryStore::consume($secondToken) !== 42 || PasswordRecoveryStore::isValid($secondToken)) {
		throw new RuntimeException('El token no se consumió de forma única.');
	}
	if(PasswordRecoveryStore::consume($secondToken) !== false) throw new RuntimeException('Se aceptó el segundo consumo del mismo token.');

	$storePath = $testRoot . DIRECTORY_SEPARATOR . PasswordRecoveryStore::FILE_NAME;
	$storedContent = @file_get_contents($storePath);
	if(!is_string($storedContent) || strpos($storedContent, $firstToken) !== false || strpos($storedContent, $secondToken) !== false || strpos($storedContent, $email) !== false || strpos($storedContent, $ipAddress) !== false || strpos($storedContent, $contactIp) !== false) {
		throw new RuntimeException('El almacenamiento privado contiene datos de recuperación en claro.');
	}
	if(DIRECTORY_SEPARATOR !== '\\') {
		$mode = @fileperms($storePath);
		if(!is_int($mode) || (($mode & 0777) !== 0600)) throw new RuntimeException('El estado de recuperación no quedó en modo 0600.');
	}
	$outsidePath = $testRoot . DIRECTORY_SEPARATOR . 'outside.json';
	$outsideContent = '{"tokens":{},"limits":{}}';
	if(file_put_contents($outsidePath, $outsideContent) === false) throw new RuntimeException('No se pudo crear el archivo externo de prueba.');
	@chmod($outsidePath, 0600);
	$lockPath = $storePath . '.lock';
	if(is_link($lockPath)) @unlink($lockPath);
	elseif(is_file($lockPath)) @unlink($lockPath);
	$lockSymlinkChecked = false;
	if(function_exists('symlink') && @symlink($outsidePath, $lockPath)) {
		$lockSymlinkChecked = true;
		if(PasswordRecoveryStore::allowRequest('192.0.2.99', 'symlink-lock@example.test') || file_get_contents($outsidePath) !== $outsideContent) {
			throw new RuntimeException('Se aceptó o modificó el destino de un lock simbólico.');
		}
		@unlink($lockPath);
	}
	if(is_link($storePath)) @unlink($storePath);
	elseif(is_file($storePath)) @unlink($storePath);
	$dataSymlinkChecked = false;
	if(function_exists('symlink') && @symlink($outsidePath, $storePath)) {
		$dataSymlinkChecked = true;
		if(PasswordRecoveryStore::isValid(str_repeat('a', 64)) || file_get_contents($outsidePath) !== $outsideContent) {
			throw new RuntimeException('Se leyó o modificó el destino de un archivo de estado simbólico.');
		}
		@unlink($storePath);
	}

	echo 'Recuperación/contacto: límites por IP, CSRF, reemplazo de token, consumo único, almacenamiento privado y enlaces simbólicos ' . (($lockSymlinkChecked && $dataSymlinkChecked) ? 'rechazados.' : 'omitidos por permisos del sistema.') . PHP_EOL;
} finally {
	foreach(array('password_recovery.json', 'password_recovery.json.lock') as $filename) {
		$path = $testRoot . DIRECTORY_SEPARATOR . $filename;
		if(is_link($path) || is_file($path)) @unlink($path);
	}
	$outsidePath = $testRoot . DIRECTORY_SEPARATOR . 'outside.json';
	if(is_file($outsidePath) && !is_link($outsidePath)) @unlink($outsidePath);
	if(is_dir($testRoot) && !is_link($testRoot)) @rmdir($testRoot);
}
