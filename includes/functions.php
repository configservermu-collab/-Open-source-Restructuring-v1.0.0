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

require_once(__DIR__ . '/classes/class.publicorigin.php');
require_once(__DIR__ . '/classes/class.admincpauth.php');
require_once(__DIR__ . '/session.php');

function check_value($value) {
	if(!isset($value)) {
		return false;
	}
	if($value === '0' || $value === 0) {
		return true;
	}
	if(is_array($value)) {
		return count($value) > 0;
	}
	if(is_string($value) || is_numeric($value)) {
		return !empty($value);
	}
	return !empty($value);
}

function webengineCsrfToken($sessionKey = 'webengine_csrf_token') {
	if(session_status() !== PHP_SESSION_ACTIVE) session_start();
	if(empty($_SESSION[$sessionKey])) {
		$_SESSION[$sessionKey] = bin2hex(random_bytes(32));
	}
	return $_SESSION[$sessionKey];
}

function webengineValidateCsrf($token, $sessionKey = 'webengine_csrf_token') {
	if(session_status() !== PHP_SESSION_ACTIVE) return false;
	if(!isset($_SESSION[$sessionKey]) || !is_string($token)) return false;
	return hash_equals($_SESSION[$sessionKey], $token);
}

function redirect($type = 1, $location = null, $delay = 0) {
	if(!check_value($location)) {
		$to = __BASE_URL__;
	} else {
		$to = __BASE_URL__ . $location;
		
		if($location == 'login') {
			$_SESSION['login_last_location'] = $_REQUEST['page'].'/';
			if(isset($_REQUEST['subpage'])) {
				$_SESSION['login_last_location'] .= $_REQUEST['subpage'].'/';
			}
		}
	}

	switch($type) {
		default:
			header('Location: '.$to.'');
			die();
		break;
		case 1:
			header('Location: '.$to.'');
			die();
		break;
		case 2:
			echo '<meta http-equiv="REFRESH" content="'.$delay.';url='.$to.'">';
		break;
		case 3:
			header('Location: '.$location.'');
			die();
		break;
	}
}

function isLoggedIn() {
	if(!isset($_SESSION['valid'])) return;
	if(!isset($_SESSION['userid'])) return;
	if(!isset($_SESSION['username'])) return;
	if(!isset($_SESSION['timeout'])) return;
	
	$loginConfigs = loadConfigurations('login');
	if(is_array($loginConfigs)) {
		if($loginConfigs['enable_session_timeout']) {
			if(time()-$_SESSION['timeout'] > $loginConfigs['session_timeout']) {
				logOutUser();
			}
		}
	}
	
	$_SESSION['timeout'] = time();
	return true;
}

function logOutUser() {
	$login = new login();
	$login->logout();
}

function message($type='info', $message="", $title="") {
	switch($type) {
		case 'error':
			$class = ' alert-danger';
		break;
		case 'success':
			$class = ' alert-success';
		break;
		case 'warning':
			$class = ' alert-warning';
		break;
		default:
			$class = ' alert-info';
		break;
	}
	
	if(check_value($title)) {
		echo '<div class="alert'.$class.'" role="alert"><strong>'.$title.'</strong><br />'.$message.'</div>';
	} else {
		echo '<div class="alert'.$class.'" role="alert">'.$message.'</div>';
	}
}

function lang($phrase, $return=true) {
	global $lang;
	if(!array_key_exists($phrase, $lang)) {
		$result = 'ERROR';
	} else {
		$result = $lang[$phrase];
	}
	
	if(config('language_debug',true)) {
		if($return) {
			return '<span title="'.$phrase.'" alt="'.$phrase.'">'.$result.'</span>';
		} else {
			echo '<span title="'.$phrase.'" alt="'.$phrase.'">'.$result.'</span>';
		}
	} else {
		if($return) {
			return $result;
		} else {
			echo $result;
		}
	}
}

function langf($phrase, $args=array(), $print=false) {
	global $lang;
	$result = @vsprintf($lang[$phrase], $args);
	if(!$result) $result = 'ERROR';
	
	if(config('language_debug',true)) {
		if($print) {
			echo '<span title="'.$phrase.'" alt="'.$phrase.'">'.$result.'</span>';
		} else {
			return '<span title="'.$phrase.'" alt="'.$phrase.'">'.$result.'</span>';
		}
	} else {
		if($print) {
			echo $result;
		} else {
			return $result;
		}
	}
}

