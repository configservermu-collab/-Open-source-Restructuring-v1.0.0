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
require_once(__DIR__ . '/../includes/classes/class.publicorigin.php');
?>
<h3>Configuración del sitio</h3>
<br />
<?php
if(isset($_POST['install_step_5_submit'])) {
	$admincpAuthCreated = false;
	try {
		if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'install_csrf_token')) throw new Exception('El token de seguridad no es válido.');
		if(!function_exists('chmod')) throw new Exception('El hosting debe permitir chmod para guardar archivos privados con permisos seguros.');
		# check for empty values
		if(!isset($_POST['install_step_5_1'], $_POST['install_step_5_7'], $_POST['install_website_origin']) || !is_string($_POST['install_step_5_1']) || !is_string($_POST['install_step_5_7']) || !is_string($_POST['install_website_origin'])) throw new Exception('Completa todos los campos requeridos.');
		$websiteOrigin = WebEnginePublicOrigin::normalize(trim($_POST['install_website_origin']));
		if($websiteOrigin === false) throw new Exception('Indica el origen HTTPS del sitio sin ruta ni parámetros. HTTP solo se permite para localhost.');

		# check admin user
		if(!Validator::AlphaNumeric($_POST['install_step_5_1'])) throw new Exception('El nombre de la cuenta administradora solo puede contener letras y números.');
		$adminUsername = $_POST['install_step_5_1'];
		$adminPassword = isset($_POST['install_admin_password']) && is_string($_POST['install_admin_password']) ? $_POST['install_admin_password'] : '';
		$adminPasswordConfirm = isset($_POST['install_admin_password_confirm']) && is_string($_POST['install_admin_password_confirm']) ? $_POST['install_admin_password_confirm'] : '';
		$adminTotpCode = isset($_POST['install_admin_totp_code']) && is_string($_POST['install_admin_totp_code']) ? $_POST['install_admin_totp_code'] : '';
		$adminTotpSecret = isset($_SESSION['install_admincp_totp_secret']) ? (string)$_SESSION['install_admincp_totp_secret'] : '';
		if(strlen($adminPassword) < 12 || strlen($adminPassword) > 72) throw new Exception('La contraseña administrativa debe tener entre 12 y 72 bytes.');
		if(!hash_equals($adminPassword, $adminPasswordConfirm)) throw new Exception('Las contraseñas administrativas no coinciden.');
		if(!AdminCPAuth::verifyTotpSecret($adminTotpSecret, $adminTotpCode)) throw new Exception('El código de la aplicación autenticadora no es válido.');

		# check database connection data
		if(!isset($_SESSION['install_sql_host'])) throw new Exception('Faltan datos de conexión a la base de datos. Reinicia la instalación.');
		if(!isset($_SESSION['install_sql_db1'])) throw new Exception('Faltan datos de conexión a la base de datos. Reinicia la instalación.');
		if(!isset($_SESSION['install_sql_user'])) throw new Exception('Faltan datos de conexión a la base de datos. Reinicia la instalación.');
		if(!isset($_SESSION['install_sql_pass'])) throw new Exception('Faltan datos de conexión a la base de datos. Reinicia la instalación.');
		if(!isset($_SESSION['install_sql_dsn'])) throw new Exception('Faltan datos de conexión a la base de datos. Reinicia la instalación.');

		# check for valid server files
		if(!array_key_exists($_POST['install_step_5_7'], $webengine['file_compatibility'])) throw new Exception('Los archivos del servidor seleccionados no son compatibles con WebEngine.');
		$selectedCompatibilityFile = __PATH_CONFIGS__ . $webengine['file_compatibility'][$_POST['install_step_5_7']]['file'];
		if(!is_file($selectedCompatibilityFile) || !is_readable($selectedCompatibilityFile) || !@include_once($selectedCompatibilityFile)) throw new Exception('No se pudo cargar la compatibilidad seleccionada para validar la cuenta administrativa.');
		$accountsDatabaseName = (isset($_SESSION['install_sql_db2']) && is_string($_SESSION['install_sql_db2']) && $_SESSION['install_sql_db2'] !== '') ? $_SESSION['install_sql_db2'] : $_SESSION['install_sql_db1'];
		$installWindowsIntegratedAuth = isset($_SESSION['install_sql_integrated_auth']) && $_SESSION['install_sql_integrated_auth'] === true;
		$accountsDatabase = new dB($_SESSION['install_sql_host'], $_SESSION['install_sql_port'], $accountsDatabaseName, $_SESSION['install_sql_user'], $_SESSION['install_sql_pass'], $_SESSION['install_sql_dsn'], $installWindowsIntegratedAuth);
		if($accountsDatabase->dead) throw new Exception('No se pudo conectar a la base de cuentas para validar la cuenta administrativa.');
		$adminAccount = $accountsDatabase->query_fetch_single("SELECT TOP 1 "._CLMN_USERNM_." AS admin_username FROM "._TBL_MI_." WHERE "._CLMN_USERNM_." = ?", array($adminUsername));
		if(is_array($adminAccount) && isset($adminAccount['admin_username']) && is_string($adminAccount['admin_username'])) $adminUsername = $adminAccount['admin_username'];
		if(!is_array($adminAccount) || !isset($adminAccount['admin_username']) || !is_string($adminAccount['admin_username']) || !Validator::AlphaNumeric($adminAccount['admin_username'])) throw new Exception('La cuenta elegida para AdminCP debe existir primero en SQL Server. Créala o confirma el nombre en el servidor del juego y vuelve a intentarlo.');

		// Set Configs
		$webengineDefaultConfig['admins'] = array($adminUsername => 100);
		$webengineDefaultConfig['server_files'] = strtolower($_POST['install_step_5_7']);
		$webengineDefaultConfig['website_origin'] = $websiteOrigin;
		$webengineDefaultConfig['SQL_DB_HOST'] = $_SESSION['install_sql_host'];
		$webengineDefaultConfig['SQL_DB_NAME'] = $_SESSION['install_sql_db1'];
		$webengineDefaultConfig['SQL_DB_2_NAME'] = $_SESSION['install_sql_db2'];
		$webengineDefaultConfig['SQL_DB_USER'] = $_SESSION['install_sql_user'];
		$webengineDefaultConfig['SQL_DB_PASS'] = $_SESSION['install_sql_pass'];
		$webengineDefaultConfig['SQL_DB_PORT'] = $_SESSION['install_sql_port'];
		$webengineDefaultConfig['SQL_USE_2_DB'] = isset($_SESSION['install_sql_db2']) ? true : false;
		$webengineDefaultConfig['SQL_PDO_DRIVER'] = $_SESSION['install_sql_dsn'];
		$webengineDefaultConfig['SQL_PASSWORD_ENCRYPTION'] = $_SESSION['install_sql_passwd_encrypt'];
		$webengineDefaultConfig['SQL_SHA256_SALT'] = $_SESSION['install_sql_sha256_salt'];
		$webengineDefaultConfig['SQL_WINDOWS_INTEGRATED_AUTH'] = $installWindowsIntegratedAuth;
		$webengineDefaultConfig['cron_api_key'] = bin2hex(random_bytes(32));
		$webengineDefaultConfig['webengine_cms_installed'] = true;

		# encode settings
		$newWebengineConfigs = json_encode($webengineDefaultConfig, JSON_PRETTY_PRINT);
		if($newWebengineConfigs == false) throw new Exception('No se pudo codificar la configuración de WebEngine.');
		if(!AdminCPAuth::createUser($adminUsername, $adminPassword, $adminTotpSecret, $adminTotpCode)) throw new Exception('No se pudo guardar la autenticación administrativa. Comprueba los permisos de includes/config.');
		$admincpAuthCreated = true;

		# save configurations
		$configDirectory = dirname($webengineConfigsPath);
		if(!is_dir($configDirectory) || !is_writable($configDirectory)) throw new Exception('Comprueba los permisos de escritura del directorio includes/config.');
		$tempConfigPath = $webengineConfigsPath . '.tmp.' . bin2hex(random_bytes(8));
		$cfgFile = @fopen($tempConfigPath, 'xb');
		if(!$cfgFile) throw new Exception('No se pudo crear el archivo temporal de configuración privada.');
		$configModeApplied = @chmod($tempConfigPath, 0600);
		clearstatcache(true, $tempConfigPath);
		$configMode = @fileperms($tempConfigPath);
		$configModeVerified = DIRECTORY_SEPARATOR === '\\' || (is_int($configMode) && (($configMode & 0777) === 0600));
		if(!$configModeApplied || !$configModeVerified) { fclose($cfgFile); @unlink($tempConfigPath); throw new Exception('No se pudieron aplicar y verificar permisos privados a la configuración temporal.'); }
		$cfgUpdate = fwrite($cfgFile, $newWebengineConfigs);
		$cfgFlush = fflush($cfgFile);
		fclose($cfgFile);
		if($cfgUpdate !== strlen($newWebengineConfigs) || !$cfgFlush) {
			@unlink($tempConfigPath);
			throw new Exception('No se pudo guardar la configuración completa.');
		}
		if(!AdminCPAuth::logEvent($adminUsername, 'setup_success')) {
			@unlink($tempConfigPath);
			throw new Exception('No se pudo registrar el acceso administrativo. Comprueba los permisos de includes/logs antes de finalizar.');
		}
		if(!@rename($tempConfigPath, $webengineConfigsPath)) {
			@unlink($tempConfigPath);
			throw new Exception('No se pudo activar la configuración guardada.');
		}

		unset($_SESSION['install_admincp_totp_secret']);

		# clear session data
		webengineDestroySession();

		# redirect to website home
		header('Location: ' . __BASE_URL__);
		die();

	} catch (Throwable $ex) {
		if($admincpAuthCreated) {
			$rollbackAdminUsername = isset($adminUsername) && is_string($adminUsername) ? $adminUsername : '';
			if($rollbackAdminUsername !== '') {
				AdminCPAuth::deleteUser($rollbackAdminUsername);
				AdminCPAuth::logEvent($rollbackAdminUsername, 'setup_failure');
			}
		}
		echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8').'</div>';
	}
}

