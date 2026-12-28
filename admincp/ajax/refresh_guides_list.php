<?php
header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/../../includes/ajax_bootstrap.php');

if(!admincpAjaxAuthorized(true, true)) {
    http_response_code(403);
    echo json_encode(array('success' => false, 'message' => 'No autorizado.'));
    exit;
}
$guidesDir = __DIR__ . '/../../guides/';
if(!is_dir($guidesDir) || !is_writable($guidesDir)) {
    http_response_code(500);
    echo json_encode(array('success' => false, 'message' => 'La carpeta de guías no está disponible.'));
    exit;
}
$index = array();
foreach(glob($guidesDir . '*.json') as $file) {
    if(basename($file) === 'index.json') continue;
    $content = json_decode(file_get_contents($file), true);
    if(!is_array($content) || !isset($content['guides_id'])) continue;
    $index[] = array(
        'guides_id' => (int)$content['guides_id'],
        'guides_title' => isset($content['guides_title']) ? $content['guides_title'] : '',
        'guides_author' => isset($content['guides_author']) ? $content['guides_author'] : '',
        'guides_date' => isset($content['guides_date']) ? $content['guides_date'] : '',
        'translations' => isset($content['translations']) && is_array($content['translations']) ? array_keys($content['translations']) : array(),
    );
}
if(file_put_contents($guidesDir . 'index.json', json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(array('success' => false, 'message' => 'No se pudo actualizar el índice.'));
    exit;
}
echo json_encode(array('success' => true));