function debug($value) {
	echo '<pre>';
		print_r($value);
	echo '</pre>';
}

function canAccessAdminCP($username) {
	if(!check_value($username)) return;
	$admins = config('admins', true);
	if(is_string($admins) && hash_equals($admins, $username)) return true;
	if(is_array($admins) && (array_key_exists($username, $admins) || in_array($username, $admins, true))) return true;
	return false;
}

function isAdmincpAuthenticated($username = null) {
	if(!isset($_SESSION) || !is_array($_SESSION)) return false;
	$admincpUsername = isset($_SESSION['admincp_auth_username']) && is_string($_SESSION['admincp_auth_username']) ? $_SESSION['admincp_auth_username'] : '';
	$lastActivity = isset($_SESSION['admincp_auth_last_activity']) ? $_SESSION['admincp_auth_last_activity'] : null;
	$now = time();
	$sessionValid = isset($_SESSION['admincp_auth_verified']) && $_SESSION['admincp_auth_verified'] === true
		&& $admincpUsername !== '' && ($username === null || (is_string($username) && hash_equals($admincpUsername, $username)))
		&& is_int($lastActivity) && $lastActivity <= $now && ($now - $lastActivity) <= 900;
	if(!$sessionValid) {
		unset($_SESSION['admincp_auth_verified'], $_SESSION['admincp_auth_username'], $_SESSION['admincp_auth_last_activity']);
		return false;
	}
	$_SESSION['admincp_auth_last_activity'] = $now;
	return true;
}

function BuildCacheData($data_array) {
	$result = null;
	if(is_array($data_array)) {
		foreach($data_array as $row) {
			$count = count($row);
			$i = 1;
			foreach($row as $data) {
				$result .= $data;
				if($i < $count) {
					$result .= '¦';
				}
				$i++;
			}
			$result .= "\n";
		}
		return $result;
	} else {
		return null;
	}
}

function UpdateCache($file_name, $data) {
	$file = __PATH_CACHE__.$file_name;
	if(file_exists($file)) {
		if(!is_writable($file)) return false;
	} elseif(!is_writable(dirname($file))) {
		return false;
	}

	return file_put_contents($file, time()."\n".$data, LOCK_EX) !== false;
}

function LoadCacheData($file_name) {
	$file = __PATH_CACHE__.$file_name;
	if(!file_exists($file)) return;
	if(!is_readable($file)) return;
	
	$cache_file = file_get_contents($file);
	if(empty($cache_file)) return;
	$file_lanes = explode("\n",$cache_file);
	$nlines = count($file_lanes);
	for($i=0; $i<$nlines; $i++) {
		if(check_value($file_lanes[$i])) {
			$line_data[$i] = explode("¦",$file_lanes[$i]);
		}
	}
	return $line_data;
}

function sec_to_hms($input_seconds=0) {
	$result = sec_to_dhms($input_seconds);
	if(!is_array($result)) return array(0,0,0);
	return array((($result[0]*24)+$result[1]), $result[2], $result[3]);
}

function sec_to_dhms($input_seconds=0) {
	if($input_seconds < 1) return array(0,0,0,0);
	$days_module = $input_seconds % 86400;
	$days = ($input_seconds-$days_module)/86400;
	$hours_module = $days_module % 3600;
	$hours = ($days_module-$hours_module)/3600;
	$minutes_module = $hours_module % 60;
	$minutes = ($hours_module-$minutes_module)/60;
	$seconds = $minutes_module;
	return array($days,$hours,$minutes,$seconds);
}

# to be removed
function cs_CalculateTimeLeft() {
	return 0;
}

function updateCronLastRun($file) {
	$database = Connection::Database('Me_MuOnline');
	$update = $database->query("UPDATE ".WEBENGINE_CRON." SET cron_last_run = ? WHERE cron_file_run = ?", array(time(), $file));
	if(!$update) return;
	return true;
}

function webengineCronPrivateFilePath($fileName) {
	if(!defined('__PATH_CONFIGS__') || !is_string($fileName) || preg_match('/^[A-Za-z0-9._-]{1,80}$/D', $fileName) !== 1) return false;
	$directory = realpath(__PATH_CONFIGS__);
	if($directory === false || !is_dir($directory) || !is_writable($directory)) return false;
	return rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $fileName;
}

