<?php

class AdminCPAuth {
	const FILE_NAME = 'admincp_auth.json';

	public static function getFilePath($basePath = null) {
		if($basePath !== null) return rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . self::FILE_NAME;
		if(!defined('__PATH_CONFIGS__')) return false;
		return __PATH_CONFIGS__ . self::FILE_NAME;
	}

	public static function hasUser($username, $filePath = null) {
		return self::getUser($username, $filePath) !== false;
	}

	public static function hasAnyUser($filePath = null) {
		$data = self::readData($filePath);
		return is_array($data) && !empty($data['users']);
	}

	public static function getUser($username, $filePath = null) {
		if(!is_string($username) || $username === '') return false;
		$data = self::readData($filePath);
		if(!is_array($data) || !isset($data['users'][$username]) || !is_array($data['users'][$username])) return false;
		return $data['users'][$username];
	}

	public static function verifyPassword($username, $password, $filePath = null) {
		if(!self::validPassword($password)) return false;
		$user = self::getUser($username, $filePath);
		if(!$user || empty($user['password_hash']) || !is_string($user['password_hash'])) return false;
		return password_verify($password, $user['password_hash']);
	}

	public static function verifyTotp($username, $code, $filePath = null, $timestamp = null) {
		$user = self::getUser($username, $filePath);
		if(!$user || empty($user['totp_enrolled']) || empty($user['totp_secret'])) return false;
		return self::verifyTotpSecret($user['totp_secret'], $code, $timestamp);
	}

	public static function isTotpEnabled($username, $filePath = null) {
		$user = self::getUser($username, $filePath);
		return is_array($user) && !empty($user['totp_enrolled']) && !empty($user['totp_secret']);
	}

	public static function consumeTotp($username, $code, $filePath = null) {
		if(!self::validUsername($username) || !is_string($code)) return false;
		$accepted = false;
		$saved = self::updateUser($username, function($user) use ($code, &$accepted) {
			if(!$user || empty($user['totp_enrolled']) || empty($user['totp_secret'])) return false;
			$step = self::matchingTotpStep($user['totp_secret'], $code, time());
			$lastStep = isset($user['last_totp_step']) ? (int)$user['last_totp_step'] : -1;
			if($step === false || $step <= $lastStep) return false;
			$user['last_totp_step'] = $step;
			$accepted = true;
			return $user;
		}, $filePath);
		return $saved && $accepted;
	}

	public static function verifyTotpSecret($secret, $code, $timestamp = null) {
		return self::matchingTotpStep($secret, $code, $timestamp) !== false;
	}

	private static function matchingTotpStep($secret, $code, $timestamp = null) {
		if(!is_string($secret) || !is_string($code) || !preg_match('/^\d{6}$/D', $code)) return false;
		$key = self::base32Decode($secret);
		if($key === false || strlen($key) < 16) return false;
		$timestamp = $timestamp === null ? time() : (int)$timestamp;
		for($offset = -1; $offset <= 1; $offset++) {
			$counter = (int)floor($timestamp / 30) + $offset;
			if($counter < 0) continue;
			$counterBytes = pack('N2', ($counter >> 32) & 0xffffffff, $counter & 0xffffffff);
			$digest = hash_hmac('sha1', $counterBytes, $key, true);
			$position = ord($digest[19]) & 0x0f;
			$number = unpack('N', substr($digest, $position, 4));
			$otp = sprintf('%06d', ($number[1] & 0x7fffffff) % 1000000);
			if(hash_equals($otp, $code)) return $counter;
		}
		return false;
	}

