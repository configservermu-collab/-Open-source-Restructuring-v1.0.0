<?php
// Encabezado JSON
header('Content-Type: application/json');

require_once(__DIR__ . '/../../includes/ajax_bootstrap.php');
require_once(__DIR__ . '/../../includes/classes/class.guides.php');

if(!isLoggedIn() || !isAdmincpAuthenticated()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No autorizado.']);
    exit;
}

if($_SERVER['REQUEST_METHOD'] !== 'POST' || !webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Solicitud no válida.']);
    exit;
}

function guide_error($message) {
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

function guide_upload_image($field, $directory, $prefix) {
    if(!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return '';
    if($_FILES[$field]['error'] !== UPLOAD_ERR_OK) guide_error('No se pudo recibir la imagen.');
    if($_FILES[$field]['size'] > 8 * 1024 * 1024) guide_error('La imagen no puede superar los 8 MB.');

    $imageInfo = @getimagesize($_FILES[$field]['tmp_name']);
    if($imageInfo === false) guide_error('El archivo recibido no es una imagen válida.');

    $mimeExtensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];
    if(!isset($mimeExtensions[$imageInfo['mime']])) guide_error('Formato de imagen no permitido.');
    if(!is_dir($directory) && !@mkdir($directory, 0755, true)) guide_error('No se pudo crear la carpeta de imágenes.');
    if(!is_writable($directory)) guide_error('La carpeta de imágenes no es escribible.');

    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $mimeExtensions[$imageInfo['mime']];
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;
    if(!move_uploaded_file($_FILES[$field]['tmp_name'], $destination)) {
        guide_error('No se pudo guardar la imagen subida.');
    }
    if(DIRECTORY_SEPARATOR !== '\\' && (!function_exists('chmod') || !@chmod($destination, 0644))) {
        @unlink($destination);
        guide_error('No se pudieron aplicar permisos seguros a la imagen.');
    }

    return 'includes/uploads/guides/' . $filename;
}

function guide_update_meta($content, $cover, $thumb) {
    $meta = '<!--GUIDE_META';
    if($cover !== '') $meta .= ' cover="' . htmlspecialchars($cover, ENT_QUOTES, 'UTF-8') . '"';
    if($thumb !== '') $meta .= ' thumb="' . htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') . '"';
    $meta .= ' -->';

    if(preg_match('/<!--\s*GUIDE_META.*?-->/is', $content)) {
        return preg_replace('/<!--\s*GUIDE_META.*?-->/is', $meta, $content, 1);
    }
    return $meta . "\n" . $content;
}

// Directorio de guías
$Guides = new Guides();
$guidesDir = __DIR__ . '/../../guides/';
if(!$Guides->isGuidesDirWritable()) guide_error('La carpeta de guías no está disponible para escritura.');

// Verificar si vienen datos vía POST
$data = $_POST;
if(!isset($data['guides_title'], $data['guides_author'], $data['guides_content'])
    || !is_string($data['guides_title']) || !is_string($data['guides_author']) || !is_string($data['guides_content'])) {
    echo json_encode(['success' => false, 'message' => '❌ Datos incompletos.']);
    exit;
}
$title = trim($data['guides_title']);
$author = trim($data['guides_author']);
$content = $data['guides_content'];
if($title === '' || strlen($title) > 255 || preg_match('//u', $title) !== 1
    || $author === '' || strlen($author) > 120 || preg_match('//u', $author) !== 1
    || trim($content) === '' || strlen($content) > 200000 || preg_match('//u', $content) !== 1) {
    http_response_code(400);
    guide_error('Los datos de la guía no son válidos.');
}

// Determinar si es alta o edición, con el formato de ID del formulario.
$idValue = isset($data['guides_id']) && (is_string($data['guides_id']) || is_int($data['guides_id'])) ? (string)$data['guides_id'] : '';
if($idValue === '' || !ctype_digit($idValue)) guide_error('El identificador de la guía no es válido.');
$id = (int)$idValue;
$existingData = array();
if($id > 0) {
    $Guides->setId($id);
    $existingData = $Guides->getGuideData();
    if(!is_array($existingData)) {
        http_response_code(404);
        guide_error('La guía que intentas editar no existe o no se puede leer.');
    }
}

// Preparar datos
$guideData = [
    'guides_id' => $id,
    'guides_title' => $title,
    'guides_author' => $author,
    'guides_date' => time(),
    'guides_content' => $content
];

// Conservar traducciones anteriores si existen
if (isset($existingData['translations']) && is_array($existingData['translations'])) {
    $guideData['translations'] = $existingData['translations'];
}

// Conservar metadatos anteriores y reemplazarlos solo cuando se sube una imagen nueva.
$cover = '';
$thumb = '';
if(isset($existingData['guides_content'])) {
    if(preg_match('/cover="([^"]+)"/i', $existingData['guides_content'], $match)) $cover = $match[1];
    if(preg_match('/thumb="([^"]+)"/i', $existingData['guides_content'], $match)) $thumb = $match[1];
}
$uploadDir = __DIR__ . '/../../includes/uploads/guides';
$newCover = guide_upload_image('guide_cover', $uploadDir, 'cover');
$newThumb = guide_upload_image('guide_thumb', $uploadDir, 'thumb');
if($newCover !== '') $cover = $newCover;
if($newThumb !== '') $thumb = $newThumb;
$guideData['guides_content'] = guide_update_meta($guideData['guides_content'], $cover, $thumb);

// Persistir bajo el lock por guía y sustituir el JSON de forma atómica.
if($id > 0) {
    $saved = $Guides->updateGuideFields($id, array(
        'guides_title' => $guideData['guides_title'],
        'guides_author' => $guideData['guides_author'],
        'guides_date' => $guideData['guides_date'],
        'guides_content' => $guideData['guides_content']
    ));
} else {
    $createdId = $Guides->createGuide($guideData['guides_title'], $guideData['guides_content'], $guideData['guides_author'], 0);
    $saved = $createdId !== false;
    if($saved) $id = $createdId;
}
if(!$saved) {
    if($newCover !== '') @unlink(__DIR__ . '/../../' . $newCover);
    if($newThumb !== '') @unlink(__DIR__ . '/../../' . $newThumb);
    guide_error('No se pudo guardar la guía.');
}

// Éxito
$Guides->cacheGuides();
echo json_encode(['success' => true, 'id' => $id]);
exit;
