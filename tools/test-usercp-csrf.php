<?php

$modules = array('reset', 'resetstats', 'addstats', 'unstick', 'vote', 'clearpk', 'clearskilltree', 'buyzen', 'giftcode');
foreach($modules as $module) {
	$path = __DIR__ . '/../modules/usercp/' . $module . '.php';
	$source = file_get_contents($path);
	if(!is_string($source) || strpos($source, 'webengineValidateCsrf(') === false || strpos($source, 'name="csrf_token"') === false) {
		fwrite(STDERR, 'El módulo UserCP ' . $module . " debe validar CSRF y emitir su token.\n");
		exit(1);
	}
}

$giftCodeSource = file_get_contents(__DIR__ . '/../includes/classes/class.giftcode.php');
if(!is_string($giftCodeSource)
	|| strpos($giftCodeSource, 'AccountCharacter($Username)') === false
	|| strpos($giftCodeSource, 'in_array($Character_Name, $accountCharacters, true)') === false) {
	fwrite(STDERR, "GiftCode debe limitar el personaje a la cuenta autenticada.\n");
	exit(1);
}

$giftCodeModuleSource = file_get_contents(__DIR__ . '/../modules/usercp/giftcode.php');
if(!is_string($giftCodeModuleSource)
	|| strpos($giftCodeModuleSource, 'ini_set(\'display_errors\'') !== false
	|| strpos($giftCodeModuleSource, 'ini_set(\'display_startup_errors\'') !== false
	|| strpos($giftCodeModuleSource, 'error_reporting(E_ALL)') !== false) {
	fwrite(STDERR, "GiftCode no debe habilitar errores detallados para el usuario.\n");
	exit(1);
}

fwrite(STDOUT, "UserCP: nueve formularios y handlers CSRF; GiftCode limita personaje y errores detallados.\n");
