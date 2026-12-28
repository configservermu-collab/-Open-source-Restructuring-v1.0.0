<?php
require_once(__PATH_CLASSES__ . 'class.cpanelcronapi.php');
header('Cache-Control: no-store, private');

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

echo '<h1 class="page-header">Cron Job Manager</h1>';

try {
	
	$cronManager = new CronManager();
	$cronList = $cronManager->getCronList();
	$csrfToken = webengineCsrfToken();
	$cronApiToken = $cronManager->getCronApiToken();
	$cronApiUrl = $cronManager->getCronApiUrl();
	$cronApiUrlParts = parse_url($cronApiUrl);
	$cronApiSecure = is_array($cronApiUrlParts) && isset($cronApiUrlParts['scheme']) && strtolower($cronApiUrlParts['scheme']) === 'https';
	$cronRunStatuses = webengineReadCronRunStatus();

	// Todas las mutaciones del cron usan POST y el token de la sesión AdminCP.
	if($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['cron_action']) || isset($_POST['submit']))) {
		try {
			if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) throw new Exception('La solicitud no es válida. Recarga la página e inténtalo otra vez.');
			if(isset($_POST['submit'])) {
				$cronName = isset($_POST['cron_name']) && is_string($_POST['cron_name']) ? trim($_POST['cron_name']) : '';
				$cronFile = isset($_POST['cron_file']) && is_string($_POST['cron_file']) ? $_POST['cron_file'] : '';
				$cronTime = isset($_POST['cron_time']) && is_string($_POST['cron_time']) ? $_POST['cron_time'] : '';
				$cronManager->setName($cronName);
				$cronManager->setFile($cronFile);
				$cronManager->setInterval($cronTime);
				$cronManager->addCron();
				redirect(3, admincp_base('cronmanager'));
			}
			$action = isset($_POST['cron_action']) && is_string($_POST['cron_action']) ? $_POST['cron_action'] : '';
			$id = isset($_POST['cron_id']) && is_string($_POST['cron_id']) ? $_POST['cron_id'] : '';
			switch($action) {
				case 'enable':
					$cronManager->setId($id);
					$cronManager->enableCron();
					break;
				case 'disable':
					$cronManager->setId($id);
					$cronManager->disableCron();
					break;
				case 'delete':
					$cronManager->setId($id);
					$cronManager->deleteCron();
					break;
				case 'reset':
					$cronManager->setId($id);
					$cronManager->resetCronLastRun();
					break;
				case 'allenable':
					$cronManager->enableAll();
					break;
				case 'alldisable':
					$cronManager->disableAll();
					break;
				case 'allreset':
					$cronManager->resetAllLastRun();
					break;
				case 'configure_cpanel':
					$cpanelHost = isset($_POST['cpanel_host']) && is_string($_POST['cpanel_host']) ? trim($_POST['cpanel_host']) : '';
					$cpanelUsername = isset($_POST['cpanel_username']) && is_string($_POST['cpanel_username']) ? trim($_POST['cpanel_username']) : '';
					$cpanelApiToken = isset($_POST['cpanel_api_token']) && is_string($_POST['cpanel_api_token']) ? $_POST['cpanel_api_token'] : '';
					$curlPath = isset($_POST['cpanel_curl_path']) && is_string($_POST['cpanel_curl_path']) ? trim($_POST['cpanel_curl_path']) : '';
					unset($_POST['cpanel_api_token']);
					try {
						if(!$cronApiSecure) throw new Exception('Activa HTTPS en AdminCP antes de enviar el token temporal de cPanel.');
						if(!preg_match('#^/[A-Za-z0-9._/-]+$#D', $curlPath)) throw new Exception('Indica la ruta absoluta de curl que admite Cron en tu hosting.');
						if(!preg_match('/^[A-Za-z0-9._~-]{32,512}$/D', $cronApiToken)) throw new Exception('La clave privada de Cron no tiene un formato válido.');
						$command = escapeshellarg($curlPath) . ' --silent --show-error --fail --max-time 55 --output /dev/null --header ' . escapeshellarg('Authorization: Bearer ' . $cronApiToken) . ' ' . escapeshellarg($cronApiUrl);
						$setupResult = WebEngineCpanelCronApi::ensureMasterCron($cpanelHost, $cpanelUsername, $cpanelApiToken, $command);
						message('success', $setupResult === 'already_present' ? 'La tarea maestra de Cron ya estaba configurada.' : 'La tarea maestra de Cron se configuró en cPanel.');
					} finally {
						unset($cpanelApiToken);
					}
					break;
				default:
					throw new Exception(lang('error_105'));
			}
			redirect(3, admincp_base('cronmanager'));
		} catch(Exception $ex) {
			message('error', $ex->getMessage());
		}
	}
	
	echo '<div class="row">';
		echo '<div class="col-xs-12 col-md-12 col-lg-3">';
			
			// New Cron Form
			$cron_times = $cronManager->getCommonIntervals();
			echo '<div class="panel panel-primary">';
				echo '<div class="panel-heading">Add New Cron</div>';
				echo '<div class="panel-body">';
					echo '<form action="'.admincp_base('cronmanager').'" method="post">';
						echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8').'">';
						echo '<div class="form-group">';
							echo '<label for="input_1">Name:</label>';
							echo '<input type="text" class="form-control" id="input_1" name="cron_name" autofocus required/>';
						echo '</div>';

						echo '<div class="form-group">';
							echo '<label for="input_2">File:</label>';
							echo '<select class="form-control" id="input_2" name="cron_file">';
								echo $cronManager->listCronFiles();
							echo '</select>';
						echo '</div>';
						
						echo '<div class="form-group">';
							echo '<label for="input_3">Repeat:</label>';
							echo '<select class="form-control" id="input_3" name="cron_time">';
								if(is_array($cron_times)) {
									foreach($cron_times as $seconds => $description) {
										echo '<option value="'.$seconds.'">'.$description.'</option>';
									}
								} else {
									echo '<option value="300">5 Minutes</option>';
								}
							echo '</select>';
						echo '</div>';
						
						echo '<button type="submit" name="submit" value="Add" class="btn btn-primary">Add Cron</button>';
					echo '</form>';
				echo '</div>';
			echo '</div>';
			
			echo '<hr>';
			
			// Actions
			echo '<h4>Actions:</h4>';
			echo '<form action="'.htmlspecialchars(admincp_base('cronmanager'), ENT_QUOTES, 'UTF-8').'" method="post">';
				echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8').'">';
				echo '<button type="submit" name="cron_action" value="allenable" class="btn btn-xs btn-default">Enable All</button>&nbsp;';
				echo '<button type="submit" name="cron_action" value="alldisable" class="btn btn-xs btn-default">Disable All</button>&nbsp;';
				echo '<button type="submit" name="cron_action" value="allreset" class="btn btn-xs btn-default">Reset All</button>';
			echo '</form>';
			
			echo '<hr>';
			
			// Cron Info
			echo '<h4>Setting up the master cron:</h4>';
			echo '<p>WebEngine CMS\' cron job system is designed to automatically run heavy tasks in the background. This helps to make sure the website always loads as fast as possible to all visitors.</p>';
			echo '<p>Please refer to the following link if your cron jobs are not being executed automatically:</p>';
			echo '<ul>';
				echo '<li><a href="https://github.com/lautaroangelico/WebEngine/wiki/Setting-up-the-master-cron-job" target="_blank">WebEngine CMS Github Wiki</a></li>';
			echo '</ul>';
			
			echo '<hr>';
			
			// Cron API Info
			echo '<h4>Cron Jobs API:</h4>';
			echo '<p>If unable to set-up the master cron on your web server, you may alternatively use the cron job api along with a third-party service such as <a href="https://cron-job.org/" target="_blank">cron-job.org</a> to execute your master cron.</p>';
			echo '<p>Cron API endpoint:</p>';
			echo '<p><input type="text" class="form-control" value="'.htmlspecialchars($cronManager->getCronApiUrl(), ENT_QUOTES, 'UTF-8').'" readonly/></p>';
			echo '<p>Configura el encabezado HTTP <code>Authorization: Bearer …</code> en el servicio programador. No incluyas la clave en la URL.</p>';
			echo '<p>Clave de API (trátala como privada):</p>';
			echo '<p><input type="password" class="form-control" value="'.htmlspecialchars($cronApiToken, ENT_QUOTES, 'UTF-8').'" autocomplete="off" readonly/></p>';
			echo '<hr><h4>Configuración automática en cPanel</h4>';
			if($cronApiSecure) {
				echo '<p>Si tu proveedor habilita el API de cPanel, crea un token temporal en <strong>Seguridad → Administrar tokens de API</strong>. El token se usa solo durante esta solicitud y no se guarda. Revócalo al terminar.</p>';
				echo '<form action="'.htmlspecialchars(admincp_base('cronmanager'), ENT_QUOTES, 'UTF-8').'" method="post" autocomplete="off">';
					echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8').'">';
					echo '<input type="hidden" name="cron_action" value="configure_cpanel">';
					echo '<div class="form-group"><label for="cpanel-host">Host DNS completo de cPanel</label><input id="cpanel-host" class="form-control" type="text" name="cpanel_host" maxlength="253" autocomplete="off" required></div>';
					echo '<div class="form-group"><label for="cpanel-username">Usuario de cPanel</label><input id="cpanel-username" class="form-control" type="text" name="cpanel_username" maxlength="16" autocomplete="off" required></div>';
					echo '<div class="form-group"><label for="cpanel-api-token">Token temporal de API</label><input id="cpanel-api-token" class="form-control" type="password" name="cpanel_api_token" minlength="8" maxlength="512" autocomplete="new-password" required></div>';
					echo '<div class="form-group"><label for="cpanel-curl-path">Ruta absoluta de curl</label><input id="cpanel-curl-path" class="form-control" type="text" name="cpanel_curl_path" value="/usr/bin/curl" maxlength="255" required></div>';
					echo '<button type="submit" class="btn btn-primary">Configurar Cron en cPanel</button>';
					echo '<p class="help-block">La integración usa cPanel API 2 por HTTPS porque no hay función UAPI equivalente para Cron; API 2 está obsoleto. Si el proveedor lo deshabilitó, usa la configuración manual de Cron Jobs descrita en la guía cPanel.</p>';
					echo '</form>';
			} else {
				echo '<p>Activa HTTPS en AdminCP para enviar un token temporal de cPanel. Mientras tanto, sigue la configuración manual de Cron Jobs.</p>';
			}
			
		echo '</div>';
		
		// Cron List
		echo '<div class="col-xs-12 col-md-12 col-lg-9">';
		if(is_array($cronList)) {
			echo '<table class="table table-hover">';
				echo '<thead>';
					echo '<tr>';
						echo '<th>Id</th>';
						echo '<th>Name</th>';
						echo '<th>File</th>';
						echo '<th>Repeat</th>';
						echo '<th>Última ejecución</th>';
						echo '<th>Próxima ejecución</th>';
						echo '<th>Estado</th>';
						echo '<th>Último error</th>';
						echo '<th>Actions</th>';
					echo '</tr>';
				echo '</thead>';
				echo '<tbody>';
				foreach($cronList as $row) {
					$interval = sec_to_hms($row['cron_run_time']);
					$cronFile = isset($row['cron_file_run']) && is_string($row['cron_file_run']) ? $row['cron_file_run'] : '';
					$runStatus = is_array($cronRunStatuses) && isset($cronRunStatuses[$cronFile]) && is_array($cronRunStatuses[$cronFile]) ? $cronRunStatuses[$cronFile] : array();
					$lastTimestamp = isset($runStatus['last_success']) ? (int)$runStatus['last_success'] : (check_value($row['cron_last_run']) ? (int)$row['cron_last_run'] : 0);
					$lastRun = $lastTimestamp > 0 ? date('Y/m/d H:i:s', $lastTimestamp) : 'Pendiente';
					$nextTimestamp = $lastTimestamp > 0 ? $lastTimestamp + max(0, (int)$row['cron_run_time']) : 0;
					$nextRun = $row['cron_status'] != 1 ? '—' : ($nextTimestamp > 0 ? date('Y/m/d H:i:s', $nextTimestamp) : 'En el siguiente ciclo');
					$statusLabel = $row['cron_status'] != 1 ? 'Desactivada' : 'Pendiente';
					if($row['cron_status'] == 1 && isset($runStatus['status'])) {
						$statusLabel = $runStatus['status'] === 'success' ? 'Correcta' : ($runStatus['status'] === 'error' ? 'Error' : ($runStatus['status'] === 'running' ? 'En curso' : 'Pendiente'));
						if($runStatus['status'] === 'running' && isset($runStatus['started_at']) && time() - (int)$runStatus['started_at'] > 3600) {
							$statusLabel = 'Interrumpida';
							$runStatus['error'] = 'La tarea no registró su finalización.';
						}
					}
					$lastError = $cronRunStatuses === false ? 'No se pudo leer el estado privado.' : (isset($runStatus['error']) && is_string($runStatus['error']) && $runStatus['error'] !== '' ? $runStatus['error'] : '—');
					$rowId = (string)(int)$row['cron_id'];
					echo '<tr>';
						echo '<td>'.$row['cron_id'].'</td>';
						echo '<td>'.htmlspecialchars((string)$row['cron_name'], ENT_QUOTES, 'UTF-8').'</td>';
						echo '<td>'.htmlspecialchars($cronFile, ENT_QUOTES, 'UTF-8').'</td>';
						echo '<td>'.$interval[0].'h '.$interval[1].'m</td>';
						echo '<td>'.$lastRun.'</td>';
						echo '<td>'.$nextRun.'</td>';
						echo '<td>'.htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8').'</td>';
						echo '<td>'.htmlspecialchars($lastError, ENT_QUOTES, 'UTF-8').'</td>';
						echo '<td>';
							echo '<form action="'.htmlspecialchars(admincp_base('cronmanager'), ENT_QUOTES, 'UTF-8').'" method="post" style="display:inline-block">';
							echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8').'">';
							echo '<input type="hidden" name="cron_id" value="'.$rowId.'">';
							echo '<button type="submit" name="cron_action" value="reset" class="btn btn-xs btn-default" title="Reset"><i class="fa fa-repeat"></i></button>&nbsp;';
							echo '<button type="submit" formaction="'.htmlspecialchars($cronManager->getCronApiUrl(), ENT_QUOTES, 'UTF-8').'" formmethod="post" name="id" value="'.$rowId.'" class="btn btn-xs btn-default" formnovalidate>Run</button>&nbsp;';
							echo '<input type="hidden" name="key" value="'.htmlspecialchars($cronApiToken, ENT_QUOTES, 'UTF-8').'">';
							$actionLabel = $row['cron_status'] == 1 ? 'disable' : 'enable';
							$actionClass = $row['cron_status'] == 1 ? 'btn-success' : 'btn-default';
							echo '<button type="submit" name="cron_action" value="'.$actionLabel.'" class="btn btn-xs '.$actionClass.'"><i class="fa fa-check"></i></button>&nbsp;';
							echo '<button type="submit" name="cron_action" value="delete" class="btn btn-xs btn-danger">Delete</button>';
							echo '</form>';
						echo '</td>';
					echo '</tr>';
				}
				echo '</tbody>';
			echo '</table>';
		} else {
			message('warning', lang('error_104'));
		}
		
		echo '</div>';
	echo '</div>';
	
} catch(Exception $ex) {
	message('error', $ex->getMessage());
}
