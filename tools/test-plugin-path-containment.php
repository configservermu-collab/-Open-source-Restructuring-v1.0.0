<?php

$testRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'webengine-plugin-path-test-' . bin2hex(random_bytes(8));
$pluginsRoot = $testRoot . DIRECTORY_SEPARATOR . 'plugins';
$outsideDirectory = $testRoot . DIRECTORY_SEPARATOR . 'outside';
$pluginDirectory = $pluginsRoot . DIRECTORY_SEPARATOR . 'demo';
$nestedDirectory = $pluginDirectory . DIRECTORY_SEPARATOR . 'nested';
$validFile = $nestedDirectory . DIRECTORY_SEPARATOR . 'loader.php';
$outsideFile = $outsideDirectory . DIRECTORY_SEPARATOR . 'outside.php';
$fileSymlink = $nestedDirectory . DIRECTORY_SEPARATOR . 'escape.php';
$folderSymlink = $pluginsRoot . DIRECTORY_SEPARATOR . 'external';

if(!mkdir($testRoot) || !mkdir($pluginsRoot) || !mkdir($outsideDirectory) || !mkdir($pluginDirectory) || !mkdir($nestedDirectory)) {
	fwrite(STDERR, "No se pudo crear el directorio temporal de prueba.\n");
	exit(1);
}
define('__PATH_PLUGINS__', $pluginsRoot . DIRECTORY_SEPARATOR);
require_once __DIR__ . '/../includes/functions.php';

$exitCode = 0;
try {
	if(file_put_contents($validFile, "<?php return true;\n") === false || file_put_contents($outsideFile, "<?php return false;\n") === false) {
		throw new RuntimeException('No se pudieron crear los archivos de prueba.');
	}
	if(webenginePluginDirectoryPath('demo') === false || webenginePluginFilePath('demo', 'nested/loader.php') === false) {
		throw new RuntimeException('Se rechazo una carpeta o archivo valido dentro del plugin.');
	}
	foreach(array('../outside', 'demo/../outside', '.', '..') as $folder) {
		if(webenginePluginDirectoryPath($folder) !== false) throw new RuntimeException('Se acepto una carpeta fuera de plugins/.');
	}
	foreach(array('../outside.php', 'nested/../../outside.php', '/outside.php', 'nested\\loader.php', 'nested/../nested/loader.php') as $file) {
		if(webenginePluginFilePath('demo', $file) !== false) throw new RuntimeException('Se acepto una ruta de archivo no permitida.');
	}
	if(@symlink($outsideFile, $fileSymlink) && webenginePluginFilePath('demo', 'nested/escape.php') !== false) {
		throw new RuntimeException('Se acepto un enlace de archivo fuera de plugins/.');
	}
	if(@symlink($outsideDirectory, $folderSymlink) && webenginePluginDirectoryPath('external') !== false) {
		throw new RuntimeException('Se acepto una carpeta de plugin enlazada fuera de plugins/.');
	}
	echo "Rutas de plugins: contención, traversal y enlaces simbólicos verificados.\n";
} catch(Throwable $exception) {
	fwrite(STDERR, $exception->getMessage() . "\n");
	$exitCode = 1;
} finally {
	if(is_link($folderSymlink)) @unlink($folderSymlink);
	foreach(array($fileSymlink, $validFile, $outsideFile) as $path) if(is_file($path) || is_link($path)) @unlink($path);
	foreach(array($nestedDirectory, $pluginDirectory, $outsideDirectory, $pluginsRoot, $testRoot) as $path) if(is_dir($path)) @rmdir($path);
}

exit($exitCode);
