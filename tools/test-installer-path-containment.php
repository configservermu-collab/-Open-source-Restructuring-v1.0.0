<?php

require_once __DIR__ . '/../includes/classes/class.installerpaths.php';

$installerStepSource = file_get_contents(__DIR__ . '/../install/install_step_1.php');
$csrfValidationPosition = is_string($installerStepSource) ? strpos($installerStepSource, "webengineValidateCsrf(") : false;
$privateWriteCheckPosition = is_string($installerStepSource) ? strpos($installerStepSource, "canCreatePrivateFile(__PATH_CONFIGS__)") : false;
if($csrfValidationPosition === false || $privateWriteCheckPosition === false || $csrfValidationPosition >= $privateWriteCheckPosition) {
	throw new RuntimeException('La comprobación de escritura privada debe quedar tras el CSRF del POST.');
}

if(isset($argv[1]) && $argv[1] === '--reject-escape') {
	if(!isset($argv[2], $argv[3]) || WebEngineInstallerPaths::isContained($argv[2], $argv[3], true)) {
		throw new RuntimeException('La ruta externa o enlazada fue aceptada.');
	}
	echo 'Instalador: destino externo rechazado.' . PHP_EOL;
	exit(0);
}

$testRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'webengine-installer-path-test-' . bin2hex(random_bytes(8));
$includesRoot = $testRoot . DIRECTORY_SEPARATOR . 'includes';
$outsideRoot = $testRoot . DIRECTORY_SEPARATOR . 'outside';
$insideFile = $includesRoot . DIRECTORY_SEPARATOR . 'config.json';
$privateCheckDirectory = $testRoot . DIRECTORY_SEPARATOR . 'private-check';
$outsideFile = $outsideRoot . DIRECTORY_SEPARATOR . 'outside.json';
$linkPath = $includesRoot . DIRECTORY_SEPARATOR . 'linked';

if(!mkdir($testRoot, 0700)) throw new RuntimeException('No se pudo crear la raíz temporal de prueba.');

try {
	if(!mkdir($includesRoot, 0700) || !mkdir($outsideRoot, 0700) || !mkdir($privateCheckDirectory, 0700)) {
		throw new RuntimeException('No se pudo crear el árbol temporal de prueba.');
	}
	if(file_put_contents($insideFile, '{}') === false || file_put_contents($outsideFile, '{}') === false) {
		throw new RuntimeException('No se pudieron crear los archivos temporales.');
	}
	if(!WebEngineInstallerPaths::isContained($includesRoot, $insideFile)
		|| !WebEngineInstallerPaths::isContained($includesRoot, $includesRoot . DIRECTORY_SEPARATOR . 'pending.json', true)
		|| WebEngineInstallerPaths::isContained($includesRoot, $outsideFile)
		|| WebEngineInstallerPaths::isContained($includesRoot, $outsideRoot . DIRECTORY_SEPARATOR . 'pending.json', true)) {
		throw new RuntimeException('Falló la contención entre includes/ y una ruta externa.');
	}
	if(DIRECTORY_SEPARATOR !== '\\') {
		if(!WebEngineInstallerPaths::hasSafePrivateDirectoryPermissions($privateCheckDirectory)) {
			throw new RuntimeException('Se rechazaron permisos privados seguros en el directorio de prueba.');
		}
		if(@chmod($privateCheckDirectory, 0750) && !WebEngineInstallerPaths::hasSafePrivateDirectoryPermissions($privateCheckDirectory)) {
			throw new RuntimeException('Se rechazaron permisos 0750 del directorio privado.');
		}
		if(@chmod($privateCheckDirectory, 0755)) {
			if(WebEngineInstallerPaths::hasSafePrivateDirectoryPermissions($privateCheckDirectory)) {
			throw new RuntimeException('Se aceptó acceso de otros al directorio privado.');
			}
			@chmod($privateCheckDirectory, 0700);
		}
		if(@chmod($privateCheckDirectory, 0770)) {
			if(WebEngineInstallerPaths::hasSafePrivateDirectoryPermissions($privateCheckDirectory)) {
				throw new RuntimeException('Se aceptaron permisos de escritura grupal en el directorio privado.');
			}
			@chmod($privateCheckDirectory, 0700);
		}
		if(!WebEngineInstallerPaths::canCreatePrivateFile($privateCheckDirectory) || count(scandir($privateCheckDirectory)) !== 2) {
			throw new RuntimeException('La comprobación de archivo privado falló o dejó un temporal.');
		}
	}

	$linkChecked = false;
	if(@symlink($outsideRoot, $linkPath)) {
		$linkChecked = true;
		if(WebEngineInstallerPaths::isContained($includesRoot, $linkPath . DIRECTORY_SEPARATOR . 'pending.json', true)) {
			throw new RuntimeException('Se aceptó un destino por enlace simbólico fuera de includes/.');
		}
	}

	echo 'Instalador: rutas internas/exteriores verificadas; enlace simbólico ' . ($linkChecked ? 'rechazado.' : 'omitido por permisos del sistema.') . PHP_EOL;
} finally {
	if(is_link($linkPath)) @unlink($linkPath);
	foreach(array($insideFile, $outsideFile) as $path) if(is_file($path)) @unlink($path);
	if(is_dir($includesRoot)) @rmdir($includesRoot);
	if(is_dir($outsideRoot)) @rmdir($outsideRoot);
	if(is_dir($privateCheckDirectory)) @rmdir($privateCheckDirectory);
	if(is_dir($testRoot)) @rmdir($testRoot);
}
