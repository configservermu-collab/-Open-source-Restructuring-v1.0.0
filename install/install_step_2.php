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
<h3>Conexión a la base de datos</h3>
<br />
<?php
$qaLocalIntegratedAuthAvailable = false;
if(isset($webengineInstallerQaMode) && $webengineInstallerQaMode === true && DIRECTORY_SEPARATOR === '\\') {
	try {
		$qaLocalIntegratedAuthAvailable = webengineIsWindowsIntegratedAuthEnabled($webengineInstallConfig)
			&& WebEngineInstallerDatabase::isDriverAvailable('2');
	} catch(Throwable $ex) {
		$qaLocalIntegratedAuthAvailable = false;
	}
}

if(isset($_POST['install_step_2_qa_local_submit'])) {
	try {
		if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'install_csrf_token')) throw new Exception('El token de seguridad no es válido.');
		if(!$qaLocalIntegratedAuthAvailable || !isset($webengineInstallConfig) || !is_array($webengineInstallConfig)) throw new Exception('La conexión integrada solo está disponible con la configuración QA local autorizada.');
		$host = isset($webengineInstallConfig['SQL_DB_HOST']) && is_string($webengineInstallConfig['SQL_DB_HOST']) ? $webengineInstallConfig['SQL_DB_HOST'] : '';
		$port = isset($webengineInstallConfig['SQL_DB_PORT']) && (is_string($webengineInstallConfig['SQL_DB_PORT']) || is_int($webengineInstallConfig['SQL_DB_PORT'])) ? $webengineInstallConfig['SQL_DB_PORT'] : '';
		$db1 = isset($webengineInstallConfig['SQL_DB_NAME']) && is_string($webengineInstallConfig['SQL_DB_NAME']) ? $webengineInstallConfig['SQL_DB_NAME'] : '';
		$useSecondaryDatabase = isset($webengineInstallConfig['SQL_USE_2_DB']) && $webengineInstallConfig['SQL_USE_2_DB'] === true;
		$configuredDb2 = isset($webengineInstallConfig['SQL_DB_2_NAME']) && is_string($webengineInstallConfig['SQL_DB_2_NAME'])
			? trim($webengineInstallConfig['SQL_DB_2_NAME']) : '';
		if($useSecondaryDatabase && $configuredDb2 === '') throw new Exception('La configuración QA indica una base secundaria, pero su nombre no es válido.');
		$db2 = $useSecondaryDatabase ? $configuredDb2 : null;
		if($host === '' || strlen($host) > 1024 || preg_match('/[;\x00-\x1f\x7f]/', $host . (string)$port)) throw new Exception('La configuración de named pipe QA local no es válida.');
		if(WebEngineInstallerDatabase::uniqueDatabaseNames($db1, $db2) === false) throw new Exception('Los nombres de base de datos QA no son válidos.');
		$encryption = isset($webengineInstallConfig['SQL_PASSWORD_ENCRYPTION']) && is_string($webengineInstallConfig['SQL_PASSWORD_ENCRYPTION'])
			&& in_array(strtolower($webengineInstallConfig['SQL_PASSWORD_ENCRYPTION']), $install['PDO_PWD_ENCRYPT'], true)
			? strtolower($webengineInstallConfig['SQL_PASSWORD_ENCRYPTION']) : $install['PDO_PWD_ENCRYPT'][0];
		$salt = isset($webengineInstallConfig['SQL_SHA256_SALT']) && is_string($webengineInstallConfig['SQL_SHA256_SALT'])
			&& strlen($webengineInstallConfig['SQL_SHA256_SALT']) <= 256 && preg_match('/[\x00-\x1f\x7f]/', $webengineInstallConfig['SQL_SHA256_SALT']) !== 1
			? $webengineInstallConfig['SQL_SHA256_SALT'] : '';
		$_SESSION['install_sql_host'] = $host;
		$_SESSION['install_sql_port'] = $port;
		$_SESSION['install_sql_user'] = '';
		$_SESSION['install_sql_pass'] = '';
		$_SESSION['install_sql_db1'] = $db1;
		$_SESSION['install_sql_db2'] = $db2;
		$_SESSION['install_sql_dsn'] = '2';
		$_SESSION['install_sql_integrated_auth'] = true;
		$_SESSION['install_sql_passwd_encrypt'] = $encryption;
		$_SESSION['install_sql_sha256_salt'] = $salt;

		$db1Connection = new dB($host, $port, $db1, '', '', '2', true);
		if($db1Connection->dead) throw new Exception('No se pudo conectar a la base QA principal con Windows Integrated Authentication.');
		if(is_string($db2) && $db2 !== '') {
			$db2Connection = new dB($host, $port, $db2, '', '', '2', true);
			if($db2Connection->dead) throw new Exception('No se pudo conectar a la base QA secundaria con Windows Integrated Authentication.');
		}
		$_SESSION['install_cstep']++;
		header('Location: install.php');
		die();
	} catch(Throwable $ex) {
		unset($_SESSION['install_sql_pass']);
		echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8').'</div>';
	}
}

