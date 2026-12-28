<?php

require_once __DIR__ . '/../includes/classes/class.publiccontactlink.php';

$cases = array(
	'correo valido' => array('soporte@example.com', 'mailto:soporte@example.com'),
	'URL HTTPS' => array('https://example.com/soporte', 'https://example.com/soporte'),
	'URL HTTP' => array('http://example.com/soporte', 'http://example.com/soporte'),
	'esquema JavaScript rechazado' => array('javascript:alert(1)', false),
	'esquema data rechazado' => array('data:text/html,test', false),
	'URL relativa rechazada' => array('/admincp', false),
	'URL con credenciales rechazada' => array('https://user:pass@example.com/', false),
	'valor vacio rechazado' => array('', false),
	'control rechazado' => array("https://example.com/\npath", false),
);

foreach($cases as $name => $case) {
	$actual = PublicContactLink::resolve($case[0]);
	if($actual !== $case[1]) {
		fwrite(STDERR, 'Fallo: ' . $name . PHP_EOL);
		exit(1);
	}
}

echo 'Enlaces de contacto: correo y URL HTTP(S) validos; esquemas y valores inseguros rechazados.' . PHP_EOL;
