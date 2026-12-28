<?php

header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/../../includes/ajax_bootstrap.php');
require_once(__DIR__ . '/../../includes/classes/class.guides.php');

if($_SERVER['REQUEST_METHOD'] !== 'POST' || !isLoggedIn() || !isAdmincpAuthenticated()) {
    http_response_code(403);
    echo json_encode(array('error' => 'No autorizado.'));
    exit;
}
if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
    http_response_code(403);
    echo json_encode(array('error' => 'Solicitud no válida.'));
    exit;
}

if(!isset($_POST['title'], $_POST['content'], $_POST['author'])
    || !is_string($_POST['title']) || trim($_POST['title']) === '' || strlen($_POST['title']) > 255 || preg_match('//u', $_POST['title']) !== 1
    || !is_string($_POST['content']) || trim($_POST['content']) === '' || strlen($_POST['content']) > 200000 || preg_match('//u', $_POST['content']) !== 1
    || !is_string($_POST['author']) || strlen($_POST['author']) > 120 || preg_match('//u', $_POST['author']) !== 1) {
    http_response_code(400);
    echo json_encode(array('error' => 'Faltan datos válidos.'));
    exit;
}

try {
    $guides = new Guides();
    if(!$guides->isGuidesDirWritable()) {
        throw new RuntimeException('La carpeta de guías no está disponible para escritura.');
    }
    if(!$guides->addGuides(trim($_POST['title']), $_POST['content'], trim($_POST['author']), 0)) {
        http_response_code(500);
        echo json_encode(array('error' => 'No se pudo guardar la guía.'));
        exit;
    }
    $guides->cacheGuides();
    $guides->updateGuidesCacheIndex();
    echo json_encode(array('success' => true));
} catch(Exception $exception) {
    http_response_code(500);
    echo json_encode(array('error' => 'No se pudo guardar la guía.'));
}
