<?php

header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/../../includes/ajax_bootstrap.php');
require_once(__DIR__ . '/../../includes/classes/class.guides.php');

if($_SERVER['REQUEST_METHOD'] !== 'POST' || !isLoggedIn() || !isAdmincpAuthenticated()) {
    http_response_code(403);
    echo json_encode(array('status' => 'error', 'message' => 'No autorizado.'));
    exit;
}
if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
    http_response_code(403);
    echo json_encode(array('status' => 'error', 'message' => 'Solicitud no válida.'));
    exit;
}

if(!isset($_POST['id'], $_POST['title'], $_POST['content'], $_POST['author'], $_POST['date'])
    || !is_string($_POST['id']) || !ctype_digit($_POST['id']) || (int)$_POST['id'] <= 0
    || !is_string($_POST['title']) || trim($_POST['title']) === '' || strlen($_POST['title']) > 255 || preg_match('//u', $_POST['title']) !== 1
    || !is_string($_POST['content']) || trim($_POST['content']) === '' || strlen($_POST['content']) > 200000 || preg_match('//u', $_POST['content']) !== 1
    || !is_string($_POST['author']) || strlen($_POST['author']) > 120 || preg_match('//u', $_POST['author']) !== 1
    || !is_string($_POST['date']) || strlen($_POST['date']) > 64) {
    http_response_code(400);
    echo json_encode(array('status' => 'error', 'message' => 'Faltan datos válidos.'));
    exit;
}

try {
    $guides = new Guides();
    if(!$guides->isGuidesDirWritable()) {
        throw new RuntimeException('La carpeta de guías no está disponible para escritura.');
    }
    if(!$guides->editGuides((int)$_POST['id'], trim($_POST['title']), $_POST['content'], trim($_POST['author']), 0, trim($_POST['date']))) {
        http_response_code(400);
        echo json_encode(array('status' => 'error', 'message' => 'No se pudo actualizar la guía.'));
        exit;
    }
    $guides->cacheGuides();
    $guides->updateGuidesCacheIndex();
    echo json_encode(array('status' => 'success', 'message' => 'Guía actualizada correctamente.'));
} catch(Exception $exception) {
    http_response_code(500);
    echo json_encode(array('status' => 'error', 'message' => 'No se pudo actualizar la guía.'));
}
