<?php
header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/../../includes/ajax_bootstrap.php');
require_once(__DIR__ . '/../../includes/classes/class.guides.php');

if(!admincpAjaxAuthorized(true, true)) {
    http_response_code(403);
    echo json_encode(array('success' => false, 'message' => 'No autorizado.'));
    exit;
}

$id = isset($_POST['id']) && is_string($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
$language = isset($_POST['language']) && is_string($_POST['language']) ? strtolower(trim($_POST['language'])) : '';
if($id <= 0 || !preg_match('/\A[a-z]{2}(?:-[a-z]{2})?\z/D', $language)) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'message' => 'Parámetros inválidos.'));
    exit;
}

try {
    $guides = new Guides();
    $guides->setId($id);
    $guides->setLanguage($language);
    if(!$guides->deleteTranslation()) {
        http_response_code(404);
        echo json_encode(array('success' => false, 'message' => 'Traducción no encontrada o no se pudo eliminar.'));
        exit;
    }
    $guides->cacheGuides();
} catch(Throwable $exception) {
    http_response_code(500);
    echo json_encode(array('success' => false, 'message' => 'No se pudo guardar el cambio.'));
    exit;
}

echo json_encode(array('success' => true));
