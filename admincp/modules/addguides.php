<?php
/**
 * AdminCP - Publicar Guía con Portada y Miniatura
 * - Sube 2 imágenes (cover y thumb)
 * - Inyecta metadatos en el contenido: <!--GUIDE_META cover="..." thumb="..." -->
 * - Guarda la guía usando la clase Guides (sin romper compatibilidad)
 */


require_once(__DIR__ . '/../../includes/classes/class.guides.php');
$Guides = new Guides();
loadModuleConfigs('guides');

function _guides_upload_image($field,$prefix){
  if(!isset($_FILES[$field])) return '';
  if(!is_array($_FILES[$field]) || !isset($_FILES[$field]['error'])) throw new Exception('No se pudo recibir la imagen.');
  if($_FILES[$field]['error']===UPLOAD_ERR_NO_FILE) return '';
  if($_FILES[$field]['error']!==UPLOAD_ERR_OK || !isset($_FILES[$field]['tmp_name'],$_FILES[$field]['size']) || !is_string($_FILES[$field]['tmp_name'])) throw new Exception('No se pudo recibir la imagen.');
  if((int)$_FILES[$field]['size']>8*1024*1024) throw new Exception('La imagen no puede superar los 8 MB.');
  $imageInfo=@getimagesize($_FILES[$field]['tmp_name']);
  if($imageInfo===false) throw new Exception('El archivo recibido no es una imagen válida.');
  $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
  if(!isset($extensions[$imageInfo['mime']])) throw new Exception('El formato de imagen no está permitido.');
  $directory=__DIR__.'/../../includes/uploads/guides';
  if(!is_dir($directory)&&!@mkdir($directory,0755,true)) throw new Exception('No se pudo crear la carpeta de imágenes.');
  if(!is_writable($directory)) throw new Exception('La carpeta de imágenes no está disponible para escritura.');
  $filename=$prefix.'_'.bin2hex(random_bytes(8)).'.'.$extensions[$imageInfo['mime']];
  $destination=$directory.DIRECTORY_SEPARATOR.$filename;
  if(!move_uploaded_file($_FILES[$field]['tmp_name'],$destination)) throw new Exception('No se pudo guardar la imagen.');
  if(DIRECTORY_SEPARATOR!=='\\'&&(!function_exists('chmod')||!@chmod($destination,0644))){
    @unlink($destination);
    throw new Exception('No se pudieron aplicar permisos seguros a la imagen.');
  }
  return 'includes/uploads/guides/'.$filename;
}

function _guides_create($Guides,$title,$content,$author='Administrator'){
  if(method_exists($Guides,'addGuides')) return $Guides->addGuides($title,$content,$author,0);
  if(method_exists($Guides,'addGuide')) return $Guides->addGuide($title,$content,$author,0);
  if(method_exists($Guides,'saveGuide')){
    $rm=new ReflectionMethod($Guides,'saveGuide');
    if($rm->getNumberOfParameters()>=3) return $Guides->saveGuide($title,$content,$author);
    return $Guides->saveGuide(['title'=>$title,'content'=>$content,'author'=>$author,'status'=>0]);
  }
  if(method_exists($Guides,'create')) return $Guides->create(['title'=>$title,'content'=>$content,'author'=>$author,'status'=>0]);
  if(method_exists($Guides,'createGuide')) return $Guides->createGuide(['title'=>$title,'content'=>$content,'author'=>$author,'status'=>0]);
  throw new Exception('No existe método para crear guías en la clase Guides.');
}
function _rebuild_guides_cache($Guides){
  if(method_exists($Guides,'cacheGuides')) $Guides->cacheGuides();
}
?>

