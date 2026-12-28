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
if($id <= 0) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'message' => 'Identificador inválido.'));
    exit;
}

try {
    $guides = new Guides();
    $guides->setId($id);
    if(!$guides->deleteGuide()) {
        http_response_code(404);
        echo json_encode(array('success' => false, 'message' => 'La guía no existe o no se pudo eliminar.'));
        exit;
    }
    $guides->cacheGuides();
} catch(Throwable $exception) {
    http_response_code(500);
    echo json_encode(array('success' => false, 'message' => 'No se pudo eliminar la guía.'));
    exit;
}

echo json_encode(array('success' => true));