function webengineOpenCronLock($fileName, $lockMode, $nonBlocking=false) {
	$lockPath = webengineCronPrivateFilePath($fileName);
	if($lockPath === false || is_link($lockPath) || (file_exists($lockPath) && !is_file($lockPath))) return false;
	$handle = @fopen($lockPath, 'c');
	if(!is_resource($handle)) return false;
	$descriptor = @fstat($handle);
	$pathInfo = @lstat($lockPath);
	$sameFile = is_array($descriptor) && is_array($pathInfo)
		&& isset($descriptor['dev'], $descriptor['ino'], $descriptor['mode'], $descriptor['nlink'], $pathInfo['dev'], $pathInfo['ino'], $pathInfo['mode'])
		&& $descriptor['dev'] === $pathInfo['dev'] && $descriptor['ino'] === $pathInfo['ino']
		&& $descriptor['nlink'] === 1 && (($descriptor['mode'] & 0170000) === 0100000) && (($pathInfo['mode'] & 0170000) === 0100000);
	if(is_link($lockPath) || !$sameFile) { fclose($handle); return false; }
	if(DIRECTORY_SEPARATOR !== '\\') {
		$modeApplied = @chmod($lockPath, 0600);
		$mode = @fileperms($lockPath);
		if(!$modeApplied || !is_int($mode) || (($mode & 0777) !== 0600)) { fclose($handle); return false; }
	}
	$flags = $lockMode | ($nonBlocking ? LOCK_NB : 0);
	if(!@flock($handle, $flags)) { fclose($handle); return false; }
	return $handle;
}

function webengineAcquireCronLock() {
	return webengineOpenCronLock('cron_runtime.lock', LOCK_EX, true);
}

function webengineReleaseCronLock($lock) {
	if(!is_resource($lock)) return false;
	$released = @flock($lock, LOCK_UN);
	@fclose($lock);
	return $released;
}

function webengineCronFilePath($fileName) {
	if(!defined('__PATH_CRON__') || !is_string($fileName) || preg_match('/^[A-Za-z0-9._-]{1,120}\.php$/D', $fileName) !== 1 || strtolower($fileName) === 'cron.php') return false;
	$directory = realpath(__PATH_CRON__);
	if($directory === false || !is_dir($directory) || is_link(rtrim(__PATH_CRON__, '/\\') . DIRECTORY_SEPARATOR . $fileName)) return false;
	$path = realpath(rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $fileName);
	if($path === false || !is_file($path)) return false;
	$parent = dirname($path);
	if(DIRECTORY_SEPARATOR === '\\') {
		if(strtolower($parent) !== strtolower($directory)) return false;
	} elseif($parent !== $directory) {
		return false;
	}
	return $path;
}

function webengineReadCronRunStatus() {
	$lock = webengineOpenCronLock('cron_runtime_status.lock', LOCK_SH);
	if(!$lock) return false;
	try {
		$path = webengineCronPrivateFilePath('cron_runtime_status.json');
		if($path === false) return false;
		if(!file_exists($path)) return array();
		if(is_link($path) || !is_file($path)) return false;
		$handle = @fopen($path, 'rb');
		if(!is_resource($handle)) return false;
		$descriptor = @fstat($handle);
		$pathInfo = @lstat($path);
		$sameFile = is_array($descriptor) && is_array($pathInfo)
			&& isset($descriptor['dev'], $descriptor['ino'], $descriptor['mode'], $pathInfo['dev'], $pathInfo['ino'], $pathInfo['mode'])
			&& $descriptor['dev'] === $pathInfo['dev'] && $descriptor['ino'] === $pathInfo['ino']
			&& (($descriptor['mode'] & 0170000) === 0100000) && (($pathInfo['mode'] & 0170000) === 0100000)
			&& (!isset($descriptor['size']) || (int)$descriptor['size'] <= 262144);
		$data = $sameFile ? stream_get_contents($handle, 262145) : false;
		fclose($handle);
		if(!is_string($data) || strlen($data) > 262144) return false;
		$status = json_decode($data, true);
		return is_array($status) && json_last_error() === JSON_ERROR_NONE ? $status : false;
	} finally {
		webengineReleaseCronLock($lock);
	}
}

