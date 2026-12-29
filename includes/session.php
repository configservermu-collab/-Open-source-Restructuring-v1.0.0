<?php

require_once(__DIR__ . '/classes/class.proxytrust.php');

function webengineStartSession($name = 'WebEngine126') {
	if(session_status() === PHP_SESSION_ACTIVE) return true;

	session_name($name);
	$proxyPeer = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
	$forwardedProto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && is_string($_SERVER['HTTP_X_FORWARDED_PROTO']) ? strtolower(trim($_SERVER['HTTP_X_FORWARDED_PROTO'])) : '';
	$trustedProxyHttps = WebEngineProxyTrust::getForwardedProtocol($proxyPeer, $forwardedProto) === 'https';
	$secureCookie = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
		|| (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
		|| $trustedProxyHttps;

	ini_set('session.use_strict_mode', '1');
	ini_set('session.use_only_cookies', '1');
	ini_set('session.use_trans_sid', '0');
	session_set_cookie_params(array(
		'lifetime' => 0,
		'path' => '/',
		'secure' => $secureCookie,
		'httponly' => true,
		'samesite' => 'Lax',
	));

	return session_start();
}

function webengineDestroySession() {
	if(session_status() !== PHP_SESSION_ACTIVE) return false;
	$_SESSION = array();
	if(ini_get('session.use_cookies')) {
		$params = session_get_cookie_params();
		$cookieOptions = array(
			'expires' => time() - 42000,
			'path' => isset($params['path']) && $params['path'] !== '' ? $params['path'] : '/',
			'domain' => isset($params['domain']) ? $params['domain'] : '',
			'secure' => !empty($params['secure']),
			'httponly' => !empty($params['httponly']),
			'samesite' => isset($params['samesite']) && $params['samesite'] !== '' ? $params['samesite'] : 'Lax',
		);
		setcookie(session_name(), '', $cookieOptions);
	}
	return session_destroy();
}
