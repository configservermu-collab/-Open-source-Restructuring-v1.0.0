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

// access
define('access', 'api');

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
$cronLock = false;
$currentCronFile = '';

try {
	
	// WebEngine CMS
	if(!@include_once(rtrim(str_replace('\\','/', dirname(__DIR__)), '/') . '/includes/webengine.php')) throw new Exception('Could not load WebEngine CMS.');
	
	// Check Status
	if(config('cron_api',true) == false) {
		http_response_code(503);
		throw new Exception('Cron api disabled.');
	}
	$cronApiKey = (string) config('cron_api_key',true);
	if(strlen($cronApiKey) < 32) {
		http_response_code(503);
		throw new Exception('Configured cron api key is not valid.');
	}
	
	// Priorizar Authorization para evitar colocar el secreto en la URL o en logs de acceso.
	$authorization = isset($_SERVER['HTTP_AUTHORIZATION']) && is_string($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) && is_string($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) ? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] : '');
	if($authorization === '' && function_exists('getallheaders')) {
		$headers = getallheaders();
		if(is_array($headers)) {
			foreach($headers as $headerName => $headerValue) {
				if(strtolower((string)$headerName) === 'authorization' && is_string($headerValue)) { $authorization = $headerValue; break; }
			}
		}
	}
	$providedKey = '';
	if(preg_match('/^Bearer ([A-Za-z0-9._~-]{32,512})$/D', $authorization, $authorizationMatch)) {
		$providedKey = $authorizationMatch[1];
	} elseif(isset($_POST['key']) && is_string($_POST['key'])) {
		$providedKey = $_POST['key'];
	}
	if($providedKey === '' || !hash_equals($cronApiKey, $providedKey)) {
		http_response_code(401);
		throw new Exception('Key is not valid.');
	}
	$cronLock = webengineAcquireCronLock();
	if(!$cronLock) {
		http_response_code(is_dir(__PATH_CONFIGS__) && is_writable(__PATH_CONFIGS__) ? 409 : 503);
		throw new Exception('Cron execution is already in progress or private storage is unavailable.');
	}
	
	// Cron Manager
	$cronManager = new CronManager();
	$executedCrons = array();
	
	// Cron List
	$cronList = $cronManager->getCronList();
	if(!is_array($cronList)) throw new Exception('There are no crons.');
	
	// Encapsulation
	function loadCronFile($path) {
		include($path);
	}
	
	$requestedId = isset($_POST['id']) ? $_POST['id'] : (isset($_GET['id']) ? $_GET['id'] : null);
	if($requestedId === null) {
		// Execute All Enabled Crons
		foreach($cronList as $cron) {
			if($cron['cron_status'] != 1) continue;
			if(!check_value($cron['cron_last_run'])) {
				$lastRun = $cron['cron_run_time'];
			} else {
				$lastRun = $cron['cron_last_run']+$cron['cron_run_time'];
			}
			if(time() > $lastRun) {
				$filePath = webengineCronFilePath(isset($cron['cron_file_run']) ? $cron['cron_file_run'] : false);
				if($filePath === false) throw new Exception('Cron file is invalid.');
				$currentCronFile = $cron['cron_file_run'];
				if(!webengineRecordCronRunStatus($currentCronFile, 'running')) throw new Exception('Cron status storage is unavailable.');
				loadCronFile($filePath);
				if(!updateCronLastRun($currentCronFile)) throw new Exception('Cron schedule status is unavailable.');
				if(!webengineRecordCronRunStatus($currentCronFile, 'success')) throw new Exception('Cron status storage is unavailable.');
				$executedCrons[] = $cron['cron_file_run'];
				$currentCronFile = '';
			}
		}
	} else {
		if((!is_string($requestedId) && !is_int($requestedId)) || !ctype_digit((string)$requestedId)) throw new Exception('The provided cron id is not valid.');
		// Execute single cron (regardlesss of status and last run)
		$singleCronExecuted = false;
		foreach($cronList as $cron) {
			if((string)(int)$cron['cron_id'] !== (string)(int)$requestedId) continue;
			$filePath = webengineCronFilePath(isset($cron['cron_file_run']) ? $cron['cron_file_run'] : false);
			if($filePath === false) throw new Exception('Cron file is invalid.');
			$currentCronFile = $cron['cron_file_run'];
			if(!webengineRecordCronRunStatus($currentCronFile, 'running')) throw new Exception('Cron status storage is unavailable.');
			loadCronFile($filePath);
			if(!updateCronLastRun($currentCronFile)) throw new Exception('Cron schedule status is unavailable.');
			if(!webengineRecordCronRunStatus($currentCronFile, 'success')) throw new Exception('Cron status storage is unavailable.');
			$executedCrons[] = $cron['cron_file_run'];
			$singleCronExecuted = true;
			$currentCronFile = '';
		}
		if(!$singleCronExecuted) throw new Exception('The provided cron id is not valid.');
	}
	
	http_response_code(200);
	header('Content-Type: application/json');
	echo json_encode(array('code' => 200, 'message' => 'Crons successfully executed.', 'executed' => $executedCrons), JSON_PRETTY_PRINT);
	
} catch(Throwable $ex) {
	$statusCode = http_response_code();
	if($statusCode < 400) $statusCode = 500;
	if($currentCronFile !== '') {
		webengineRecordCronRunStatus($currentCronFile, 'error');
		error_log('WebEngine cron execution failed for ' . $currentCronFile);
	}
	http_response_code($statusCode);
	header('Content-Type: application/json');
	$errorMessage = $statusCode === 401 ? 'Unauthorized.' : ($statusCode === 409 ? 'Cron execution already in progress.' : 'Cron execution failed. Review the private server logs.');
	echo json_encode(array('code' => $statusCode, 'error' => $errorMessage), JSON_PRETTY_PRINT);
} finally {
	if($cronLock) webengineReleaseCronLock($cronLock);
}
