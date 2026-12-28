<?php

require_once __DIR__ . '/../includes/classes/class.webshop.php';
require_once __DIR__ . '/../includes/classes/class.webshop.ex101kor.php';

$expected = array(
	'WebShopNew' => array(
		'common', 'dB', 'creditSystem', 'iLevel_Array', 'iOption_Array', 'iType_Weapon_Array',
		'iType_Set_Array', 'iIndex_Wings2_Array', 'iIndex_Wings3_Array', 'iIndex_Pendants_Array',
		'iIndex_Rings_Array', 'iSocket_Weapons_Array', 'iSocket_Set_Array', 'iHarmony_Weapons_Array',
		'iHarmony_Staff_Array', 'iHarmony_Set_Array',
	),
	'WebShopEX101KOR' => array(
		'iLevel_Array', 'iOption_Array', 'iType_Weapon_Array', 'iType_Set_Array',
		'iIndex_Wings2_Array', 'iIndex_Wings3_Array', 'iIndex_Pendants_Array', 'iIndex_Rings_Array',
	),
);

foreach($expected as $className => $propertyNames) {
	$reflection = new ReflectionClass($className);
	foreach($propertyNames as $propertyName) {
		if(!$reflection->hasProperty($propertyName) || !$reflection->getProperty($propertyName)->isPublic()) {
			fwrite(STDERR, 'Propiedad publica ausente: ' . $className . '::$' . $propertyName . "\n");
			exit(1);
		}
	}
}

echo "WebShop: propiedades dinamicas declaradas publicamente en ambas variantes.\n";
