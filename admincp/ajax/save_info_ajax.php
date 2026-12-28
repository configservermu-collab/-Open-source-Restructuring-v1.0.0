<?php
header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/../../includes/ajax_bootstrap.php');

if(!admincpAjaxAuthorized(true, true)) {
    http_response_code(403);
    echo json_encode(array('success' => false, 'message' => 'No autorizado.'));
    exit;
}
$infoFile = __PATH_CONFIGS__ . 'info_config.json';
$data = is_file($infoFile) ? json_decode(file_get_contents($infoFile), true) : array();
if(!is_array($data)) $data = array();
$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
$section = isset($_POST['section']) && ctype_digit((string)$_POST['section']) ? (int)$_POST['section'] : -1;
$field = isset($_POST['field']) && is_string($_POST['field']) ? $_POST['field'] : '';
$type = isset($_POST['type']) && is_string($_POST['type']) ? $_POST['type'] : '';
$value = isset($_POST['value']) && is_scalar($_POST['value']) ? (string)$_POST['value'] : '';
if($section < 0 || $section > 500 || ($field !== '' && !preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $field))) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'message' => 'Parámetros inválidos.'));
    exit;
}
switch($action) {
    case 'create_section':
        if(!isset($data[$section]) && in_array($type, array('table', 'video'), true)) {
            $data[$section] = array('title' => $type === 'video' ? 'Nuevo Video' : 'Nueva Tabla', 'type' => $type);
            if($type === 'table') $data[$section]['rows'] = array();
            if($type === 'video') $data[$section]['url'] = '';
        }
        break;
    case 'add_row':
        if(isset($data[$section]) && isset($data[$section]['type']) && $data[$section]['type'] === 'table') $data[$section]['rows'][] = array('', '');
        break;
    case 'delete_row':
        $row = isset($_POST['row']) && ctype_digit((string)$_POST['row']) ? (int)$_POST['row'] : -1;
        if($row >= 0 && isset($data[$section]['rows'][$row])) {
            unset($data[$section]['rows'][$row]);
            $data[$section]['rows'] = array_values($data[$section]['rows']);
        }
        break;
    case 'delete_section':
        if(isset($data[$section])) { unset($data[$section]); $data = array_values($data); }
        break;
    default:
        if(isset($data[$section])) {
            if($type === 'table') {
                $row = isset($_POST['row']) && ctype_digit((string)$_POST['row']) ? (int)$_POST['row'] : -1;
                $col = isset($_POST['col']) && ctype_digit((string)$_POST['col']) ? (int)$_POST['col'] : -1;
                if($row >= 0 && $row <= 500 && $col >= 0 && $col <= 1) {
                    if(!isset($data[$section]['rows'][$row])) $data[$section]['rows'][$row] = array('', '');
                    $data[$section]['rows'][$row][$col] = $value;
                }
            } elseif($field !== '') {
                $data[$section][$field] = $value;
            }
        }
        break;
}
$encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
if(!is_string($encoded) || file_put_contents($infoFile, $encoded, LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(array('success' => false, 'message' => 'No se pudo guardar la información.'));
    exit;
}
echo json_encode(array('success' => true));