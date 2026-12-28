<?php

require_once __DIR__ . '/../includes/classes/class.validator.php';
require_once __DIR__ . '/../includes/classes/class.credits.php';

class FixtureCreditSystem extends CreditSystem {
	public $fixtureConfigs = array();

	public function showConfigs($singleConfig = false) {
		return $this->fixtureConfigs;
	}
}

$system = (new ReflectionClass('FixtureCreditSystem'))->newInstanceWithoutConstructor();
$system->fixtureConfigs = array(
	array('config_id' => 1, 'config_title' => '<script>alert(1)</script>'),
	array('config_id' => 2, 'config_title' => 'Créditos & monedas'),
	array('config_id' => '3" onfocus="alert(1)', 'config_title' => 'Opción inválida'),
);
$html = $system->buildSelectInput('pack_1_currency', 1, 'form-control" onfocus="alert(1)');

if(strpos($html, '<script>alert(1)</script>') !== false || strpos($html, '&lt;script&gt;alert(1)&lt;/script&gt;') === false) {
	fwrite(STDERR, "El título del crédito no quedó escapado en el HTML.\n");
	exit(1);
}
if(strpos($html, 'class="form-control&quot; onfocus=&quot;alert(1)"') === false || strpos($html, '3&quot; onfocus') !== false) {
	fwrite(STDERR, "Los atributos o IDs del selector no se validaron.\n");
	exit(1);
}
if(strpos($html, 'value="1" selected') === false || strpos($html, 'Créditos &amp; monedas') === false || strpos($html, '>Ninguno</option>') === false) {
	fwrite(STDERR, "El selector perdió su selección o etiquetas de texto.\n");
	exit(1);
}

echo 'CreditSystem: títulos y atributos escapados, IDs inválidos omitidos y selección preservada.' . PHP_EOL;
