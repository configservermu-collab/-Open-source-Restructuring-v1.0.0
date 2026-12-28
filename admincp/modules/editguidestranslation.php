<?php
if(!defined('access')) define('access', 'admincp');
require_once(__DIR__ . '/../../includes/webengine.php');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');

if(!isLoggedIn() || !isset($_SESSION['username']) || !canAccessAdminCP($_SESSION['username'])) {
	header('Location: ../index.php');
	exit;
}
if(!isAdmincpAuthenticated($_SESSION['username'])) {
	header('Location: ../auth.php');
	exit;
}

if(!isset($_GET['id']) || !is_string($_GET['id']) || !ctype_digit($_GET['id']) || (int)$_GET['id'] <= 0
	|| !isset($_GET['language']) || !is_string($_GET['language']) || !preg_match('/\A[a-z]{2}(?:-[a-z]{2})?\z/i', $_GET['language'])) {
	http_response_code(400);
	exit('Parámetros de traducción inválidos.');
}
$guideId = (int)$_GET['id'];
$language = strtolower(trim($_GET['language']));

$guidePath = __DIR__ . '/../../guides/' . $guideId . '.json';
if (!is_file($guidePath)) {
	http_response_code(404);
	exit('Guía no encontrada.');
}

$guideData = json_decode(file_get_contents($guidePath), true);
if(!is_array($guideData)) {
	http_response_code(500);
	exit('No se pudo leer la guía.');
}
$translations = isset($guideData['translations']) && is_array($guideData['translations']) ? $guideData['translations'] : array();
$transData = isset($translations[$language]) && is_array($translations[$language]) ? $translations[$language] : array('guides_title' => '', 'guides_content' => '');

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Traducción</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { padding: 30px; background: #f0f0f0; }
    .box { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); max-width: 900px; margin: auto; }
    textarea { min-height: 200px; }
  </style>
</head>
<body>
<div class="box">
  <h4>Editar Traducción - Guía #<?php echo $guideId; ?> - [<?php echo strtoupper($language); ?>]</h4>

  <form id="translationForm">
    <input type="hidden" name="guides_id" value="<?php echo $guideId; ?>">
    <input type="hidden" name="language" value="<?php echo htmlspecialchars($language, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="translation_mode" value="update">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">

    <div class="mb-3">
      <label for="guides_title" class="form-label">Título</label>
    <input type="text" class="form-control" name="guides_title" id="guides_title" value="<?php echo htmlspecialchars((string)$transData['guides_title'], ENT_QUOTES, 'UTF-8'); ?>">
    </div>

    <div class="mb-3">
      <label for="guides_content" class="form-label">Contenido</label>
    <textarea class="form-control" name="guides_content" id="guides_content"><?php echo htmlspecialchars((string)$transData['guides_content'], ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <button type="submit" class="btn btn-primary">Guardar Traducción</button>
    <a href="<?php echo htmlspecialchars(__RELATIVE_ROOT__ . 'admincp/?module=manageguides', ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-secondary">Volver</a>
  </form>
</div>

<script>
document.getElementById('translationForm').addEventListener('submit', function(e) {
  e.preventDefault();
  let formData = new FormData(this);

  const endpoint = <?php echo json_encode(__RELATIVE_ROOT__ . 'admincp/ajax/save_translation.php', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
  fetch(endpoint, {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if(data.success) {
      alert(data.warning || 'Traducción guardada correctamente.');
      window.location.href = <?php echo json_encode(__RELATIVE_ROOT__ . 'admincp/?module=manageguides', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    } else {
      alert('Error: ' + data.message);
    }
  });
});
</script>
</body>
</html>
