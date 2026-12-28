<?php
/**
 * WebEngine CMS
 * https://webenginecms.org/
 * 
 * @version 1.2.0
 * @author Lautaro Angelico <http://lautaroangelico.com/>
 * @copyright (c) 2013-2026 Lautaro Angelico, All Rights Reserved
 * @modified-by ConfigServerMU <https://configservermu.net/>
 * @copyright (c) 2026 ConfigServerMU, All Rights Reserved
 * 
 * Licensed under the MIT license
 * http://opensource.org/licenses/MIT
 */

// The legacy runner is intended for local cPanel/host cron commands only.
if(PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') {
	http_response_code(404);
	exit;
}

// access
define('access', 'cron');

// Load WebEngine
if(!@include_once(str_replace('\\','/',dirname(dirname(__FILE__))).'/' . 'webengine.php')) die('Failed to load WebEngine CMS.');

$cronLock = webengineAcquireCronLock();
if(!$cronLock) {
	http_response_code(409);
	die('Cron execution is already in progress or private storage is unavailable.');
}
// Leer el estado después del lock para no ejecutar una lista vencida en paralelo.
$cronList = getCronList();
if(!is_array($cronList)) {
	webengineReleaseCronLock($cronLock);
	die();
}

// Encapsulation
function loadCronFile($path) {
	include($path);
}


try {
	// Execute Crons
	foreach($cronList as $cron) {
		if($cron['cron_status'] != 1) continue;
		if(!check_value($cron['cron_last_run'])) {
			$lastRun = $cron['cron_run_time'];
		} else {
			$lastRun = $cron['cron_last_run']+$cron['cron_run_time'];
		}
		if(time() > $lastRun) {
			$filePath = webengineCronFilePath(isset($cron['cron_file_run']) ? $cron['cron_file_run'] : false);
			if($filePath === false) continue;
			$cronFile = $cron['cron_file_run'];
			if(!webengineRecordCronRunStatus($cronFile, 'running')) continue;
			try {
				loadCronFile($filePath);
				if(!updateCronLastRun($cronFile) || !webengineRecordCronRunStatus($cronFile, 'success')) throw new Exception('Cron status storage is unavailable.');
			} catch(Throwable $exception) {
				webengineRecordCronRunStatus($cronFile, 'error');
				error_log('WebEngine cron execution failed for ' . $cronFile);
			}
		}
	}
	} finally {
	webengineReleaseCronLock($cronLock);
}