	public static function createUser($username, $password, $secret = null, $code = null, $filePath = null) {
		if(!self::validUsername($username) || !self::validPassword($password)) return false;
		$totpStep = null;
		if($secret !== null || $code !== null) {
			if(!is_string($secret) || self::base32Decode($secret) === false) return false;
			$totpStep = self::matchingTotpStep($secret, $code, time());
			if($totpStep === false) return false;
		}
		return self::updateUser($username, function($user) use ($password, $secret, $totpStep) {
			if($user !== null) return false;
			$passwordHash = password_hash($password, PASSWORD_DEFAULT);
			if(!is_string($passwordHash)) return false;
			$record = array(
				'password_hash' => $passwordHash,
				'totp_enrolled' => $secret !== null,
				'created_at' => time(),
			);
			if($secret !== null) {
				$record['totp_secret'] = strtoupper($secret);
				$record['last_totp_step'] = $totpStep;
			}
			return $record;
		}, $filePath);
	}

	public static function enableTotp($username, $secret, $code, $filePath = null) {
		if(!self::validUsername($username) || !is_string($secret)) return false;
		$step = self::matchingTotpStep($secret, $code, time());
		if($step === false) return false;
		return self::updateUser($username, function($user) use ($secret, $step) {
			if(!$user) return false;
			$user['totp_secret'] = strtoupper($secret);
			$user['totp_enrolled'] = true;
			$user['last_totp_step'] = $step;
			return $user;
		}, $filePath);
	}

	public static function disableTotp($username, $code, $filePath = null) {
		if(!self::validUsername($username)) return false;
		return self::updateUser($username, function($user) use ($code) {
			if(!$user || empty($user['totp_enrolled']) || empty($user['totp_secret'])) return false;
			$step = self::matchingTotpStep($user['totp_secret'], $code, time());
			$lastStep = isset($user['last_totp_step']) ? (int)$user['last_totp_step'] : -1;
			if($step === false || $step <= $lastStep) return false;
			unset($user['totp_secret'], $user['last_totp_step']);
			$user['totp_enrolled'] = false;
			return $user;
		}, $filePath);
	}

	public static function deleteUser($username, $filePath = null) {
		if(!self::validUsername($username)) return false;
		return self::updateData(function($data) use ($username) {
			unset($data['users'][$username]);
			return $data;
		}, $filePath);
	}

	public static function getOtpUri($username, $secret) {
		if(!self::validUsername($username) || !is_string($secret)) return false;
		$label = rawurlencode('WebEngine AdminCP:' . $username);
		$query = http_build_query(array(
			'secret' => $secret,
			'issuer' => 'WebEngine AdminCP',
			'algo' => 'SHA1',
			'digits' => 6,
			'period' => 30,
		), '', '&', PHP_QUERY_RFC3986);
		return 'otpauth://totp/' . $label . '?' . $query;
	}

	public static function generateTotpSecret() {
		return self::base32Encode(random_bytes(20));
	}

	public static function reserveAttempt($ipAddress, $username, $filePath = null) {
		if(!self::validIp($ipAddress) || !self::validUsername($username)) return false;
		$allowed = false;
		$saved = self::updateData(function($data) use ($ipAddress, $username, &$allowed) {
			$now = time();
			foreach($data['attempts'] as $attemptKey => $attemptData) {
				if(!is_array($attemptData) || empty($attemptData['updated_at']) || $now - (int)$attemptData['updated_at'] > 900) unset($data['attempts'][$attemptKey]);
			}
			$keys = array(
				hash('sha256', $ipAddress),
				'user:' . hash('sha256', strtolower($username)),
			);
			$counts = array();
			foreach($keys as $key) {
				$attempt = isset($data['attempts'][$key]) && is_array($data['attempts'][$key]) ? $data['attempts'][$key] : array();
				$withinWindow = !empty($attempt['updated_at']) && $now - (int)$attempt['updated_at'] <= 900;
				$count = $withinWindow ? (int)(isset($attempt['count']) ? $attempt['count'] : 0) : 0;
				if($count >= 5) return false;
				$counts[$key] = $count;
			}
			foreach($counts as $key => $count) $data['attempts'][$key] = array('count' => min(5, $count + 1), 'updated_at' => $now);
			$allowed = true;
			return $data;
		}, $filePath);
		return $saved && $allowed;
	}

