<?php

require_once __DIR__ . '/../includes/functions.php';

$_SESSION = array();
if(isAdmincpAuthenticated()) throw new RuntimeException('Se aceptó una sesión AdminCP sin autenticación.');

$now = time();
$_SESSION = array(
	'username' => 'FixtureAdmin',
	'admincp_auth_verified' => true,
	'admincp_auth_username' => 'FixtureAdmin',
	'admincp_auth_last_activity' => $now - 60,
);
if(!isAdmincpAuthenticated('FixtureAdmin') || $_SESSION['admincp_auth_last_activity'] < $now) {
	throw new RuntimeException('Se rechazó o no se renovó una sesión AdminCP válida.');
}

$_SESSION['admincp_auth_username'] = 'DifferentAdmin';
if(isAdmincpAuthenticated('FixtureAdmin') || isset($_SESSION['admincp_auth_verified'])) {
	throw new RuntimeException('Se aceptó una sesión AdminCP asociada a otra cuenta.');
}

$_SESSION = array(
	'username' => 'FixtureAdmin',
	'admincp_auth_verified' => true,
	'admincp_auth_username' => 'FixtureAdmin',
	'admincp_auth_last_activity' => time() - 901,
);
if(isAdmincpAuthenticated('FixtureAdmin') || isset($_SESSION['admincp_auth_verified'])) {
	throw new RuntimeException('No venció una sesión AdminCP inactiva.');
}

$_SESSION = array(
	'username' => 'FixtureAdmin',
	'admincp_auth_verified' => true,
	'admincp_auth_username' => 'FixtureAdmin',
	'admincp_auth_last_activity' => time() + 1,
);
if(isAdmincpAuthenticated('FixtureAdmin') || isset($_SESSION['admincp_auth_verified'])) {
	throw new RuntimeException('Se aceptó una marca de tiempo futura de autenticación AdminCP.');
}

echo 'Sesión AdminCP: identidad vinculada, actividad renovada y expiración comprobadas.' . PHP_EOL;
