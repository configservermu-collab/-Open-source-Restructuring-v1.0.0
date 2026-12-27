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
<h3>Web Server Requirements</h3>
<br />
<?php
echo '<div class="list-group">';

	$chk_1 = version_compare(PHP_VERSION, '8.6', '>=');
	$check_1 = ($chk_1 ? '<span class="label label-success">Ok</span>' : '<span class="label label-danger">Fix</span>');
	echo '<div class="list-group-item">';
		echo 'PHP 8.6 o superior';
		echo '<span class="pull-right">(PHP '.PHP_VERSION.') '.$check_1.'</span>';
	echo '</div>';

	$chk_3 = (extension_loaded('openssl') ? true : false);
	$check_3 = ($chk_3 ? '<span class="label label-success">Ok</span>' : '<span class="label label-danger">Fix</span>');
	echo '<div class="list-group-item">';
		echo 'OpenSSL Extension';
		echo '<span class="pull-right">'.$check_3.'</span>';
	echo '</div>';
	
	$chk_4 = (extension_loaded('curl') ? true : false);
	$check_4 = ($chk_4 ? '<span class="label label-success">Ok</span>' : '<span class="label label-danger">Fix</span>');
	echo '<div class="list-group-item">';
		echo 'cURL Extension';
		echo '<span class="pull-right">'.$check_4.'</span>';
	echo '</div>';
	
	$chk_11 = (extension_loaded('gd') ? true : false);
	$check_11 = ($chk_11 ? '<span class="label label-success">Ok</span>' : '<span class="label label-danger">Fix</span>');
	echo '<div class="list-group-item">';
		echo 'GD Extension';
		echo '<span class="pull-right">'.$check_11.'</span>';
	echo '</div>';
	
	$chk_12 = (extension_loaded('xml') ? true : false);
	$check_12 = ($chk_12 ? '<span class="label label-success">Ok</span>' : '<span class="label label-danger">Fix</span>');
	echo '<div class="list-group-item">';
		echo 'XML Extension';
		echo '<span class="pull-right">'.$check_12.'</span>';
	echo '</div>';

	$chk_5 = (extension_loaded('pdo') ? true : false);
	$check_5 = ($chk_5 ? '<span class="label label-success">Ok</span>' : '<span class="label label-danger">Fix</span>');
	echo '<div class="list-group-item">';
		echo 'PDO';
		echo '<span class="pull-right">'.$check_5.'</span>';
	echo '</div>';
	
	if($chk_5) {
		$chk_6 = (extension_loaded('pdo_dblib') ? true : false);
		$check_6 = ($chk_6 ? '<span class="label label-success">Ok</span>' : '<span class="label label-warning">Optional Fix</span>');
		echo '<div class="list-group-item">';
			echo 'PDO dblib (linux)';
			echo '<span class="pull-right">'.$check_6.'</span>';
		echo '</div>';

		$chk_8 = (extension_loaded('pdo_sqlsrv') ? true : false);
		$check_8 = ($chk_8 ? '<span class="label label-success">Ok</span>' : '<span class="label label-warning">Optional Fix</span>');
		echo '<div class="list-group-item">';
			echo 'PDO sqlsrv (windows)';
			echo '<span class="pull-right">'.$check_8.'</span>';
		echo '</div>';
	}
	$chk_13 = (extension_loaded('pdo_sqlsrv') || extension_loaded('pdo_dblib'));
	$check_13 = ($chk_13 ? '<span class="label label-success">Ok</span>' : '<span class="label label-danger">Fix</span>');
	echo '<div class="list-group-item">';
		echo 'Controlador PDO de SQL Server (pdo_sqlsrv o pdo_dblib)';
		echo '<span class="pull-right">'.$check_13.'</span>';
	echo '</div>';
	
	$chk_9 = (extension_loaded('json') ? true : false);
	$check_9 = ($chk_9 ? '<span class="label label-success">Ok</span>' : '<span class="label label-danger">Fix</span>');
	echo '<div class="list-group-item">';
		echo 'JSON';
		echo '<span class="pull-right">'.$check_9.'</span>';
	echo '</div>';
	
	$includesAccessFile = __PATH_INCLUDES__ . '.htaccess';
	$includesAccessRules = (is_file($includesAccessFile) && is_readable($includesAccessFile)) ? file_get_contents($includesAccessFile) : false;
	$chk_10_ok = (is_string($includesAccessRules) && preg_match('/^\s*(?:deny\s+from\s+all|require\s+all\s+denied)\s*$/im', $includesAccessRules) === 1);
	$chk_10 = ($chk_10_ok ? '<span class="label label-success">Ok</span>' : '(add an access-deny rule to includes/.htaccess) <span class="label label-danger">Fix</span>');
	echo '<div class="list-group-item">';
		echo 'Reglas de protección en includes/.htaccess';
		echo '<span class="pull-right">'.$chk_10.'</span>';
	echo '</div>';
	
echo '</div>';

echo '<h3>Writable Directories and Files (chmod)</h3>';
$hasIssues = !($chk_1 && $chk_3 && $chk_4 && $chk_11 && $chk_12 && $chk_5 && $chk_9 && $chk_10_ok && $chk_13);
if(is_array($writablePaths)) {
	foreach($writablePaths as $filepath) {
		$fullPath = __PATH_INCLUDES__ . $filepath;
		if(!file_exists($fullPath) && substr($filepath, -1) !== '/' && is_dir(dirname($fullPath)) && is_writable(dirname($fullPath))) {
			@touch($fullPath);
		}
		if(file_exists($fullPath)) {
			if(!is_writable($fullPath)) {
				$hasIssues = true;
				echo '<div class="list-group-item">';
					echo $filepath;
					echo '<span class="pull-right"><span class="label label-warning">Not Writable</span></span>';
				echo '</div>';
			} else {
				echo '<div class="list-group-item">';
					echo $filepath;
					echo '<span class="pull-right"><span class="label label-success">Ok</span></span>';
				echo '</div>';
			}
		} else {
			$hasIssues = true;
			echo '<div class="list-group-item">';
				echo $filepath;
				echo '<span class="pull-right"><span class="label label-warning">Will be created</span></span>';
			echo '</div>';
		}
	}
}

if($hasIssues) {
	echo '<br /><br />';
	echo '<p style="color:red;">We strongly advise that you fix any issues before proceeding.</p>';
	echo '<br />';
}

if(isset($_POST['install_step_1_submit'])) {
	try {
		if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'install_csrf_token')) throw new Exception('Invalid security token.');
		if($hasIssues) throw new Exception('Resuelve los requisitos de PHP, el controlador de SQL Server, la protección de includes y los permisos antes de continuar.');
		$_SESSION['install_cstep']++;
		header('Location: install.php');
		die();
	} catch (Exception $ex) {
		echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8').'</div>';
	}
}

echo '<div class="installer-actions"><form action="" method="post">';
echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
	echo '<a href="'.__INSTALL_URL__.'install.php" class="btn btn-default">Re-Check</a> ';
	echo '<button type="submit" name="install_step_1_submit" value="ok" class="btn btn-success"'.($hasIssues ? ' disabled' : '').'>Siguiente</button>';
echo '</form></div>';
