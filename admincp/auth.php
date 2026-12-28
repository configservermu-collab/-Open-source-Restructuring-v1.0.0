<?php
define('access', 'admincp');
require_once('../includes/webengine.php');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');

if(!isLoggedIn() || !isset($_SESSION['username']) || !canAccessAdminCP($_SESSION['username'])) {
	header('Location: ../login/');
	exit;
}

$username = (string)$_SESSION['username'];
$ipAddress = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
$userExists = AdminCPAuth::hasUser($username);
$error = '';

if(!$userExists && empty($_SESSION['admincp_setup_secret'])) {
	$_SESSION['admincp_setup_secret'] = AdminCPAuth::generateTotpSecret();
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
	$csrf = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
	if(!webengineValidateCsrf($csrf, 'admincp_auth_csrf')) {
		$error = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
	} elseif(!AdminCPAuth::reserveAttempt($ipAddress, $username)) {
		$error = 'Se alcanzó el límite de intentos. Espera 15 minutos antes de volver a intentarlo.';
	} elseif(!$userExists) {
		$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
		$confirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
		$code = isset($_POST['totp_code']) && is_string($_POST['totp_code']) ? $_POST['totp_code'] : '';
		$secret = isset($_SESSION['admincp_setup_secret']) ? (string)$_SESSION['admincp_setup_secret'] : '';
		if(strlen($password) < 12 || strlen($password) > 72 || !hash_equals($password, $confirm) || !AdminCPAuth::verifyTotpSecret($secret, $code)) {
			AdminCPAuth::logEvent($username, 'setup_failure');
			$error = 'No se pudo completar la configuración. Comprueba la contraseña y el código de la aplicación autenticadora.';
		} elseif(!AdminCPAuth::createUser($username, $password, $secret, $code)) {
			$error = 'No se pudo guardar la autenticación administrativa. Comprueba que includes/config tenga permisos de escritura.';
		} else {
			unset($_SESSION['admincp_setup_secret']);
			AdminCPAuth::clearFailures($ipAddress, $username);
			if(!session_regenerate_id(true)) {
				AdminCPAuth::logEvent($username, 'setup_session_failure');
				$error = 'La autenticación se configuró, pero no se pudo asegurar la sesión. Vuelve a iniciar sesión.';
			} elseif(!AdminCPAuth::logEvent($username, 'setup_success')) {
				$error = 'La autenticación se configuró, pero no se pudo registrar el acceso administrativo. Comprueba los permisos de includes/logs/.';
			} else {
				$_SESSION['admincp_auth_verified'] = true;
				$_SESSION['admincp_auth_username'] = $username;
				$_SESSION['admincp_auth_last_activity'] = time();
				header('Location: index.php');
				exit;
			}
		}
	} else {
		$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
		$code = isset($_POST['totp_code']) && is_string($_POST['totp_code']) ? $_POST['totp_code'] : '';
		if(!AdminCPAuth::verifyPassword($username, $password) || !AdminCPAuth::consumeTotp($username, $code)) {
			AdminCPAuth::logEvent($username, 'login_failure');
			$error = 'Credenciales administrativas no válidas.';
		} else {
			AdminCPAuth::clearFailures($ipAddress, $username);
			if(!session_regenerate_id(true)) {
				AdminCPAuth::logEvent($username, 'login_session_failure');
				$error = 'Credenciales válidas, pero no se pudo asegurar la sesión. Inténtalo de nuevo.';
			} elseif(!AdminCPAuth::logEvent($username, 'login_success')) {
				$error = 'Credenciales válidas, pero no se pudo registrar el acceso administrativo. Comprueba los permisos de includes/logs/.';
			} else {
				$_SESSION['admincp_auth_verified'] = true;
				$_SESSION['admincp_auth_username'] = $username;
				$_SESSION['admincp_auth_last_activity'] = time();
				header('Location: index.php');
				exit;
			}
		}
	}
}

$setupSecret = !$userExists ? (string)$_SESSION['admincp_setup_secret'] : '';
$otpUri = !$userExists ? AdminCPAuth::getOtpUri($username, $setupSecret) : false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Autenticación AdminCP</title>
	<link rel="stylesheet" href="css/webengine.css">
</head>
<body>
	<main class="container" style="max-width:560px;margin:40px auto;">
		<h1>Autenticación del AdminCP</h1>
		<?php if($error !== '') { ?><div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
		<?php if(!$userExists) { ?>
			<p>Configura una contraseña administrativa independiente y añade esta cuenta a una aplicación TOTP, como Google Authenticator.</p>
			<p><strong>Clave de configuración:</strong> <code><?php echo htmlspecialchars($setupSecret, ENT_QUOTES, 'UTF-8'); ?></code></p>
			<p>URI de configuración manual: <code><?php echo htmlspecialchars($otpUri, ENT_QUOTES, 'UTF-8'); ?></code></p>
			<form method="post" autocomplete="off">
				<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken('admincp_auth_csrf'), ENT_QUOTES, 'UTF-8'); ?>">
				<label for="admin-password">Contraseña administrativa (12 caracteres mínimo)</label>
				<input id="admin-password" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
				<label for="admin-password-confirm">Confirmar contraseña</label>
				<input id="admin-password-confirm" type="password" name="password_confirm" minlength="12" maxlength="72" autocomplete="new-password" required>
				<label for="admin-totp">Código de la aplicación</label>
				<input id="admin-totp" type="text" name="totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
				<button type="submit">Guardar y entrar</button>
			</form>
		<?php } else { ?>
			<p>Ingresa la credencial administrativa independiente y el código de tu aplicación autenticadora.</p>
			<form method="post" autocomplete="off">
				<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken('admincp_auth_csrf'), ENT_QUOTES, 'UTF-8'); ?>">
				<label for="admin-password">Contraseña administrativa</label>
				<input id="admin-password" type="password" name="password" maxlength="72" autocomplete="current-password" required>
				<label for="admin-totp">Código de la aplicación</label>
				<input id="admin-totp" type="text" name="totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
				<button type="submit">Iniciar sesión</button>
			</form>
		<?php } ?>
		<form action="../logout/" method="post"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(webengineCsrfToken(), ENT_QUOTES, 'UTF-8')?>"><button type="submit">Cerrar sesión del sitio</button></form>
	</main>
</body>
</html>
