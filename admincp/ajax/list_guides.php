<?php
header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/../../includes/ajax_bootstrap.php');

if(!admincpAjaxAuthorized(false, false)) {
    http_response_code(403);
    echo json_encode(array('success' => false, 'message' => 'No autorizado.'));
    exit;
}
$guidesDir = __DIR__ . '/../../guides/';
$files = is_dir($guidesDir) ? glob($guidesDir . '*.json') : array();
$guides = array();
foreach($files as $file) {
    $content = json_decode(file_get_contents($file), true);
    if(!is_array($content) || !isset($content['guides_id'])) continue;
    $guides[] = array(
        'guides_id' => (int)$content['guides_id'],
        'guides_title' => isset($content['guides_title']) ? $content['guides_title'] : '',
        'guides_author' => isset($content['guides_author']) ? $content['guides_author'] : '',
        'guides_date' => isset($content['guides_date']) ? $content['guides_date'] : '',
        'translations' => isset($content['translations']) && is_array($content['translations']) ? array_keys($content['translations']) : array(),
    );
}
echo json_encode(array('success' => true, 'data' => $guides), JSON_UNESCAPED_UNICODE);