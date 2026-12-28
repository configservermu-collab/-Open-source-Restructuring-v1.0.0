<?php

require_once __DIR__ . '/../includes/classes/class.registrationverification.php';

$firstToken = RegistrationVerification::createToken();
$secondToken = RegistrationVerification::createToken();
if(strlen($firstToken) !== 48 || !ctype_xdigit($firstToken) || $firstToken === $secondToken) {
	throw new RuntimeException('El token nuevo no tiene el formato esperado o se repitió.');
}
if(!RegistrationVerification::matches($firstToken, $firstToken) || RegistrationVerification::matches($firstToken, $secondToken)) {
	throw new RuntimeException('La comparación de tokens no distingue el valor esperado.');
}

$now = 1800000000;
$expiresAt = RegistrationVerification::expiresAt((string)($now - 3600), '24', $now);
if($expiresAt !== $now + 23 * 3600) throw new RuntimeException('El vencimiento no respeta la fecha y el plazo configurados.');
if(!RegistrationVerification::isActive($now + 1, $now) || RegistrationVerification::isActive($now, $now)) {
	throw new RuntimeException('El enlace no respeta el límite exacto de vencimiento.');
}
if(RegistrationVerification::expiresAt('invalid', '24', $now) !== false
	|| RegistrationVerification::expiresAt((string)($now + 1), '24', $now) !== false
	|| RegistrationVerification::expiresAt((string)$now, '0', $now) !== false
	|| RegistrationVerification::expiresAt((string)PHP_INT_MAX, '24', PHP_INT_MAX) !== false) {
	throw new RuntimeException('Se aceptó una fecha o un plazo inválido.');
}

echo "OK: token impredecible, comparación y vencimiento de verificación cubiertos.\n";
