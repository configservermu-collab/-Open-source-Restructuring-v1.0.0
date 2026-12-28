<?php
/**
 * WebEngine CMS
 * https://webenginecms.org/
 *
 * @version 1.2.6
 * @author Lautaro Angelico <http://lautaroangelico.com/>
 * @copyright (c) 2013-2026 Lautaro Angelico, All Rights Reserved
 * @modified-by ConfigServerMU <https://configservermu.net/>
 * @copyright (c) 2026 ConfigServerMU, All Rights Reserved
 *
 * Licensed under the MIT license
 * http://opensource.org/licenses/MIT
 */

if(!defined('access') or !access or access != 'install') die();
?>
<h3>Agregar tareas cron</h3>
<p>Este paso registra las tareas internas de WebEngine. Cuando termines la instalación, abre <strong>AdminCP → Tools → Cron Job Manager</strong> para configurar la tarea maestra de cPanel mediante API o seguir las instrucciones manuales de la guía cPanel.</p>
<br />
<?php
try {
	$addRequested = isset($_POST['install_step_4_action']) && $_POST['install_step_4_action'] === 'add';
	$continueRequested = isset($_POST['install_step_4_submit']);
	if($addRequested || $continueRequested) {
		if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'install_csrf_token')) throw new Exception('El token de seguridad no es válido.');
	}

	if(isset($_SESSION['install_sql_db2'])) {
		$mudb = new dB($_SESSION['install_sql_host'], $_SESSION['install_sql_port'], $_SESSION['install_sql_db2'], $_SESSION['install_sql_user'], $_SESSION['install_sql_pass'], $_SESSION['install_sql_dsn']);
	} else {
		$mudb = new dB($_SESSION['install_sql_host'], $_SESSION['install_sql_port'], $_SESSION['install_sql_db1'], $_SESSION['install_sql_user'], $_SESSION['install_sql_pass'], $_SESSION['install_sql_dsn']);
	}

	if($mudb->dead) {
		throw new Exception('No se pudo conectar con la base de datos.');
	}

	foreach($install['cron_jobs'] as $key => $cron) {
		$cronPath = __PATH_CRON__ . $cron[2];
		if(!file_exists($cronPath)) throw new Exception('Falta uno o más archivos cron en el directorio de WebEngine.');
		$install['cron_jobs'][$key][] = md5_file($cronPath);
	}

	$error = false;
	$allCronsReady = true;
	echo '<div class="list-group">';
	foreach($install['cron_jobs'] as $cron) {
		$cronExists = false;
		$wasAdded = false;
		$registrationError = false;
		if($addRequested) {
			if(!$mudb->beginTransaction()) {
				$registrationError = true;
			} else {
				try {
					$existingCron = $mudb->query_fetch(
						'SELECT cron_id FROM '.WEBENGINE_CRON.' WITH (TABLOCKX, HOLDLOCK) WHERE cron_file_run = ?',
						array($cron[2])
					);
					if($existingCron === false) throw new Exception('No se pudo comprobar el registro de la tarea Cron.');
					$cronExists = is_array($existingCron);
					if(!$cronExists) {
						$added = $mudb->query('INSERT INTO '.WEBENGINE_CRON.' (cron_name,cron_description,cron_file_run,cron_run_time,cron_status,cron_protected,cron_file_md5) VALUES (?, ?, ?, ?, ?, ?, ?)', $cron);
						if(!$added) throw new Exception('No se pudo registrar la tarea Cron.');
						$cronExists = true;
						$wasAdded = true;
					}
					if(!$mudb->commit()) throw new Exception('No se pudo confirmar el registro de la tarea Cron.');
				} catch(Throwable $exception) {
					if($mudb->inTransaction()) $mudb->rollBack();
					$registrationError = true;
				}
			}
		} else {
			$existingCron = $mudb->query_fetch('SELECT cron_id FROM '.WEBENGINE_CRON.' WHERE cron_file_run = ?', array($cron[2]));
			if($existingCron === false) $registrationError = true;
			$cronExists = is_array($existingCron);
		}

		if($registrationError) {
			echo '<div class="list-group-item">'.$cron[0].' ('.$cron[2].')<span class="label label-danger pull-right">Error</span></div>';
			$error = true;
			$allCronsReady = false;
			continue;
		}
		if($wasAdded) {
			$statusLabel = 'Agregada';
		} elseif($cronExists) {
			$statusLabel = 'Ya existe';
		} else {
			$statusLabel = 'Falta';
			$allCronsReady = false;
		}

		$labelClass = ($statusLabel === 'Falta') ? 'label-warning' : 'label-success';
		echo '<div class="list-group-item">'.$cron[0].' ('.$cron[2].')<span class="label '.$labelClass.' pull-right">'.$statusLabel.'</span></div>';
	}
	echo '</div>';

	if($error) echo '<div class="alert alert-danger" role="alert">Se registraron errores. Revisa el estado de las tareas cron antes de continuar.</div>';
	if($continueRequested) {
		if(!$allCronsReady) throw new Exception('Agrega o verifica todas las tareas cron requeridas antes de continuar.');
		$_SESSION['install_cstep']++;
		header('Location: install.php');
		die();
	}

	echo '<a href="'.__INSTALL_URL__.'install.php" class="btn btn-default">Volver a comprobar</a> ';
	echo '<form method="post" style="display:inline-block; margin-right:8px;">';
	echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
	echo '<button type="submit" name="install_step_4_action" value="add" class="btn btn-primary">Agregar tareas cron faltantes</button>';
	echo '</form>';
	echo '<form method="post" style="display:inline-block;">';
	echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
	echo '<button type="submit" name="install_step_4_submit" value="continue" class="btn btn-success"'.($allCronsReady ? '' : ' disabled').'>Continuar</button>';
	echo '</form>';

} catch (Exception $ex) {
	echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8').'</div>';
	echo '<a href="'.__INSTALL_URL__.'install.php" class="btn btn-default">Volver a comprobar</a>';
}