if(isset($_POST['install_step_2_submit'])) {
	try {
		if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'install_csrf_token')) throw new Exception('El token de seguridad no es válido.');
		$requiredFields = array('install_step_2_1', 'install_step_2_2', 'install_step_2_3', 'install_step_2_4', 'install_step_2_6', 'install_step_2_7', 'install_step_2_8', 'install_step_2_9');
		foreach($requiredFields as $field) {
			if(!isset($_POST[$field]) || !is_string($_POST[$field])) throw new Exception('Completa todos los campos requeridos con valores de texto válidos.');
		}
		$host = trim($_POST['install_step_2_1']);
		$port = trim($_POST['install_step_2_7']);
		$db1 = trim($_POST['install_step_2_4']);
		$user = trim($_POST['install_step_2_2']);
		$driver = $_POST['install_step_2_8'];
		$encryption = strtolower(trim($_POST['install_step_2_6']));
		$salt = $_POST['install_step_2_9'];
		if($host === '' || strlen($host) > 255 || preg_match('/[;\x00-\x20\x7f]/', $host)) throw new Exception('El host de SQL Server no es válido.');
		if(!ctype_digit($port) || (int)$port < 1 || (int)$port > 65535) throw new Exception('El puerto de SQL Server no es válido.');
		if($db1 === '' || strlen($db1) > 128 || preg_match('/[;\x00-\x1f\x7f]/', $db1)) throw new Exception('El nombre de la base principal no es válido.');
		if($user === '' || strlen($user) > 128 || preg_match('/[;\x00-\x1f\x7f]/', $user)) throw new Exception('El usuario SQL no es válido.');
		if(strlen($_POST['install_step_2_3']) > 4096) throw new Exception('La contraseña SQL supera el tamaño permitido.');
		if(!array_key_exists($driver, $install['PDO_DSN'])) throw new Exception('Selecciona un controlador PDO de SQL Server válido.');
		if(!WebEngineInstallerDatabase::isDriverAvailable($driver)) {
			$driverExtension = WebEngineInstallerDatabase::pdoExtensionForDriver($driver);
			throw new Exception('El controlador seleccionado ('.$driverExtension.') no está cargado en PHP para este dominio. Pide al proveedor que lo habilite antes de continuar.');
		}
		if(!in_array($encryption, $install['PDO_PWD_ENCRYPT'], true)) throw new Exception('Selecciona un método de cifrado de contraseña válido.');
		if(strlen($salt) > 256 || preg_match('/[\x00-\x1f\x7f]/', $salt)) throw new Exception('El valor de sal no es válido.');
		$db2 = null;
		if(isset($_POST['install_step_2_5'])) {
			if(!is_string($_POST['install_step_2_5'])) throw new Exception('El nombre de la base secundaria no es válido.');
			$db2 = trim($_POST['install_step_2_5']);
			if($db2 !== '' && (strlen($db2) > 128 || preg_match('/[;\x00-\x1f\x7f]/', $db2))) throw new Exception('El nombre de la base secundaria no es válido.');
		}
		$_SESSION['install_sql_host'] = $host;
		$_SESSION['install_sql_port'] = (int)$port;
		$_SESSION['install_sql_user'] = $user;
		$_SESSION['install_sql_pass'] = $_POST['install_step_2_3'];
		$_SESSION['install_sql_db1'] = $db1;
		$_SESSION['install_sql_db2'] = $db2 !== '' ? $db2 : null;
		$_SESSION['install_sql_dsn'] = $driver;
		$_SESSION['install_sql_integrated_auth'] = false;
		$_SESSION['install_sql_passwd_encrypt'] = $encryption;
		$_SESSION['install_sql_sha256_salt'] = $salt;

		# test connection (db1)
		$db1 = new dB($_SESSION['install_sql_host'], $_SESSION['install_sql_port'], $_SESSION['install_sql_db1'], $_SESSION['install_sql_user'], $_SESSION['install_sql_pass'], $_SESSION['install_sql_dsn']);
		if($db1->dead) {
			throw new Exception("No se pudo conectar a la base de datos principal.");
		}

		# test connection (db2)
		if(isset($_SESSION['install_sql_db2'])) {
			$db2 = new dB($_SESSION['install_sql_host'], $_SESSION['install_sql_port'], $_SESSION['install_sql_db2'], $_SESSION['install_sql_user'], $_SESSION['install_sql_pass'], $_SESSION['install_sql_dsn']);
			if($db2->dead) {
				throw new Exception("No se pudo conectar a la base de datos secundaria.");
			}
		}

		# move to next step
		$_SESSION['install_cstep']++;
		header('Location: install.php');
		die();
	} catch (Exception $ex) {
		unset($_SESSION['install_sql_pass']);
		echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8').'</div>';
	}
}
?>
<form class="form-horizontal" method="post">
	<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8'); ?>">
	<div class="form-group">
		<label for="input_1" class="col-sm-2 control-label">Servidor</label>
		<div class="col-sm-10">
			<input type="text" name="install_step_2_1" class="form-control" id="input_1" value="<?php echo htmlspecialchars(isset($_SESSION['install_sql_host']) ? $_SESSION['install_sql_host'] : '', ENT_QUOTES, 'UTF-8'); ?>">
			<p class="help-block">Escribe el nombre o la dirección IP del servidor SQL.</p>
		</div>
	</div>
	<div class="form-group">
		<label for="input_7" class="col-sm-2 control-label">Puerto</label>
		<div class="col-sm-10">
			<input type="text" name="install_step_2_7" class="form-control" id="input_7" value="<?php echo htmlspecialchars(isset($_SESSION['install_sql_port']) ? (string)$_SESSION['install_sql_port'] : '1433', ENT_QUOTES, 'UTF-8'); ?>">
			<p class="help-block">Predeterminado: 1433.</p>
		</div>
	</div>
	<div class="form-group">
		<label for="input_2" class="col-sm-2 control-label">Usuario SQL</label>
		<div class="col-sm-10">
			<input type="text" name="install_step_2_2" class="form-control" id="input_2" value="<?php echo htmlspecialchars(isset($_SESSION['install_sql_user']) ? $_SESSION['install_sql_user'] : 'sa', ENT_QUOTES, 'UTF-8'); ?>">
			<p class="help-block">Se recomienda crear un usuario SQL Server exclusivo para la conexión web.</p>
		</div>
	</div>
	<div class="form-group">
		<label for="input_3" class="col-sm-2 control-label">Contraseña SQL</label>
		<div class="col-sm-10">
			<input type="password" name="install_step_2_3" class="form-control" id="input_3" value="" autocomplete="new-password">
			<p class="help-block">Usa una contraseña segura para proteger la conexión.</p>
		</div>
	</div>
	<div class="form-group">
		<label for="input_4" class="col-sm-2 control-label">Base de datos principal</label>
		<div class="col-sm-10">
			<input type="text" name="install_step_2_4" class="form-control" id="input_4" value="<?php echo htmlspecialchars(isset($_SESSION['install_sql_db1']) ? $_SESSION['install_sql_db1'] : 'MuOnline', ENT_QUOTES, 'UTF-8'); ?>">
			<p class="help-block">Normalmente <strong>MuOnline</strong>. Las tablas de WebEngine se crearán en esta base de datos.</p>
		</div>
	</div>
	<div class="form-group">
		<label for="input_5" class="col-sm-2 control-label">Base de datos secundaria</label>
		<div class="col-sm-10">
			<input type="text" name="install_step_2_5" class="form-control" id="input_5" value="<?php echo htmlspecialchars(isset($_SESSION['install_sql_db2']) ? $_SESSION['install_sql_db2'] : '', ENT_QUOTES, 'UTF-8'); ?>">
			<p class="help-block">Normalmente <strong>Me_MuOnline</strong>. Déjala vacía si utilizas una sola base de datos.</p>
		</div>
	</div>
	<div class="form-group">
		<label for="input_8" class="col-sm-2 control-label">Controlador PDO</label>
		<div class="col-sm-10">
			<div class="radio">
				<label>
					<input type="radio" name="install_step_2_8" id="input_8" value="1" checked="checked">
					DB-Library (pdo_dblib)
				</label>
			</div>
			<div class="radio">
				<label>
					<input type="radio" name="install_step_2_8" value="2">
					SQLSRV (pdo_sqlsrv; Windows/Linux si el hosting lo ofrece)
				</label>
			</div>
		</div>
	</div>

	<div class="form-group">
		<label for="input_9" class="col-sm-2 control-label">Esquema de contraseña de cuentas del juego</label>
		<div class="col-sm-10">
			<div class="radio">
				<label>
					<input type="radio" name="install_step_2_6" id="input_9" value="none" checked="checked">
					Ninguno
				</label>
			</div>
			<div class="radio">
				<label>
					<input type="radio" name="install_step_2_6" value="wzmd5">
					MD5 (WZ)
				</label>
			</div>
			<div class="radio">
				<label>
					<input type="radio" name="install_step_2_6" value="phpmd5">
					MD5 (PHP)
				</label>
			</div>
			<div class="radio">
				<label>
					<input type="radio" name="install_step_2_6" value="sha256">
					SHA-256
				</label>
			</div>
		</div>
	</div>

	<div class="form-group">
		<label for="input_10" class="col-sm-2 control-label">Sal SHA-256</label>
		<div class="col-sm-10">
			<input type="text" name="install_step_2_9" class="form-control" id="input_10" value="<?php echo htmlspecialchars(isset($_SESSION['install_sql_sha256_salt']) ? $_SESSION['install_sql_sha256_salt'] : '1234567890', ENT_QUOTES, 'UTF-8'); ?>">
			<p class="help-block">Es obligatoria al seleccionar SHA-256. Debe coincidir con la configuración del servidor de juego.</p>
		</div>
	</div>

	<div class="form-group">
		<div class="col-sm-offset-2 col-sm-10">
			<button type="submit" name="install_step_2_submit" value="continue" class="btn btn-success">Continuar</button>
		</div>
	</div>
</form>
<?php if($qaLocalIntegratedAuthAvailable) { ?>
<div class="alert alert-info" role="status">Conexión integrada disponible exclusivamente para el entorno QA local autorizado.</div>
<form method="post">
	<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8'); ?>">
	<button type="submit" name="install_step_2_qa_local_submit" value="continue" class="btn btn-warning">Usar conexión integrada QA local</button>
</form>
<?php } ?>