if(empty($_SESSION['install_admincp_totp_secret'])) $_SESSION['install_admincp_totp_secret'] = AdminCPAuth::generateTotpSecret();
$installAdminOtpUri = AdminCPAuth::getOtpUri(isset($_POST['install_step_5_1']) ? $_POST['install_step_5_1'] : 'AdminCP', $_SESSION['install_admincp_totp_secret']);

?>
<form class="form-horizontal" method="post">
	<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8'); ?>">
	<div class="form-group">
		<label for="input_1" class="col-sm-3 control-label">Cuenta administradora</label>
		<div class="col-sm-9">
			<input type="text" name="install_step_5_1" class="form-control" id="input_1" required>
			<p class="help-block">Escribe el nombre de una cuenta del juego autorizada para acceder al AdminCP.</p>
		</div>
	</div>
	<div class="form-group">
		<label for="install-website-origin" class="col-sm-3 control-label">Origen público del sitio</label>
		<div class="col-sm-9">
			<input type="url" name="install_website_origin" class="form-control" id="install-website-origin" placeholder="https://ejemplo.com" required>
			<p class="help-block">Origen canónico usado en los correos de registro, verificación y recuperación. Indica HTTPS sin ruta. HTTP solo se permite para localhost.</p>
		</div>
	</div>
	<div class="form-group">
		<label for="admin_password" class="col-sm-3 control-label">Contraseña AdminCP</label>
		<div class="col-sm-9">
			<input type="password" name="install_admin_password" class="form-control" id="admin_password" minlength="12" maxlength="72" autocomplete="new-password" required>
			<p class="help-block">Usa una contraseña independiente de la cuenta del juego (12 a 72 bytes).</p>
		</div>
	</div>
	<div class="form-group">
		<label for="admin_password_confirm" class="col-sm-3 control-label">Confirmar contraseña</label>
		<div class="col-sm-9">
			<input type="password" name="install_admin_password_confirm" class="form-control" id="admin_password_confirm" minlength="12" maxlength="72" autocomplete="new-password" required>
		</div>
	</div>
	<div class="form-group">
		<label class="col-sm-3 control-label">Aplicación autenticadora</label>
		<div class="col-sm-9">
			<p>Añade esta clave en Google Authenticator o una aplicación TOTP compatible:</p>
			<p><code><?php echo htmlspecialchars($_SESSION['install_admincp_totp_secret'], ENT_QUOTES, 'UTF-8'); ?></code></p>
			<p>URI de configuración manual: <code><?php echo htmlspecialchars($installAdminOtpUri, ENT_QUOTES, 'UTF-8'); ?></code></p>
			<label for="admin_totp_code">Código de seis dígitos</label>
			<input type="text" name="install_admin_totp_code" class="form-control" id="admin_totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
		</div>
	</div>
	<div class="form-group">
		<label class="col-sm-3 control-label">Archivos de compatibilidad</label>
		<div class="col-sm-9">
			<?php foreach($webengine['file_compatibility'] as $serverFileValue => $serverFileInfo) { ?>
				<div class="radio">
					<label>
						<input type="radio" name="install_step_5_7" value="<?php echo htmlspecialchars((string)$serverFileValue, ENT_QUOTES, 'UTF-8'); ?>">
						<?php echo htmlspecialchars((string)$serverFileInfo['name'], ENT_QUOTES, 'UTF-8'); ?>
					</label>
				</div>
			<?php } ?>
		</div>
	</div>

	<div class="form-group">
		<div class="col-sm-offset-3 col-sm-9">
			<button type="submit" name="install_step_5_submit" value="continue" class="btn btn-success">Completar instalación</button>
		</div>
	</div>
</form>