function webengineRecordCronRunStatus($fileName, $status) {
	if(!is_string($fileName) || preg_match('/^[A-Za-z0-9._-]{1,120}\.php$/D', $fileName) !== 1 || strtolower($fileName) === 'cron.php') return false;
	if(!in_array($status, array('running', 'success', 'error'), true)) return false;
	$lock = webengineOpenCronLock('cron_runtime_status.lock', LOCK_EX);
	if(!$lock) return false;
	try {
		$path = webengineCronPrivateFilePath('cron_runtime_status.json');
		if($path === false || is_link($path) || (file_exists($path) && !is_file($path))) return false;
		$entries = array();
		if(file_exists($path)) {
			$current = webengineReadCronStatusFileWithoutLock($path);
			if($current === false) return false;
			$entries = $current;
		}
		$entry = isset($entries[$fileName]) && is_array($entries[$fileName]) ? $entries[$fileName] : array();
		$entry['status'] = $status;
		if($status === 'running') {
			$entry['started_at'] = time();
			unset($entry['error']);
		} elseif($status === 'success') {
			$entry['last_success'] = time();
			unset($entry['started_at'], $entry['error']);
		} else {
			unset($entry['started_at']);
			$entry['error'] = 'Cron execution failed.';
		}
		$entries[$fileName] = $entry;
		$encoded = json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
		if(!is_string($encoded)) return false;
		$handle = @fopen($path, 'c');
		if(!is_resource($handle)) return false;
		$descriptor = @fstat($handle);
		$pathInfo = @lstat($path);
		$sameFile = is_array($descriptor) && is_array($pathInfo)
			&& isset($descriptor['dev'], $descriptor['ino'], $descriptor['mode'], $descriptor['nlink'], $pathInfo['dev'], $pathInfo['ino'], $pathInfo['mode'])
			&& $descriptor['dev'] === $pathInfo['dev'] && $descriptor['ino'] === $pathInfo['ino']
			&& $descriptor['nlink'] === 1 && (($descriptor['mode'] & 0170000) === 0100000) && (($pathInfo['mode'] & 0170000) === 0100000);
		if(is_link($path) || !$sameFile) { fclose($handle); return false; }
		if(DIRECTORY_SEPARATOR !== '\\') {
			$modeApplied = @chmod($path, 0600);
			$fileMode = @fileperms($path);
			if(!$modeApplied || !is_int($fileMode) || (($fileMode & 0777) !== 0600)) { fclose($handle); return false; }
		}
		if(!@ftruncate($handle, 0) || !@rewind($handle)) { fclose($handle); return false; }
		$written = 0;
		$length = strlen($encoded);
		while($written < $length) {
			$chunkWritten = @fwrite($handle, substr($encoded, $written));
			if(!is_int($chunkWritten) || $chunkWritten < 1) { fclose($handle); return false; }
			$written += $chunkWritten;
		}
		$flushed = @fflush($handle);
		fclose($handle);
		return $flushed;
	} finally {
		webengineReleaseCronLock($lock);
	}
}

function webengineReadCronStatusFileWithoutLock($path) {
	if(!is_string($path) || is_link($path) || !is_file($path)) return false;
	$handle = @fopen($path, 'rb');
	if(!is_resource($handle)) return false;
	$descriptor = @fstat($handle);
	$pathInfo = @lstat($path);
	$sameFile = is_array($descriptor) && is_array($pathInfo)
		&& isset($descriptor['dev'], $descriptor['ino'], $descriptor['mode'], $pathInfo['dev'], $pathInfo['ino'], $pathInfo['mode'])
		&& $descriptor['dev'] === $pathInfo['dev'] && $descriptor['ino'] === $pathInfo['ino']
		&& (($descriptor['mode'] & 0170000) === 0100000) && (($pathInfo['mode'] & 0170000) === 0100000)
		&& (!isset($descriptor['size']) || (int)$descriptor['size'] <= 262144);
	$data = $sameFile ? stream_get_contents($handle, 262145) : false;
	fclose($handle);
	if(!is_string($data) || strlen($data) > 262144) return false;
	$status = json_decode($data, true);
	return is_array($status) && json_last_error() === JSON_ERROR_NONE ? $status : false;
}

function returnGuildLogo($binaryData="", $size=40) {
	$imgSize = Validator::UnsignedNumber($size) ? $size : 40;
	return '<img src="'.__PATH_API__.'guildmark.php?data='.$binaryData.'&size='.urlencode($size).'" width="'.$imgSize.'" height="'.$imgSize.'">';
}

function getGensRank($contributionPoints) {
	global $custom;
	foreach($custom['gens_ranks'] as $points => $title) {
		if($contributionPoints >= $points) return $title;
	}
	return $title;
}

