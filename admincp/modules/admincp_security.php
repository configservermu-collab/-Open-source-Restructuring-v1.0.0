<?php
if(!defined('access') || !access || access !== 'admincp' || !isAdmincpAuthenticated()) return;

$adminUsername = (string)$_SESSION['admincp_auth_username'];
$totpEnabled = AdminCPAuth::isTotpEnabled($adminUsername);
$notice = '';
$error = '';
if(!$totpEnabled && empty($_SESSION['admincp_totp_pending_secret'])) {
	$_SESSION['admincp_totp_pending_secret'] = AdminCPAuth::generateTotpSecret();
}

if(isset($_POST['admincp_totp_action'])) {
	$password = isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '';
	$code = isset($_POST['totp_code']) && is_string($_POST['totp_code']) ? $_POST['totp_code'] : '';
	if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		$error = 'El formulario venció. Recarga la página e inténtalo otra vez.';
	} elseif(!AdminCPAuth::verifyPassword($adminUsername, $password)) {
		$error = 'La contraseña administrativa no es válida.';
	} elseif($_POST['admincp_totp_action'] === 'enable' && !$totpEnabled) {
		$secret = isset($_SESSION['admincp_totp_pending_secret']) ? (string)$_SESSION['admincp_totp_pending_secret'] : '';
		if(AdminCPAuth::enableTotp($adminUsername, $secret, $code)) {
			unset($_SESSION['admincp_totp_pending_secret']);
			$totpEnabled = true;
			$notice = 'Google Authenticator quedó activado para esta cuenta.';
		} else {
			$error = 'El código no coincide o no se pudo guardar la configuración. Comprueba el reloj del dispositivo e inténtalo de nuevo.';
		}
	} elseif($_POST['admincp_totp_action'] === 'disable' && $totpEnabled) {
		if(AdminCPAuth::disableTotp($adminUsername, $code)) {
			$totpEnabled = false;
			$_SESSION['admincp_totp_pending_secret'] = AdminCPAuth::generateTotpSecret();
			$notice = 'Google Authenticator quedó desactivado.';
		} else {
			$error = 'El código no es válido o ya se utilizó. Solicita un código nuevo e inténtalo otra vez.';
		}
	}
}

echo '<h1 class="page-header">Seguridad AdminCP</h1>';
if($notice !== '') echo '<div class="alert alert-success">'.htmlspecialchars($notice, ENT_QUOTES, 'UTF-8').'</div>';
if($error !== '') echo '<div class="alert alert-danger">'.htmlspecialchars($error, ENT_QUOTES, 'UTF-8').'</div>';
if($totpEnabled) {
	echo '<p>La verificación en dos pasos está activa.</p>';
	echo '<form method="post"><input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken(), ENT_QUOTES, 'UTF-8').'">';
	echo '<label for="current-password">Contraseña administrativa</label><input class="form-control" id="current-password" type="password" name="current_password" autocomplete="current-password" required>';
	echo '<label for="totp-code">Código actual de Google Authenticator</label><input class="form-control" id="totp-code" type="text" name="totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>';
	echo '<button class="btn btn-warning" type="submit" name="admincp_totp_action" value="disable">Desactivar verificación en dos pasos</button></form>';
} else {
	$secret = (string)$_SESSION['admincp_totp_pending_secret'];
	$otpUri = AdminCPAuth::getOtpUri($adminUsername, $secret);
	echo '<p>Google Authenticator es opcional. Escanea esta clave en tu aplicación y confirma el primer código para activarlo.</p>';
	echo '<p>Clave de configuración: <code>'.htmlspecialchars($secret, ENT_QUOTES, 'UTF-8').'</code></p>';
	echo '<p>URI manual: <code>'.htmlspecialchars((string)$otpUri, ENT_QUOTES, 'UTF-8').'</code></p>';
	echo '<form method="post"><input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken(), ENT_QUOTES, 'UTF-8').'">';
	echo '<label for="current-password">Contraseña administrativa</label><input class="form-control" id="current-password" type="password" name="current_password" autocomplete="current-password" required>';
	echo '<label for="totp-code">Código de seis dígitos</label><input class="form-control" id="totp-code" type="text" name="totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>';
	echo '<button class="btn btn-success" type="submit" name="admincp_totp_action" value="enable">Activar Google Authenticator</button></form>';
}
