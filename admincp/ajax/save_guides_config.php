<?php
header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/../../includes/ajax_bootstrap.php');

if(!admincpAjaxAuthorized(true, true)) {
    http_response_code(403);
    echo json_encode(array('success' => false, 'message' => 'No autorizado.'));
    exit;
}
if(!isset($_POST['config']) || !is_array($_POST['config'])) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'message' => 'Configuración inválida.'));
    exit;
}
$configFile = __DIR__ . '/../cache/guides_module_config.json';
$current = array();
if(is_file($configFile)) {
    $decoded = json_decode(file_get_contents($configFile), true);
    if(!is_array($decoded)) {
        http_response_code(500);
        echo json_encode(array('success' => false, 'message' => 'La configuración actual no es válida.'));
        exit;
    }
    $current = $decoded;
}
$input = $_POST['config'];
foreach($input as $key => $value) {
    if(!is_string($key) || !preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $key) || (!is_scalar($value) && $value !== null)) {
        http_response_code(400);
        echo json_encode(array('success' => false, 'message' => 'Configuración inválida.'));
        exit;
    }
}
if(isset($input['guides_short'])) $input['guides_short'] = $input['guides_short'] === 'on' || $input['guides_short'] === true;
$merged = array_merge($current, $input);
$encoded = json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
if(!is_string($encoded) || file_put_contents($configFile, $encoded, LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(array('success' => false, 'message' => 'No se pudo guardar la configuración.'));
    exit;
}
echo json_encode(array('success' => true));