	public static function clearFailures($ipAddress, $username, $filePath = null) {
		if(!self::validIp($ipAddress) || !self::validUsername($username)) return false;
		return self::updateData(function($data) use ($ipAddress, $username) {
			unset($data['attempts'][hash('sha256', $ipAddress)]);
			unset($data['attempts']['user:' . hash('sha256', strtolower($username))]);
			return $data;
		}, $filePath);
	}

	public static function logEvent($username, $event) {
		if(!defined('__PATH_LOGS__') || !self::validUsername($username) || !in_array($event, array('login_success', 'login_failure', 'login_session_failure', 'setup_success', 'setup_failure', 'setup_session_failure'), true)) return false;
		$logsPath = rtrim(__PATH_LOGS__, '/\\');
		$logsDirectory = $logsPath . DIRECTORY_SEPARATOR;
		$logsParent = dirname($logsPath);
		if(is_link($logsPath)) return false;
		if(!is_dir($logsDirectory)) {
			if(!is_dir($logsParent) || is_link($logsParent) || !is_writable($logsParent)) return false;
			if(!@mkdir($logsDirectory, 0700) && !is_dir($logsDirectory)) return false;
			if(!function_exists('chmod') || !@chmod($logsDirectory, 0700)) return false;
		}
		if(!is_dir($logsPath) || is_link($logsPath) || !is_writable($logsPath)) return false;
		$logPath = $logsDirectory . 'admincp_auth.log';
		if(is_link($logPath)) return false;
		$line = gmdate('c') . "\t" . $event . "\t" . $username . "\t" . (self::validIp(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '') ? $_SERVER['REMOTE_ADDR'] : 'unknown') . "\n";
		$handle = @fopen($logPath, 'ab');
		if(!$handle) return false;
		$handleStat = @fstat($handle);
		$pathStat = @lstat($logPath);
		$regularFile = is_array($handleStat) && is_array($pathStat)
			&& (($handleStat['mode'] & 0170000) === 0100000)
			&& (($pathStat['mode'] & 0170000) === 0100000)
			&& $handleStat['dev'] === $pathStat['dev'] && $handleStat['ino'] === $pathStat['ino'];
		$modeApplied = function_exists('chmod') && @chmod($logPath, 0600);
		clearstatcache(true, $logPath);
		$permissions = @fileperms($logPath);
		$privateModeOk = DIRECTORY_SEPARATOR === '\\' || (is_int($permissions) && (($permissions & 0777) === 0600));
		if(!$regularFile || !$modeApplied || !$privateModeOk || is_link($logPath) || !flock($handle, LOCK_EX)) { fclose($handle); return false; }
		$written = fwrite($handle, $line);
		$flushed = fflush($handle);
		flock($handle, LOCK_UN);
		fclose($handle);
		return $written === strlen($line) && $flushed;
	}

	private static function updateUser($username, $callback, $filePath = null) {
		return self::updateData(function($data) use ($username, $callback) {
			$currentUser = isset($data['users'][$username]) && is_array($data['users'][$username]) ? $data['users'][$username] : null;
			$updatedUser = call_user_func($callback, $currentUser);
			if($updatedUser === false) return false;
			$data['users'][$username] = $updatedUser;
			return $data;
		}, $filePath);
	}

	private static function updateData($callback, $filePath = null) {
		if(!is_callable($callback)) return false;
		if($filePath === null) $filePath = self::getFilePath();
		if($filePath === false) return false;
		$directory = dirname($filePath);
		if(!is_dir($directory) || !is_writable($directory)) return false;
		$lockPath = $filePath . '.lock';
		$lock = @fopen($lockPath, 'c');
		if(!$lock) return false;
		if(!self::secureFileMode($lockPath, 0600)) { fclose($lock); return false; }
		if(!flock($lock, LOCK_EX)) { fclose($lock); return false; }
		try {
			$data = self::readData($filePath);
			if(!is_array($data)) return false;
			$updatedData = call_user_func($callback, $data);
			if(!is_array($updatedData)) return false;
			return self::writeData($filePath, $updatedData);
		} finally {
			flock($lock, LOCK_UN);
			fclose($lock);
		}
	}