<div class="csmu-wrap">
  <div class="csmu-head">
    <h1 class="csmu-title">Publicar Guía</h1>
    <p class="csmu-sub">Crear nueva guía con portada y miniatura.</p>
  </div>

  <?php
  if(!$Guides->isGuidesDirWritable()){
    message('error','La carpeta de guías no es escribible. Verificá permisos en <code>/includes/cache/guides/</code>.');
    return;
  }

  if(isset($_POST['guides_submit']) && $_POST['guides_submit']==='ok'){
    $coverRel='';
    $thumbRel='';
    try{
      if(!isset($_POST['guides_title'],$_POST['guides_content'])||!is_string($_POST['guides_title'])||!is_string($_POST['guides_content'])) throw new Exception('Completa el título y el contenido de la guía.');
      $title=trim($_POST['guides_title']);
      $content=$_POST['guides_content'];
      $author=isset($_POST['guides_author'])&&is_string($_POST['guides_author'])?trim($_POST['guides_author']):'Administrator';
      if($title===''||strlen($title)>255||preg_match('//u',$title)!==1||trim($content)===''||strlen($content)>200000||preg_match('//u',$content)!==1) throw new Exception('Los datos de la guía no son válidos.');
      if($author===''||strlen($author)>120||preg_match('//u',$author)!==1) throw new Exception('El autor de la guía no es válido.');

      $coverRel=_guides_upload_image('guide_cover','cover');
      $thumbRel=_guides_upload_image('guide_thumb','thumb');

      $meta='<!--GUIDE_META';
      if($coverRel) $meta.=' cover="'.htmlspecialchars($coverRel,ENT_QUOTES,'UTF-8').'"';
      if($thumbRel) $meta.=' thumb="'.htmlspecialchars($thumbRel,ENT_QUOTES,'UTF-8').'"';
      $meta.=' -->';
      if(preg_match('/<!--\s*GUIDE_META.*?-->/i',$content)){
        $content=preg_replace('/<!--\s*GUIDE_META.*?-->/i',$meta,$content,1);
      }else{
        $content=$meta."\n".$content;
      }

      if(!_guides_create($Guides,$title,$content,$author)) throw new Exception('No se pudo guardar la guía.');
      _rebuild_guides_cache($Guides);
      message('success','Guía publicada correctamente.');
      redirect(1,'admincp/?module=manageguides');
    }catch(Throwable $e){
      foreach(array($coverRel,$thumbRel) as $uploadedImage) {
        if($uploadedImage !== '') @unlink(__DIR__ . '/../../' . $uploadedImage);
      }
      message('error','Error al guardar: '.$e->getMessage());
    }
  }
  ?>

  <div class="csmu-card">
    <div class="csmu-card-h">Formulario de Guía</div>
    <div class="csmu-card-b">
      <form role="form" method="post" enctype="multipart/form-data" class="csmu-form">

        <div class="form-group mb-3">
          <label for="g_title">Título</label>
          <input type="text" class="csmu-input" id="g_title" name="guides_title" placeholder="Título de la guía" required>
        </div>

        <div class="row mb-3" style="display:flex;gap:12px;">
          <div class="col-sm-6" style="flex:1;">
            <label>Imagen de Portada (1200×500)</label>
            <input type="file" name="guide_cover" accept=".jpg,.jpeg,.png,.webp,.gif" class="csmu-input">
          </div>
          <div class="col-sm-6" style="flex:1;">
            <label>Miniatura (250×250)</label>
            <input type="file" name="guide_thumb" accept=".jpg,.jpeg,.png,.webp,.gif" class="csmu-input">
          </div>
        </div>

        <div class="form-group mb-3">
          <label for="guides_content">Contenido</label>
          <textarea name="guides_content" id="guides_content"></textarea>
        </div>

        <div class="form-group mb-3">
          <label for="g_author">Autor</label>
          <input type="text" class="csmu-input" id="g_author" name="guides_author" value="Administrator">
        </div>

        <button type="submit" class="csmu-btn csmu-btn-primary" name="guides_submit" value="ok">Publicar</button>
      </form>
    </div>
  </div>
</div>

<script src="//cdn.ckeditor.com/4.7.3/full/ckeditor.js"></script>
<script> CKEDITOR.replace('guides_content',{language:'es'}); </script>

<style>
:root{
  --panel:#151517;--panel2:#1b1b1e;--text:#f0f0f0;--muted:#a6a6ad;
  --border:#26262b;--accent:#ff7a18;--accent2:#ffa047;
}
.csmu-wrap{color:var(--text);}
.csmu-head{margin-bottom:18px}
.csmu-title{margin:0;font-size:26px;color:var(--accent);}
.csmu-sub{color:var(--muted);font-size:14px}
.csmu-card{background:var(--panel);border:1px solid var(--border);border-radius:12px;margin-bottom:20px;box-shadow:0 8px 24px rgba(0,0,0,.45)}
.csmu-card-h{padding:12px 16px;background:linear-gradient(180deg,var(--panel2),var(--panel));border-bottom:1px solid var(--border);font-weight:600}
.csmu-card-b{padding:16px}
.csmu-input{background:#101013;border:1px solid var(--border);border-radius:8px;color:var(--text);padding:8px 12px;width:100%}
.csmu-input:focus{border-color:var(--accent);outline:none;box-shadow:0 0 0 2px rgba(255,122,24,.25)}
.csmu-btn{border:1px solid var(--border);background:var(--panel2);color:var(--text);border-radius:8px;padding:10px 16px;cursor:pointer;text-decoration:none;display:inline-block}
.csmu-btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#111;border-color:transparent;font-weight:700}
.csmu-btn-primary:hover{opacity:.9;color:#000}
</style>
