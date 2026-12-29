<?php
define('access', 'admincp');
require_once('../includes/webengine.php');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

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
$challengeUser = isset($_SESSION['admincp_auth_challenge_user']) && is_string($_SESSION['admincp_auth_challenge_user'])
	? $_SESSION['admincp_auth_challenge_user'] : '';
$username = $legacyBootstrap ? (string)$_SESSION['username'] : '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
	$csrf = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
	if(!webengineValidateCsrf($csrf, 'admincp_auth_csrf')) {
		$error = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
	} elseif(isset($_POST['cancel_totp']) && $challengeUser !== '') {
		unset($_SESSION['admincp_auth_challenge_user']);
		$challengeUser = '';
		session_regenerate_id(true);
	} elseif($challengeUser !== '') {
		$code = isset($_POST['totp_code']) && is_string($_POST['totp_code']) ? trim($_POST['totp_code']) : '';
		if(!AdminCPAuth::reserveAttempt($ipAddress, $challengeUser)) {
			$error = 'Se alcanzó el límite de intentos. Espera 15 minutos antes de volver a intentarlo.';
		} elseif(AdminCPAuth::consumeTotp($challengeUser, $code)) {
			AdminCPAuth::clearFailures($ipAddress, $challengeUser);
			unset($_SESSION['admincp_auth_challenge_user']);
			if(!session_regenerate_id(true)) {
				$error = 'No se pudo asegurar la sesión administrativa. Inicia sesión otra vez.';
			} else {
				AdminCPAuth::logEvent($challengeUser, 'login_success');
				$_SESSION['admincp_auth_verified'] = true;
				$_SESSION['admincp_auth_username'] = $challengeUser;
				$_SESSION['admincp_auth_last_activity'] = time();
				header('Location: index.php');
				exit;
			}
		} else {
			AdminCPAuth::logEvent($challengeUser, 'login_failure');
			$error = 'El código no es válido. Comprueba la hora de tu dispositivo e inténtalo de nuevo.';
		}
	} else {
		$username = $legacyBootstrap ? (string)$_SESSION['username'] : (isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '');
		if(!AdminCPAuth::reserveAttempt($ipAddress, $username)) {
			$error = 'Se alcanzó el límite de intentos. Espera 15 minutos antes de volver a intentarlo.';
		} elseif($legacyBootstrap) {
			$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
			$confirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
			if(strlen($password) < 12 || strlen($password) > 72 || !hash_equals($password, $confirm) || !AdminCPAuth::createUser($username, $password)) {
				AdminCPAuth::logEvent($username, 'setup_failure');
				$error = 'No se pudo crear la credencial administrativa. Revisa la contraseña y los permisos de includes/config.';
			} else {
				AdminCPAuth::clearFailures($ipAddress, $username);
				if(!session_regenerate_id(true)) {
					$error = 'La credencial se guardó, pero no se pudo asegurar la sesión. Inicia sesión otra vez.';
				} else {
					AdminCPAuth::logEvent($username, 'setup_success');
					$_SESSION['admincp_auth_verified'] = true;
					$_SESSION['admincp_auth_username'] = $username;
					$_SESSION['admincp_auth_last_activity'] = time();
					header('Location: index.php');
					exit;
				}
			}
		} else {
			$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
			if(!AdminCPAuth::verifyPassword($username, $password)) {
				AdminCPAuth::logEvent($username, 'login_failure');
				$error = 'Usuario o contraseña administrativa no válidos.';
			} elseif(AdminCPAuth::isTotpEnabled($username)) {
				if(!session_regenerate_id(true)) {
					$error = 'No se pudo iniciar el reto de seguridad. Inténtalo otra vez.';
				} else {
					$_SESSION['admincp_auth_challenge_user'] = $username;
					$challengeUser = $username;
				}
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

$title = $challengeUser !== '' ? 'Verificación adicional' : ($legacyBootstrap ? 'Configurar acceso AdminCP' : 'Acceso AdminCP');
$logoUrl = 'https://i.imgur.com/2SRHsS1.png';
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="dark">
	<title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> | ConfigServerMU</title>
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/webengine.css">
	<style>
		:root { color-scheme: dark; font-family: Inter, "Segoe UI", Arial, sans-serif; background: #070d16; color: #e7eef8; }
		* { box-sizing: border-box; }
		body.auth-page { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 28px 16px; color: #e7eef8; background: radial-gradient(ellipse at 50% 0%, #14253b 0, #0b1421 42%, #070d16 78%); font-family: Inter, "Segoe UI", Arial, sans-serif; }
		.auth-wrap { width: min(100%, 440px); }
		.auth-brand { display: flex; justify-content: center; align-items: center; min-height: 92px; margin: 0 0 18px; }
		.auth-brand img { display: block; width: min(78%, 310px); height: 82px; object-fit: contain; }
		.auth-card { padding: clamp(24px, 6vw, 38px); border: 1px solid #29394c; border-radius: 14px; background: linear-gradient(160deg, rgba(18, 29, 43, .98), rgba(10, 17, 26, .98)); box-shadow: 0 26px 70px rgba(0,0,0,.42), inset 0 1px rgba(255,255,255,.035); }
		.auth-eyebrow { margin: 0 0 8px; color: #55c5f0; font-size: 12px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }
		.auth-title { margin: 0; color: #f5f8fc; font-size: clamp(25px, 6vw, 30px); font-weight: 700; line-height: 1.2; }
		.auth-copy { margin: 12px 0 24px; color: #aab8c8; font-size: 14px; line-height: 1.6; }
		.auth-form { display: grid; gap: 16px; }
		.auth-field { display: grid; gap: 7px; }
		.auth-field label { color: #d7e0eb; font-size: 13px; font-weight: 650; }
		.auth-field input { width: 100%; min-height: 46px; padding: 11px 13px; border: 1px solid #384b61; border-radius: 7px; color: #f5f8fc; background: #090f17; box-shadow: none; font-size: 15px; }
		.auth-field input:focus { border-color: #16a7e0; outline: 3px solid rgba(22,167,224,.22); outline-offset: 1px; }
		.auth-field input[readonly] { color: #aebccd; background: #111a25; }
		.auth-submit { min-height: 46px; border: 1px solid #168fd0; border-radius: 7px; color: #fff; background: linear-gradient(180deg, #078bc9, #0568ad); font-size: 14px; font-weight: 700; }
		.auth-submit:hover, .auth-submit:focus { color: #fff; background: #087fbb; }
		.auth-submit:focus-visible, .auth-cancel:focus-visible { outline: 3px solid #8ce2ff; outline-offset: 3px; }
		.auth-cancel { min-height: 42px; border: 1px solid #405267; border-radius: 7px; color: #d5deea; background: transparent; }
		.auth-cancel:hover { color: #fff; background: #1a2838; }
		.auth-alert { margin: 0 0 18px; padding: 12px 14px; border: 1px solid #a93d46; border-radius: 7px; color: #ffd9dc; background: #3a171d; font-size: 13px; line-height: 1.5; }
		.auth-foot { margin: 18px 0 0; color: #78889a; font-size: 12px; line-height: 1.5; text-align: center; }
		@media (max-width: 420px) { body.auth-page { padding: 18px 12px; } .auth-brand { min-height: 70px; margin-bottom: 12px; } .auth-brand img { height: 64px; } .auth-card { border-radius: 11px; } }
		@media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; animation-duration: .01ms !important; } }
	</style>
</head>
<body class="auth-page">
	<main class="auth-wrap">
		<div class="auth-brand"><img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="ConfigServerMU"></div>
		<section class="auth-card" aria-labelledby="auth-title">
			<p class="auth-eyebrow">WebEngine · ConfigServerMU</p>
			<h1 class="auth-title" id="auth-title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1>
			<?php if($challengeUser !== '') { ?>
				<p class="auth-copy">La verificación en dos pasos está activada para esta cuenta. Escribe el código actual de tu aplicación autenticadora.</p>
			<?php } elseif($legacyBootstrap) { ?>
				<p class="auth-copy">Crea una contraseña propia para el AdminCP. La autenticación de Google Authenticator se configura opcionalmente dentro del panel.</p>
			<?php } else { ?>
				<p class="auth-copy">Inicia sesión con tu usuario y contraseña administrativos. La cuenta del juego no es necesaria.</p>
			<?php } ?>
			<?php if($error !== '') { ?><div class="auth-alert" role="alert" aria-live="assertive"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
			<?php if($challengeUser !== '') { ?>
				<form class="auth-form" method="post" autocomplete="off">
					<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken('admincp_auth_csrf'), ENT_QUOTES, 'UTF-8'); ?>">
					<div class="auth-field"><label for="admin-totp">Código de seis dígitos</label><input id="admin-totp" type="text" name="totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus required></div>
					<button class="btn btn-block auth-submit" type="submit">Verificar e ingresar</button>
					<button class="btn btn-block auth-cancel" type="submit" name="cancel_totp" value="1">Volver al inicio de sesión</button>
				</form>
			<?php } else { ?>
				<form class="auth-form" method="post" autocomplete="off">
					<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken('admincp_auth_csrf'), ENT_QUOTES, 'UTF-8'); ?>">
					<div class="auth-field"><label for="admin-username">Usuario AdminCP</label><input id="admin-username" type="text" name="username" maxlength="32" autocomplete="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $legacyBootstrap ? 'readonly' : ''; ?> required></div>
					<div class="auth-field"><label for="admin-password"><?php echo $legacyBootstrap ? 'Nueva contraseña administrativa' : 'Contraseña administrativa'; ?></label><input id="admin-password" type="password" name="password" <?php echo $legacyBootstrap ? 'minlength="12"' : ''; ?> maxlength="72" autocomplete="<?php echo $legacyBootstrap ? 'new-password' : 'current-password'; ?>" required></div>
					<?php if($legacyBootstrap) { ?><div class="auth-field"><label for="admin-password-confirm">Confirmar contraseña</label><input id="admin-password-confirm" type="password" name="password_confirm" minlength="12" maxlength="72" autocomplete="new-password" required></div><?php } ?>
					<button class="btn btn-block auth-submit" type="submit"><?php echo $legacyBootstrap ? 'Crear acceso y entrar' : 'Iniciar sesión'; ?></button>
				</form>
			<?php } ?>
		</section>
		<p class="auth-foot">Acceso administrativo protegido · ConfigServerMU</p>
	</main>
</body>
</html>
