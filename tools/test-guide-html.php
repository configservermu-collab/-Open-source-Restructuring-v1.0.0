<?php

require_once __DIR__ . '/../includes/classes/class.guidehtml.php';

$input = '<h2>Guía segura</h2><p onclick="alert(1)">Texto <strong>válido</strong><script>alert(2)</script></p>'
	. '<a href="javascript:alert(3)" target="_blank">enlace malo</a>'
	. '<a href="https://example.com" target="_blank" onclick="alert(4)">enlace bueno</a>'
	. '<img src="data:text/html,alert(5)" onerror="alert(6)" alt="imagen">'
	. '<svg onload="alert(7)"><text>activo</text></svg><iframe src="https://example.com"></iframe>'
	. '<table><tr><td colspan="2">tabla</td></tr></table>';

$output = GuideHtml::sanitize($input);
$required = array('<h2>Guía segura</h2>', '<strong>válido</strong>', 'href="https://example.com"', 'rel="noopener noreferrer"', '<td colspan="2">tabla</td>');
foreach($required as $fragment) {
	if(strpos($output, $fragment) === false) throw new RuntimeException('Falta contenido permitido: ' . $fragment);
}
$forbidden = array('onclick', 'onerror', 'javascript:', 'data:text', '<script', '<svg', '<iframe', 'alert(');
foreach($forbidden as $fragment) {
	if(stripos($output, $fragment) !== false) throw new RuntimeException('Se conservó contenido activo: ' . $fragment);
}

$safeScriptInput = GuideHtml::sanitize('<script>texto activo</script>');
if(stripos($safeScriptInput, '<script') !== false) throw new RuntimeException('El resultado conservó una etiqueta activa.');

echo "OK: HTML de guías filtrado y formato enriquecido conservado.\n";