	private static function readData($filePath = null) {
		if($filePath === null) $filePath = self::getFilePath();
		if($filePath === false) return false;
		if(!file_exists($filePath)) return array('version' => 1, 'users' => array(), 'attempts' => array());
		if(!is_file($filePath) || !is_readable($filePath) || !self::secureFileMode($filePath, 0600)) return false;
		$contents = @file_get_contents($filePath);
		$data = is_string($contents) ? json_decode($contents, true) : null;
		if(!is_array($data) || !isset($data['users']) || !is_array($data['users'])) return false;
		if(!isset($data['attempts']) || !is_array($data['attempts'])) $data['attempts'] = array();
		return $data;
	}

	private static function writeData($filePath, $data) {
		$contents = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
		if(!is_string($contents)) return false;
		$tempPath = $filePath . '.tmp.' . bin2hex(random_bytes(8));
		$handle = @fopen($tempPath, 'xb');
		if(!$handle) return false;
		if(!self::secureFileMode($tempPath, 0600)) { fclose($handle); @unlink($tempPath); return false; }
		$written = fwrite($handle, $contents);
		$flushed = fflush($handle);
		fclose($handle);
		if($written !== strlen($contents) || !$flushed) { @unlink($tempPath); return false; }
		if(!@rename($tempPath, $filePath)) { @unlink($tempPath); return false; }

		return true;
	}

	private static function validUsername($username) {
		return is_string($username) && preg_match('/^[a-zA-Z0-9_]{1,32}$/D', $username) === 1;
	}

	private static function validPassword($password) {
		return is_string($password) && strlen($password) >= 12 && strlen($password) <= 72;
	}

	private static function validIp($ipAddress) {
		return is_string($ipAddress) && filter_var($ipAddress, FILTER_VALIDATE_IP) !== false;
	}

	private static function secureFileMode($path, $mode) {
		if(!function_exists('chmod') || !@chmod($path, $mode)) return false;
		if(DIRECTORY_SEPARATOR === '\\') return true;
		clearstatcache(true, $path);
		$actualMode = @fileperms($path);
		return is_int($actualMode) && (($actualMode & 0777) === $mode);
	}

	private static function base32Encode($data) {
		$alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
		$buffer = 0;
		$bits = 0;
		$output = '';
		for($i = 0, $length = strlen($data); $i < $length; $i++) {
			$buffer = ($buffer << 8) | ord($data[$i]);
			$bits += 8;
			while($bits >= 5) {
				$bits -= 5;
				$output .= $alphabet[($buffer >> $bits) & 31];
			}
			$buffer &= $bits === 0 ? 0 : (1 << $bits) - 1;
		}
		if($bits > 0) $output .= $alphabet[($buffer << (5 - $bits)) & 31];
		return $output;
	}

	private static function base32Decode($input) {
		if(!is_string($input) || $input === '' || preg_match('/^[A-Z2-7]+=*$/iD', $input) !== 1) return false;
		$alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
		$input = rtrim(strtoupper($input), '=');
		$buffer = 0;
		$bits = 0;
		$output = '';
		for($i = 0, $length = strlen($input); $i < $length; $i++) {
			$value = strpos($alphabet, $input[$i]);
			$buffer = ($buffer << 5) | $value;
			$bits += 5;
			if($bits >= 8) {
				$bits -= 8;
				$output .= chr(($buffer >> $bits) & 255);
			}
			$buffer &= $bits === 0 ? 0 : (1 << $bits) - 1;
		}
		if($bits > 0 && $buffer !== 0) return false;
		return $output;
	}
}
