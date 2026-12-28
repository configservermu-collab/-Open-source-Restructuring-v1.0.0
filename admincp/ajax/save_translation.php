<?php
header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/../../includes/ajax_bootstrap.php');
require_once(__DIR__ . '/../../includes/classes/class.guides.php');

if($_SERVER['REQUEST_METHOD'] !== 'POST' || !isLoggedIn() || !isAdmincpAuthenticated()) {
	http_response_code(403);
	echo json_encode(array('success' => false, 'message' => 'No autorizado.'));
	exit;
}

$csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if(!webengineValidateCsrf($csrfToken)) {
	http_response_code(403);
	echo json_encode(array('success' => false, 'message' => 'Solicitud no válida.'));
	exit;
}

$guideId = isset($_POST['guides_id']) && is_string($_POST['guides_id']) && ctype_digit($_POST['guides_id']) ? (int)$_POST['guides_id'] : 0;
$language = isset($_POST['language']) && is_string($_POST['language']) ? strtolower(trim($_POST['language'])) : '';
$title = isset($_POST['guides_title']) && is_string($_POST['guides_title']) ? trim($_POST['guides_title']) : '';
$content = isset($_POST['guides_content']) && is_string($_POST['guides_content']) ? $_POST['guides_content'] : '';
$mode = isset($_POST['translation_mode']) && is_string($_POST['translation_mode']) ? $_POST['translation_mode'] : '';

if($guideId <= 0 || !in_array($mode, array('create', 'update'), true) || !preg_match('/\A[a-z]{2}(?:-[a-z]{2})?\z/D', $language)
	|| $title === '' || strlen($title) > 255 || preg_match('//u', $title) !== 1
	|| $content === '' || strlen($content) > 200000 || preg_match('//u', $content) !== 1) {
	http_response_code(400);
	echo json_encode(array('success' => false, 'message' => 'Los datos de la traducción no son válidos.'));
	exit;
}

try {
	$guides = new Guides();
	if(!$guides->isGuidesDirWritable()) {
		throw new RuntimeException('La carpeta de guías no está disponible para escritura.');
	}
	$guides->setId($guideId);
	$guides->setLanguage($language);
	if(!$guides->addOrUpdateTranslation($title, $content, $mode)) {
		$exists = $guides->translationExists();
		http_response_code($mode === 'create' && $exists ? 409 : 404);
		$message = $mode === 'create' && $exists ? 'Ya existe una traducción para ese idioma. Usa la opción de editar.' : 'La guía o la traducción ya no está disponible.';
		echo json_encode(array('success' => false, 'message' => $message));
		exit;
	}
	$cacheUpdated = $guides->cacheGuides();
	echo json_encode(array(
		'success' => true,
		'warning' => $cacheUpdated ? '' : 'La traducción se guardó, pero el índice de caché necesita actualizarse.'
	));
} catch(Throwable $exception) {
	http_response_code(500);
	echo json_encode(array('success' => false, 'message' => 'No se pudo guardar la traducción.'));
}
