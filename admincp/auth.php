<?php
define('access', 'admincp');
require_once('../includes/webengine.php');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');

if(isAdmincpAuthenticated()) {
	header('Location: index.php');
	exit;
}

$hasAdminUser = AdminCPAuth::hasAnyUser();
$legacyBootstrap = !$hasAdminUser && isLoggedIn() && isset($_SESSION['username']) && canAccessAdminCP($_SESSION['username']);
if(!$hasAdminUser && !$legacyBootstrap) {
	header('Location: ../login/');
	exit;
}

$error = '';
$ipAddress = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
$username = $legacyBootstrap ? (string)$_SESSION['username'] : '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
	$csrf = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
	if(!webengineValidateCsrf($csrf, 'admincp_auth_csrf')) {
		$error = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
	} else {
		if($legacyBootstrap) {
			$username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
		} else {
			$username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
		}
		if(!AdminCPAuth::reserveAttempt($ipAddress, $username)) {
			$error = 'Se alcanzó el límite de intentos. Espera 15 minutos antes de volver a intentarlo.';
		} elseif($legacyBootstrap) {
			$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
			$confirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
			if(!AdminCPAuth::hasAnyUser() && strlen($password) >= 12 && strlen($password) <= 72 && hash_equals($password, $confirm) && AdminCPAuth::createUser($username, $password)) {
				AdminCPAuth::clearFailures($ipAddress, $username);
			if(session_regenerate_id(true)) {
				AdminCPAuth::logEvent($username, 'setup_success');
					$_SESSION['admincp_auth_verified'] = true;
					$_SESSION['admincp_auth_username'] = $username;
					$_SESSION['admincp_auth_last_activity'] = time();
					header('Location: index.php');
					exit;
				}
			}
			$error = 'No se pudo crear la credencial administrativa. Comprueba los campos y los permisos de includes/config.';
		} else {
			$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
			$code = isset($_POST['totp_code']) && is_string($_POST['totp_code']) ? $_POST['totp_code'] : '';
			$valid = AdminCPAuth::verifyPassword($username, $password);
			if($valid && AdminCPAuth::isTotpEnabled($username)) $valid = AdminCPAuth::consumeTotp($username, $code);
			if(!$valid) {
				AdminCPAuth::logEvent($username, 'login_failure');
				$error = 'Credenciales administrativas no válidas.';
			} else {
				AdminCPAuth::clearFailures($ipAddress, $username);
				if(!session_regenerate_id(true)) {
					$error = 'No se pudo asegurar la sesión administrativa. Inténtalo de nuevo.';
				} else {
					AdminCPAuth::logEvent($username, 'login_success');
					$_SESSION['admincp_auth_verified'] = true;
					$_SESSION['admincp_auth_username'] = $username;
					$_SESSION['admincp_auth_last_activity'] = time();
					header('Location: index.php');
					exit;
				}
			}
		}
	}
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Acceso AdminCP</title>
	<link rel="stylesheet" href="css/webengine.css">
</head>
<body>
	<main class="container" style="max-width:560px;margin:40px auto;">
		<h1><?php echo $legacyBootstrap ? 'Configurar acceso AdminCP' : 'Acceso AdminCP'; ?></h1>
		<?php if($error !== '') { ?><div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
		<?php if($legacyBootstrap) { ?>
			<p>Esta instalación anterior todavía no tiene una credencial propia del AdminCP. Crea una ahora; la cuenta del juego solo se usa para autorizar esta migración.</p>
		<?php } else { ?>
			<p>Usa tu usuario y contraseña administrativos. La cuenta del juego no es necesaria.</p>
		<?php } ?>
		<form method="post" autocomplete="off">
			<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken('admincp_auth_csrf'), ENT_QUOTES, 'UTF-8'); ?>">
			<label for="admin-username">Usuario AdminCP</label>
			<input id="admin-username" type="text" name="username" maxlength="32" autocomplete="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $legacyBootstrap ? 'required' : 'required'; ?>>
			<label for="admin-password">Contraseña administrativa</label>
			<input id="admin-password" type="password" name="password" maxlength="72" autocomplete="<?php echo $legacyBootstrap ? 'new-password' : 'current-password'; ?>" required>
			<?php if($legacyBootstrap) { ?>
				<label for="admin-password-confirm">Confirmar contraseña</label>
				<input id="admin-password-confirm" type="password" name="password_confirm" minlength="12" maxlength="72" autocomplete="new-password" required>
			<?php } else { ?>
				<label for="admin-totp">Código de Google Authenticator (si está activado)</label>
				<input id="admin-totp" type="text" name="totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code">
			<?php } ?>
			<button type="submit"><?php echo $legacyBootstrap ? 'Crear acceso y entrar' : 'Iniciar sesión'; ?></button>
		</form>
	</main>
</body>
</html>
