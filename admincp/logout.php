<?php
define('access', 'admincp');
require_once('../includes/webengine.php');
if($_SERVER['REQUEST_METHOD'] !== 'POST' || !webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
	http_response_code(403);
	exit('Solicitud no válida.');
}
unset($_SESSION['admincp_auth_verified'], $_SESSION['admincp_auth_username'], $_SESSION['admincp_auth_last_activity'], $_SESSION['admincp_totp_pending_secret'], $_SESSION['admincp_auth_challenge_user']);
session_regenerate_id(true);
header('Location: auth.php');
exit;
