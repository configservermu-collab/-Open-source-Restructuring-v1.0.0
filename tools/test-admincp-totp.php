<?php

require_once __DIR__ . '/../includes/classes/class.admincpauth.php';

$authEntrySource = file_get_contents(__DIR__ . '/../admincp/auth.php');
if(!is_string($authEntrySource)
	|| strpos($authEntrySource, "elseif(!AdminCPAuth::logEvent(\$username, 'setup_success'))") === false
	|| strpos($authEntrySource, "elseif(!AdminCPAuth::logEvent(\$username, 'login_success'))") === false) {
	throw new RuntimeException('El acceso AdminCP debe exigir persistencia de los eventos de autenticación correcta.');
}

function fixtureBase32Encode($bytes) {
	$alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$encoded = '';
	$buffer = 0;
	$bits = 0;
	foreach(unpack('C*', $bytes) as $byte) {
		$buffer = ($buffer << 8) | $byte;
		$bits += 8;
		while($bits >= 5) {
			$bits -= 5;
			$encoded .= $alphabet[($buffer >> $bits) & 31];
			$buffer &= (1 << $bits) - 1;
		}
	}
	if($bits > 0) $encoded .= $alphabet[($buffer << (5 - $bits)) & 31];
	return $encoded;
}

function fixtureTotp($secret, $timestamp) {
	$counter = (int)floor($timestamp / 30);
	$counterBytes = pack('N2', ($counter >> 32) & 0xffffffff, $counter & 0xffffffff);
	$digest = hash_hmac('sha1', $counterBytes, $secret, true);
	$position = ord($digest[19]) & 0x0f;
	$number = unpack('N', substr($digest, $position, 4));
	return sprintf('%06d', ($number[1] & 0x7fffffff) % 1000000);
}

$secretBytes = '12345678901234567890';
$secret = fixtureBase32Encode($secretBytes);
$rfcCode = fixtureTotp($secretBytes, 59);
if($rfcCode !== '287082' || !AdminCPAuth::verifyTotpSecret($secret, $rfcCode, 59)) {
	fwrite(STDERR, "El vector RFC 6238 SHA-1 no coincide.\n");
	exit(1);
}

$timestamp = 1700000000;
$code = fixtureTotp($secretBytes, $timestamp);

if(!AdminCPAuth::verifyTotpSecret($secret, $code, $timestamp)) {
	fwrite(STDERR, "Se rechazo el codigo TOTP sintetico valido.\n");
	exit(1);
}
if(!AdminCPAuth::verifyTotpSecret($secret, $code, $timestamp + 30)) {
	fwrite(STDERR, "Se rechazo la ventana TOTP adyacente configurada.\n");
	exit(1);
}
if(AdminCPAuth::verifyTotpSecret($secret, $code, $timestamp + 60)) {
	fwrite(STDERR, "Se acepto un codigo TOTP fuera de la ventana permitida.\n");
	exit(1);
}
if(AdminCPAuth::verifyTotpSecret($secret, '12x456', $timestamp)) {
	fwrite(STDERR, "Se acepto un codigo TOTP malformado.\n");
	exit(1);
}

$fixtureDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'webengine-admincp-auth-' . bin2hex(random_bytes(8));
if(!mkdir($fixtureDirectory, 0700)) {
	fwrite(STDERR, "No se pudo crear el directorio temporal de autenticacion.\n");
	exit(1);
}
define('__PATH_LOGS__', $fixtureDirectory . DIRECTORY_SEPARATOR);
$authPath = $fixtureDirectory . DIRECTORY_SEPARATOR . AdminCPAuth::FILE_NAME;
$logPath = $fixtureDirectory . DIRECTORY_SEPARATOR . 'admincp_auth.log';
$logTargetPath = $fixtureDirectory . DIRECTORY_SEPARATOR . 'log-target.txt';
$permissionModeVerified = false;
try {
	$setupSecretBytes = random_bytes(20);
	$setupSecret = fixtureBase32Encode($setupSecretBytes);
	$now = time();
	$setupCode = fixtureTotp($setupSecretBytes, $now);
	$password = 'Fixture-password-836!';
	if(!AdminCPAuth::createUser('FixtureAdmin', $password, $setupSecret, $setupCode, $authPath)) {
		throw new RuntimeException('No se pudo persistir el usuario de fixture.');
	}
	$userData = AdminCPAuth::getUser('FixtureAdmin', $authPath);
	$storedContents = file_get_contents($authPath);
	if(!is_array($userData) || !isset($userData['password_hash']) || !password_verify($password, $userData['password_hash']) || !is_string($storedContents) || strpos($storedContents, $password) !== false) {
		throw new RuntimeException('La contraseña no quedó guardada como hash.');
	}
	if(!AdminCPAuth::verifyPassword('FixtureAdmin', $password, $authPath)
		|| AdminCPAuth::verifyPassword('FixtureAdmin', $password . str_repeat('x', 80), $authPath)
		|| AdminCPAuth::verifyPassword('FixtureAdmin', 'short', $authPath)) {
		throw new RuntimeException('La verificación de contraseña no aplicó los límites del alta.');
	}
	if(DIRECTORY_SEPARATOR !== '\\') {
		$fileMode = fileperms($authPath);
		if(!is_int($fileMode) || ($fileMode & 0777) !== 0600) throw new RuntimeException('El archivo de autenticacion no tiene permisos 0600.');
		$permissionModeVerified = true;
	}
	$nextCode = fixtureTotp($setupSecretBytes, $now + 30);
	if(!AdminCPAuth::consumeTotp('FixtureAdmin', $nextCode, $authPath) || AdminCPAuth::consumeTotp('FixtureAdmin', $nextCode, $authPath)) {
		throw new RuntimeException('El TOTP no se consumio de forma idempotente.');
	}
	$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
	$symlinkRejected = false;
	if(file_put_contents($logTargetPath, 'safe fixture') === false) throw new RuntimeException('No se pudo preparar el destino de log sintético.');
	if(@symlink($logTargetPath, $logPath)) {
		if(AdminCPAuth::logEvent('FixtureAdmin', 'login_success') || file_get_contents($logTargetPath) !== 'safe fixture') {
			throw new RuntimeException('El logger escribió a través de un enlace simbólico.');
		}
		$symlinkRejected = true;
		unlink($logPath);
	}
	if(!AdminCPAuth::logEvent('FixtureAdmin', 'login_success')) throw new RuntimeException('No se pudo persistir el evento de autenticación sintético.');
	$logContents = file_get_contents($logPath);
	if(!is_string($logContents) || strpos($logContents, "login_success\tFixtureAdmin\t203.0.113.10") === false || strpos($logContents, $password) !== false || strpos($logContents, $setupSecret) !== false) {
		throw new RuntimeException('El log no conservó el evento esperado o expuso datos de autenticación.');
	}
	if(DIRECTORY_SEPARATOR !== '\\') {
		$logMode = fileperms($logPath);
		if(!is_int($logMode) || ($logMode & 0777) !== 0600) throw new RuntimeException('El log de autenticación no tiene permisos 0600.');
	}
} finally {
	if(is_file($authPath)) unlink($authPath);
	if(is_file($authPath . '.lock')) unlink($authPath . '.lock');
	if(is_file($logPath) || is_link($logPath)) unlink($logPath);
	if(is_file($logTargetPath)) unlink($logTargetPath);
	if(is_dir($fixtureDirectory) && count(scandir($fixtureDirectory)) === 2) rmdir($fixtureDirectory);
}

echo 'TOTP AdminCP: vector RFC, ventana temporal, rechazos, hash, repeticion y auditoria verificados';
echo $permissionModeVerified ? '; permisos 0600 verificados.' . PHP_EOL : '; modo POSIX omitido en Windows.' . PHP_EOL;
if($symlinkRejected) echo 'Logger AdminCP: enlace simbólico rechazado.' . PHP_EOL;
else echo 'Logger AdminCP: prueba de enlace simbólico omitida por permisos del sistema.' . PHP_EOL;