function getGensLeadershipRank($rankPosition) {
	global $custom;
	foreach($custom['gens_ranks_leadership'] as $title => $range) {
		if($rankPosition >= $range[0] && $rankPosition <= $range[1]) return $title;
	}
	return;
}

function webenginePluginDirectoryPath($folder) {
	if(!defined('__PATH_PLUGINS__') || !is_string($folder)
		|| preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $folder) !== 1) return false;
	$root = realpath(__PATH_PLUGINS__);
	if($root === false || !is_dir($root)) return false;
	$path = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . $folder;
	if(is_link($path) || !is_dir($path)) return false;
	$canonicalPath = realpath($path);
	if($canonicalPath === false || is_link($canonicalPath)) return false;
	$parent = dirname($canonicalPath);
	if(DIRECTORY_SEPARATOR === '\\') {
		if(strtolower($parent) !== strtolower($root)) return false;
	} elseif($parent !== $root) {
		return false;
	}
	return $canonicalPath;
}

function webenginePluginFilePath($folder, $relativeFile) {
	$pluginRoot = webenginePluginDirectoryPath($folder);
	if($pluginRoot === false || !is_string($relativeFile) || $relativeFile === '' || strpos($relativeFile, chr(92)) !== false) return false;
	$segments = explode('/', $relativeFile);
	foreach($segments as $segment) {
		if($segment === '' || $segment === '.' || $segment === '..' || preg_match('/^[A-Za-z0-9._-]{1,128}$/D', $segment) !== 1) return false;
	}
	$current = $pluginRoot;
	foreach($segments as $index => $segment) {
		$current .= DIRECTORY_SEPARATOR . $segment;
		if(is_link($current) || !file_exists($current)) return false;
		if($index < count($segments) - 1 && !is_dir($current)) return false;
	}
	if(!is_file($current)) return false;
	$canonicalPath = realpath($current);
	if($canonicalPath === false || is_link($canonicalPath)) return false;
	$prefix = rtrim($pluginRoot, '/\\') . DIRECTORY_SEPARATOR;
	if(DIRECTORY_SEPARATOR === '\\') {
		if(stripos($canonicalPath, $prefix) !== 0) return false;
	} elseif(strpos($canonicalPath, $prefix) !== 0) {
		return false;
	}
	return $canonicalPath;
}

