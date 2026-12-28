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
?>
<h3>Requisitos del servidor web</h3>
<br />
<?php
echo '<div class="list-group">';

	$chk_1 = version_compare(PHP_VERSION, '8.6', '>=');
	$check_1 = ($chk_1 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'PHP 8.6 o superior';
		echo '<span class="pull-right">(PHP '.PHP_VERSION.') '.$check_1.'</span>';
	echo '</div>';

	$chk_3 = (extension_loaded('openssl') ? true : false);
	$check_3 = ($chk_3 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'Extensión OpenSSL';
		echo '<span class="pull-right">'.$check_3.'</span>';
	echo '</div>';
	
	$chk_4 = (extension_loaded('curl') ? true : false);
	$check_4 = ($chk_4 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'Extensión cURL';
		echo '<span class="pull-right">'.$check_4.'</span>';
	echo '</div>';
	
	$chk_11 = (extension_loaded('gd') ? true : false);
	$check_11 = ($chk_11 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'Extensión GD';
		echo '<span class="pull-right">'.$check_11.'</span>';
	echo '</div>';
	
	$chk_12 = (extension_loaded('xml') ? true : false);
	$check_12 = ($chk_12 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'Extensión XML';
		echo '<span class="pull-right">'.$check_12.'</span>';
	echo '</div>';

	$chk_5 = (extension_loaded('pdo') ? true : false);
	$check_5 = ($chk_5 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'PDO';
		echo '<span class="pull-right">'.$check_5.'</span>';
	echo '</div>';
	
	if($chk_5) {
		$chk_6 = WebEngineInstallerDatabase::isDriverAvailable('1');
		$check_6 = ($chk_6 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-warning">Opcional</span>');
		echo '<div class="list-group-item">';
			echo 'PDO DB-Library (pdo_dblib)';
			echo '<span class="pull-right">'.$check_6.'</span>';
		echo '</div>';

		$chk_8 = WebEngineInstallerDatabase::isDriverAvailable('2');
		$check_8 = ($chk_8 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-warning">Opcional</span>');
		echo '<div class="list-group-item">';
			echo 'PDO SQLSRV (pdo_sqlsrv; Windows/Linux según el hosting)';
			echo '<span class="pull-right">'.$check_8.'</span>';
		echo '</div>';
	}
	$chk_13 = WebEngineInstallerDatabase::isDriverAvailable('2') || WebEngineInstallerDatabase::isDriverAvailable('1');
	$check_13 = ($chk_13 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'Controlador PDO de SQL Server (pdo_sqlsrv o pdo_dblib)';
		echo '<span class="pull-right">'.$check_13.'</span>';
	echo '</div>';
	
	$chk_9 = (extension_loaded('json') ? true : false);
	$check_9 = ($chk_9 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'JSON';
		echo '<span class="pull-right">'.$check_9.'</span>';
	echo '</div>';
	$chk_14 = function_exists('simplexml_load_file');
	$check_14 = ($chk_14 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'SimpleXML para configurar módulos';
		echo '<span class="pull-right">'.$check_14.'</span>';
	echo '</div>';
	$chk_15 = extension_loaded('mbstring');
	$check_15 = ($chk_15 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'Extensión Multibyte String (mbstring)';
		echo '<span class="pull-right">'.$check_15.'</span>';
	echo '</div>';
	$chk_16 = extension_loaded('iconv');
	$check_16 = ($chk_16 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'Extensión iconv';
		echo '<span class="pull-right">'.$check_16.'</span>';
	echo '</div>';
	$chk_17 = class_exists('DOMDocument');
	$check_17 = ($chk_17 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'Extensión DOM para procesar HTML';
		echo '<span class="pull-right">'.$check_17.'</span>';
	echo '</div>';
	$chk_18 = function_exists('chmod');
	$check_18 = ($chk_18 ? '<span class="label label-success">Correcto</span>' : '<span class="label label-danger">Revisar</span>');
	echo '<div class="list-group-item">';
		echo 'Disponibilidad de chmod para archivos privados';
		echo '<span class="pull-right">'.$check_18.'</span>';
	echo '</div>';
	$protectedAccessFiles = array(
		'includes/.htaccess' => __PATH_INCLUDES__ . '.htaccess',
		'admincp/modules/.htaccess' => __ROOT_DIR__ . 'admincp/modules/.htaccess',
		'install/sql/.htaccess' => __ROOT_DIR__ . 'install/sql/.htaccess',
	);
	$chk_10_ok = true;
	foreach($protectedAccessFiles as $protectedAccessLabel => $protectedAccessFile) {
		$protectedAccessRules = (is_file($protectedAccessFile) && is_readable($protectedAccessFile)) ? file_get_contents($protectedAccessFile) : false;
		$protectedAccessOk = is_string($protectedAccessRules) && preg_match('/^\s*(?:deny\s+from\s+all|require\s+all\s+denied)\s*$/im', $protectedAccessRules) === 1;
		if(!$protectedAccessOk) $chk_10_ok = false;
		$protectedAccessStatus = ($protectedAccessOk ? '<span class="label label-warning">Verificar en servidor</span>' : '<span class="label label-danger">Revisar</span>');
		echo '<div class="list-group-item">';
			echo 'Reglas de protección presentes (el acceso HTTP efectivo no se confirma) en '.$protectedAccessLabel;
			echo '<span class="pull-right">'.$protectedAccessStatus.'</span>';
		echo '</div>';
	}
	
echo '</div>';

echo '<h3>Permisos de archivos y directorios</h3>';
$hasIssues = !($chk_1 && $chk_3 && $chk_4 && $chk_11 && $chk_12 && $chk_5 && $chk_9 && $chk_10_ok && $chk_13 && $chk_14 && $chk_15 && $chk_16 && $chk_17 && $chk_18);
$privateConfigPermissionsOk = WebEngineInstallerPaths::hasSafePrivateDirectoryPermissions(__PATH_CONFIGS__);
$privatePermissionModeSupported = DIRECTORY_SEPARATOR !== '\\';
if($privatePermissionModeSupported && !$chk_18) $privateConfigPermissionsOk = false;
if(!$privateConfigPermissionsOk) $hasIssues = true;
echo '<div class="list-group-item">Permisos privados de includes/config/ (directorio 0700/0750; archivos 0600)';
$privatePermissionLabel = !$privateConfigPermissionsOk ? '<span class="label label-danger">Revisar</span>' : ($privatePermissionModeSupported ? '<span class="label label-warning">Se verificarán al continuar</span>' : '<span class="label label-warning">No verificable en Windows</span>');
echo '<span class="pull-right">'.$privatePermissionLabel.'</span>';
echo '</div>';

if(is_array($writablePaths)) {
	$pendingWritableFiles = array();
	foreach($writablePaths as $filepath) {
		if(!is_string($filepath) || $filepath === '' || preg_match('~^(?:[\\\\/]|[A-Za-z]:)|(?:^|[\\\\/])\\.\\.(?:[\\\\/]|$)|:|\\x00~', $filepath)) {
			$hasIssues = true;
			echo '<div class="list-group-item">Ruta de permiso inválida<span class="pull-right"><span class="label label-danger">Revisar</span></span></div>';
			continue;
		}
		$isDirectoryPath = preg_match('~[\\\\/]$~', $filepath) === 1;
		$relativeWritablePath = str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $filepath);
		$fullPath = __PATH_INCLUDES__ . $relativeWritablePath;
		if(!WebEngineInstallerPaths::isContained(__PATH_INCLUDES__, $fullPath, !$isDirectoryPath)) {
			$hasIssues = true;
			echo '<div class="list-group-item">Ruta fuera de includes/ o enlazada a otra ubicación<span class="pull-right"><span class="label label-danger">Revisar</span></span></div>';
			continue;
		}
		if(file_exists($fullPath)) {
			if(!is_writable($fullPath)) {
				$hasIssues = true;
				echo '<div class="list-group-item">';
					echo htmlspecialchars((string)$filepath, ENT_QUOTES, 'UTF-8');
					echo '<span class="pull-right"><span class="label label-warning">Sin escritura</span></span>';
				echo '</div>';
			} else {
				echo '<div class="list-group-item">';
					echo htmlspecialchars((string)$filepath, ENT_QUOTES, 'UTF-8');
					echo '<span class="pull-right"><span class="label label-success">Correcto</span></span>';
				echo '</div>';
			}
		} else {
			echo '<div class="list-group-item">';
				echo htmlspecialchars((string)$filepath, ENT_QUOTES, 'UTF-8');
			if(!$isDirectoryPath && is_dir(dirname($fullPath)) && is_writable(dirname($fullPath))) {
				$pendingWritableFiles[] = $fullPath;
				echo '<span class="pull-right"><span class="label label-warning">Se creará al continuar</span></span>';
			} else {
				$hasIssues = true;
				echo '<span class="pull-right"><span class="label label-warning">Crea la carpeta requerida</span></span>';
			}
			echo '</div>';
		}
	}
}

if($hasIssues) {
	echo '<br /><br />';
	echo '<p style="color:red;">Corrige los problemas indicados antes de continuar.</p>';
	echo '<br />';
}

if(isset($_POST['install_step_1_submit'])) {
	try {
		if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'install_csrf_token')) throw new Exception('Token de seguridad no válido.');
		if($hasIssues) throw new Exception('Resuelve los requisitos de PHP, el controlador de SQL Server, la protección de includes y los permisos antes de continuar.');
		if($privatePermissionModeSupported && !WebEngineInstallerPaths::canCreatePrivateFile(__PATH_CONFIGS__)) throw new Exception('No se pudo verificar la creación de archivos privados con permisos 0600 en includes/config/.');
		foreach(isset($pendingWritableFiles) && is_array($pendingWritableFiles) ? $pendingWritableFiles : array() as $pendingFile) {
			if(!WebEngineInstallerPaths::isContained(__PATH_INCLUDES__, $pendingFile, true)) throw new Exception('La ruta de un archivo requerido salió de includes/. Vuelve a revisar los permisos.');
			$pendingHandle = @fopen($pendingFile, 'x');
			if($pendingHandle !== false) {
				$pendingModeOk = true;
				if(DIRECTORY_SEPARATOR !== '\\') {
					$pendingModeOk = @chmod($pendingFile, 0600);
					clearstatcache(true, $pendingFile);
					$pendingFileMode = @fileperms($pendingFile);
					$pendingModeOk = $pendingModeOk && is_int($pendingFileMode) && (($pendingFileMode & 0777) === 0600);
				}
				fclose($pendingHandle);
				if(!$pendingModeOk) {
					@unlink($pendingFile);
					throw new Exception('No se pudieron aplicar permisos privados a un archivo requerido de la instalación.');
				}
			} elseif(!is_file($pendingFile) || !is_writable($pendingFile)) {
				throw new Exception('No se pudo crear un archivo requerido para la instalación. Comprueba los permisos de includes/.');
			}
		}
		$_SESSION['install_cstep']++;
		header('Location: install.php');
		die();
	} catch (Throwable $ex) {
		echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8').'</div>';
	}
}

echo '<div class="installer-actions"><form action="" method="post">';
echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
	echo '<a href="'.__INSTALL_URL__.'install.php" class="btn btn-default">Volver a comprobar</a> ';
	echo '<button type="submit" name="install_step_1_submit" value="ok" class="btn btn-success"'.($hasIssues ? ' disabled' : '').'>Siguiente</button>';
echo '</form></div>';