function webengineQaLocalModeEnabled() {
	$peer = defined('WEBENGINE_CONNECTION_PEER') ? WEBENGINE_CONNECTION_PEER : (isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
	$configPath = WebEngineRuntimeConfig::selectedPath(__PATH_CONFIGS__, $peer);
	return basename($configPath) === 'webengine.qa.local.json';
}

function webengineIsWindowsIntegratedAuthEnabled($config=null) {
	if(!webengineQaLocalModeEnabled()) return false;
	if(!is_array($config)) $config = webengineConfigs();
	if(!isset($config['SQL_WINDOWS_INTEGRATED_AUTH']) || $config['SQL_WINDOWS_INTEGRATED_AUTH'] !== true) return false;
	if(!isset($config['SQL_PDO_DRIVER']) || (string)$config['SQL_PDO_DRIVER'] !== '2') throw new RuntimeException('Windows Integrated Authentication requires PDO_SQLSRV.');
	$user = isset($config['SQL_DB_USER']) && is_string($config['SQL_DB_USER']) ? $config['SQL_DB_USER'] : null;
	$password = isset($config['SQL_DB_PASS']) && is_string($config['SQL_DB_PASS']) ? $config['SQL_DB_PASS'] : null;
	$allowedCredentials = array('');
	if(!in_array($user, $allowedCredentials, true) || !in_array($password, $allowedCredentials, true)) throw new RuntimeException('Windows Integrated Authentication cannot use SQL credentials.');
	return true;
}

function webengineSqlServerNamedPipeServer($value) {
	if(!is_string($value) || preg_match('/[\x00-\x1f\x7f]/', $value)) return false;
	$slash = chr(92);
	$prefix = $slash . $slash . '.' . $slash . 'pipe' . $slash;
	$value = str_replace('/', $slash, trim($value));
	$server = $value;
	if(preg_match('/^Server\s*=\s*(.+)$/iD', $value, $match)) {
		$server = trim($match[1]);
	} elseif(strpos($value, ';') !== false) {
		$server = false;
		foreach(explode(';', $value) as $segment) {
			$segment = trim($segment);
			if($segment === '') continue;
			if(!preg_match('/^Server\s*=\s*(.+)$/iD', $segment, $match) || $server !== false) return false;
			$server = trim($match[1]);
		}
		if(!is_string($server) || $server === '') return false;
	}
	if(strncasecmp($server, 'np:' . $prefix, strlen('np:' . $prefix)) === 0) $server = substr($server, 3);
	if(strncasecmp($server, $prefix, strlen($prefix)) !== 0 || strlen($server) <= strlen($prefix) || preg_match('/[;\x00-\x1f\x7f]/', $server)) return false;
	return $server;
}

function webengineSqlServerUsesLocalNamedPipe($host, $port=null) {
	return webengineSqlServerNamedPipeServer($host) !== false || webengineSqlServerNamedPipeServer($port) !== false;
}

function webengineConfigs() {
	$peer = defined('WEBENGINE_CONNECTION_PEER') ? WEBENGINE_CONNECTION_PEER : (isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
	$configPath = WebEngineRuntimeConfig::selectedPath(__PATH_CONFIGS__, $peer);
	if(!is_file($configPath) || is_link($configPath) || !is_readable($configPath)) throw new Exception('WebEngine\'s configuration file is unavailable.');
	$webengineConfigs = file_get_contents($configPath);
	if(!check_value($webengineConfigs)) throw new Exception('WebEngine\'s configuration file is empty, please run the installation script.');
	$config = json_decode($webengineConfigs, true);
	if(!is_array($config) || json_last_error() !== JSON_ERROR_NONE) throw new Exception('WebEngine\'s configuration file is invalid.');
	return $config;
}

function config($config_name, $return = false) {
	$config = webengineConfigs();
	if(!array_key_exists($config_name, $config)) return;
	if($return) {
		return $config[$config_name];
	} else {
		echo $config[$config_name];
	}
}

function convertXML($object) {
	$array = json_decode(json_encode($object), true);
	// PHP 8.4: Convert empty arrays (from empty XML elements) to empty strings
	if(is_array($array)) {
		array_walk_recursive($array, function(&$value) {
			if(is_array($value) && empty($value)) {
				$value = '';
			}
		});
	}
	return $array;
}

function loadModuleConfigs($module) {
	global $mconfig;
	if(moduleConfigExists($module)) {
		$xml = simplexml_load_file(__PATH_MODULE_CONFIGS__.$module.'.xml');
		$mconfig = array();
		if($xml) {
			$moduleCONFIGS = convertXML($xml->children());
			$mconfig = $moduleCONFIGS;
		}
	}
}

function moduleConfigExists($module) {
	if(file_exists(__PATH_MODULE_CONFIGS__.$module.'.xml')) {
		return true;
	}
}

function globalConfigExists($config_file) {
	if(file_exists(__PATH_CONFIGS__.$config_file.'.xml')) {
		return true;
	}
}

function mconfig($configuration) {
	global $mconfig;
	if(array_key_exists($configuration, $mconfig)) {
		$value = $mconfig[$configuration];
		// PHP 8.4: Convert empty arrays from SimpleXML to empty strings
		if(is_array($value) && empty($value)) {
			return '';
		}
		return $value;
	}
	// PHP 8.4: Return empty string instead of null for missing values
	return '';
}

function gconfig($config_file,$return=true) {
	global $gconfig;
	if(globalConfigExists($config_file)) {
		$xml = simplexml_load_file(__PATH_CONFIGS__.$config_file.'.xml');
		$gconfig = array();
		if($xml) {
			$globalCONFIGS = convertXML($xml->children());
			if($return) {
				return $globalCONFIGS;
			} else {
				$gconfig = $globalCONFIGS;
			}
		}
	}
}

function loadConfigurations($file) {
	if(!check_value($file)) return;
	if(!moduleConfigExists($file)) return;
	$xml = simplexml_load_file(__PATH_MODULE_CONFIGS__ . $file . '.xml');
	if($xml) return convertXML($xml->children());
	return;
}

function loadConfig($name="webengine") {
	if(!check_value($name)) return;
	if(!file_exists(__PATH_CONFIGS__ . $name . '.json')) return;
	$cfg = file_get_contents(__PATH_CONFIGS__ . $name . '.json');
	if(!check_value($cfg)) return;
	return json_decode($cfg, true);
}

function getPlayerClassAvatar($code=0, $htmlImageTag=true, $tooltip=true, $cssClass=null) {
	global $custom;
	$imageFileName = array_key_exists($code, $custom['character_class']) ? $custom['character_class'][$code][2] : 'avatar.jpg';
	$imageFullPath = __PATH_TEMPLATE_IMG__ . config('character_avatars_dir', true) . '/' . $imageFileName;
	$className = array_key_exists($code, $custom['character_class']) ? $custom['character_class'][$code][0] : '';
	if(!$htmlImageTag) return $imageFullPath;
	$result = '<img';
	if(check_value($cssClass)) $result .= ' class="'.$cssClass.'"';
	if($tooltip) $result .= ' data-toggle="tooltip" data-placement="top" title="'.$className.'" alt="'.$className.'"';
	$result .= ' src="'.$imageFullPath.'" />';
	return $result;
}

function playerProfile($playerName, $returnLinkOnly=false) {
	if(!config('player_profiles',true)) return $playerName;
	
	$profileConfig = loadConfigurations('profiles');
	if(is_array($profileConfig) && array_key_exists('encode', $profileConfig) && $profileConfig['encode'] == 1) {
		if($returnLinkOnly) {
			return __BASE_URL__.'profile/player/req/'.base64url_encode($playerName);
		}
		return '<a href="'.__BASE_URL__.'profile/player/req/'.base64url_encode($playerName).'/" target="_blank">'.$playerName.'</a>';
	}
	if($returnLinkOnly) {
		return __BASE_URL__.'profile/player/req/'.urlencode($playerName);
	}
	return '<a href="'.__BASE_URL__.'profile/player/req/'.urlencode($playerName).'/" target="_blank">'.$playerName.'</a>';
}

function guildProfile($guildName, $returnLinkOnly=false) {
	if(!config('guild_profiles',true)) return $guildName;
	
	$profileConfig = loadConfigurations('profiles');
	if(is_array($profileConfig) && array_key_exists('encode', $profileConfig) && $profileConfig['encode'] == 1) {
		if($returnLinkOnly) {
			return __BASE_URL__.'profile/guild/req/'.base64url_encode($guildName);
		}
		return '<a href="'.__BASE_URL__.'profile/guild/req/'.base64url_encode($guildName).'/" target="_blank">'.$guildName.'</a>';
	}
	if($returnLinkOnly) {
		return __BASE_URL__.'profile/guild/req/'.urlencode($guildName);
	}
	return '<a href="'.__BASE_URL__.'profile/guild/req/'.urlencode($guildName).'/" target="_blank">'.$guildName.'</a>';
}

function encodeCache($data, $pretty=false) {
	if($pretty) return json_encode($data, JSON_PRETTY_PRINT);
	return json_encode($data);
}

function decodeCache($data) {
	return json_decode($data, true);
}

function updateCacheFile($fileName, $data) {
	$file = __PATH_CACHE__ . $fileName;
	if(!file_exists($file)) return;
	if(!is_writable($file)) return;
	
	$fp = fopen($file, 'w');
	fwrite($fp, $data);
	fclose($fp);
	return true;
}

function loadCache($fileName) {
	$file = __PATH_CACHE__ . $fileName;
	if(!file_exists($file)) return;
	if(!is_readable($file)) return;
	
	$cacheDataRaw = file_get_contents($file);
	if(!check_value($cacheDataRaw)) return;
	
	$cacheData = decodeCache($cacheDataRaw);
	if(!is_array($cacheData)) return;
	
	return $cacheData;
}

function checkBlockedIp() {
	if(in_array(access, array('cron'))) return;
	if(!isset($_SERVER['REMOTE_ADDR'])) return true;
	if(!Validator::Ip($_SERVER['REMOTE_ADDR'])) return true;
	$blockedIpCache = loadCache('blocked_ip.cache');
	if(!is_array($blockedIpCache)) return;
	if(in_array($_SERVER['REMOTE_ADDR'], $blockedIpCache)) return true;
}

function getCronList() {
	$db = Connection::Database('Me_MuOnline');
	$result = $db->query_fetch("SELECT * FROM ".WEBENGINE_CRON." ORDER BY cron_id ASC");
	if(!is_array($result)) return;
	return $result;
}

function addRankingMenuLink($phrase, $module, $filesExclusivity=null) {
	global $rankingMenuLinks;
	if(!check_value($phrase)) return;
	if(!check_value($module)) return;
	
	if(is_array($filesExclusivity)) {
		if(!in_array(strtolower(config('server_files',true)), array_map('strtolower', $filesExclusivity))) return;
	}
	
	if(lang($phrase) != 'ERROR') {
		$phrase = lang($phrase);
	}
	
	$rankingMenuLinks[] = array($phrase, $module);
}

function getRankingMenuLinks() {
	global $rankingMenuLinks;
	if(!is_array($rankingMenuLinks)) return;
	return $rankingMenuLinks;
}

function loadJsonFile($filePath) {
	if(!file_exists($filePath)) return;
	if(!is_readable($filePath)) return;
	$jsonData = file_get_contents($filePath);
	if($jsonData == false) return;
	$result = json_decode($jsonData, true);
	if(!is_array($result)) return;	
	return $result;
}

function getCountryCodeFromIp($ip) {
	$api = 'http://ip-api.com/json/'.$ip.'?fields=status,countryCode';
    $handle = curl_init();
    curl_setopt($handle, CURLOPT_URL, $api);
    curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
    $json = curl_exec($handle);
    curl_close($handle);
    if(!check_value($json)) return;
    $result = json_decode($json, true);
	if(!is_array($result)) return;
	if($result['status'] == 'fail') return;
	if(!check_value($result['countryCode'])) return;
	return $result['countryCode'];
}

function getCountryFlag($countryCode='default') {
	if(!is_string($countryCode) && !is_numeric($countryCode)) {
		return 'https://api.iconify.design/mdi/earth.svg?color=%238ca7c2';
	}

	$countryCode = strtolower(trim((string)$countryCode));
	if(!preg_match('/^[a-z]{2}$/', $countryCode)) {
		return 'https://api.iconify.design/mdi/earth.svg?color=%238ca7c2';
	}

	return 'https://flagcdn.com/w20/'.$countryCode.'.png';
}

function returnMapName($id=0) {
	global $custom;
	if(!is_array($custom['map_list'])) return 'Lorencia Bar';
	if(!array_key_exists($id, $custom['map_list'])) {
		if(config('error_reporting',true)) return 'Map Number ('.$id.')';
		return 'Lorencia Bar';
	}
	return $custom['map_list'][$id];
}

function returnPkLevel($id) {
	global $custom;
	if(!is_array($custom['pk_level'])) return;
	if(!array_key_exists($id, $custom['pk_level'])) return;
	return $custom['pk_level'][$id];
}

function getDirectoryListFromPath($path) {
	if(!file_exists($path)) return;
	$files = scandir($path);
	foreach($files as $row) {
		if(in_array($row, array('.','..'))) continue;
		if(!is_dir($path.$row)) continue;
		$result[] = $row;
	}
	if(!is_array($result)) return;
	return $result;
}

function getInstalledLanguagesList() {
	$languageDir = getDirectoryListFromPath(__PATH_LANGUAGES__);
	if(!is_array($languageDir)) return;
	foreach($languageDir as $language) {
		if(!file_exists(__PATH_LANGUAGES__.$language.'/language.php')) continue;
		$result[] = $language;
	}
	if(!is_array($result)) return;
	return $result;
}

// https://www.php.net/manual/en/function.filesize.php#106569
function readableFileSize($bytes, $decimals = 2) {
	$sz = 'BKMGTP';
	$factor = floor((strlen($bytes) - 1) / 3);
	return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) . @$sz[$factor];
}

function getPlayerClass($class=0) {
	global $custom;
	if(!array_key_exists($class, $custom['character_class'])) return 'Unknown';
	return $custom['character_class'][$class][0];
}

function custom($index) {
	global $custom;
	if(!is_array($custom)) return;
	if(!array_key_exists($index, $custom)) return;
	return $custom[$index];
}

//https://base64.guru/developers/php/examples/base64url
function base64url_encode($data) {
	$b64 = base64_encode($data . '!we');
	if ($b64 === false) return false;
	$url = strtr($b64, '+/', '-_');
	return rtrim($url, '=');
}

function base64url_decode($data, $strict=false) {
	$b64 = strtr($data, '-_', '+/');
	$decoded = base64_decode($b64, $strict);
	$end = substr($decoded, -3);
	if($end !== '!we') return;
	return substr($decoded, 0, -3);
}
