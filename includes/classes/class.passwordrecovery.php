<?php

class PasswordRecoveryStore {
	const FILE_NAME = 'password_recovery.json';
	const TOKEN_TTL = 1800;
	const REQUEST_WINDOW = 3600;
	const MAX_IP_REQUESTS = 20;
	const MAX_PAIR_REQUESTS = 5;
	const MAX_CONTACT_REQUESTS = 5;
	const MAX_STORE_BYTES = 1048576;

	public static function allowRequest($ipAddress, $email) {
		if(!is_string($ipAddress) || strlen($ipAddress) > 45 || filter_var($ipAddress, FILTER_VALIDATE_IP) === false || !is_string($email) || strlen($email) > 254 || trim($email) === '') return false;
		$ipKey = 'ip:' . hash('sha256', $ipAddress);
		$normalizedEmail = strtolower(trim($email));
		$pairKey = 'emailip:' . hash('sha256', $normalizedEmail . "\0" . $ipAddress);
		$now = time();
		return self::mutate(function (&$data) use ($ipKey, $pairKey, $now) {
			foreach($data['limits'] as $key => $times) {
				$times = array_values(array_filter($times, function ($timestamp) use ($now) { return is_int($timestamp) && $timestamp > $now - self::REQUEST_WINDOW; }));
				if($times) $data['limits'][$key] = $times;
				else unset($data['limits'][$key]);
			}
			$ipTimes = isset($data['limits'][$ipKey]) ? $data['limits'][$ipKey] : array();
			$pairTimes = isset($data['limits'][$pairKey]) ? $data['limits'][$pairKey] : array();
			$allowed = count($ipTimes) < self::MAX_IP_REQUESTS && count($pairTimes) < self::MAX_PAIR_REQUESTS;
			if($allowed) {
				$data['limits'][$ipKey][] = $now;
				$data['limits'][$pairKey][] = $now;
			}
			if(count($data['limits']) > 5000) {
				uasort($data['limits'], function ($left, $right) { return max($right) - max($left); });
				$data['limits'] = array_slice($data['limits'], 0, 5000, true);
			}
			return array('save' => true, 'value' => $allowed);
		});
	}

	public static function allowContactRequest($ipAddress) {
		if(!is_string($ipAddress) || strlen($ipAddress) > 45 || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) return false;
		$ipKey = 'contactip:' . hash('sha256', $ipAddress);
		$now = time();
		return self::mutate(function (&$data) use ($ipKey, $now) {
			$times = isset($data['limits'][$ipKey]) ? $data['limits'][$ipKey] : array();
			$times = array_values(array_filter($times, function ($timestamp) use ($now) { return is_int($timestamp) && $timestamp > $now - self::REQUEST_WINDOW; }));
			$allowed = count($times) < self::MAX_CONTACT_REQUESTS;
			if($allowed) $times[] = $now;
			if($times) $data['limits'][$ipKey] = $times;
			else unset($data['limits'][$ipKey]);
			if(count($data['limits']) > 5000) {
				uasort($data['limits'], function ($left, $right) { return max($right) - max($left); });
				$data['limits'] = array_slice($data['limits'], 0, 5000, true);
			}
			return array('save' => true, 'value' => $allowed);
		});
	}

	public static function issue($userId) {
		if(!is_numeric($userId) || (int)$userId < 1) return false;
		$userId = (int)$userId;
		$token = bin2hex(random_bytes(32));
		$tokenHash = hash('sha256', $token);
		$expiresAt = time() + self::TOKEN_TTL;
		$saved = self::mutate(function (&$data) use ($userId, $tokenHash, $expiresAt) {
			foreach($data['tokens'] as $storedHash => $record) {
				if(isset($record['user_id']) && (int)$record['user_id'] === $userId) unset($data['tokens'][$storedHash]);
			}
			$data['tokens'][$tokenHash] = array('user_id' => $userId, 'expires_at' => $expiresAt);
			return array('save' => true, 'value' => true);
		});
		return $saved ? $token : false;
	}

	public static function isValid($token) {
		$tokenHash = self::tokenHash($token);
		if($tokenHash === false) return false;
		$data = self::read();
		if(!is_array($data) || !isset($data['tokens'][$tokenHash])) return false;
		$record = $data['tokens'][$tokenHash];
		return isset($record['expires_at'], $record['user_id']) && (int)$record['expires_at'] >= time() && (int)$record['user_id'] > 0;
	}

	public static function consume($token) {
		$tokenHash = self::tokenHash($token);
		if($tokenHash === false) return false;
		$now = time();
		return self::mutate(function (&$data) use ($tokenHash, $now) {
			if(!isset($data['tokens'][$tokenHash])) return array('save' => false, 'value' => false);
			$record = $data['tokens'][$tokenHash];
			unset($data['tokens'][$tokenHash]);
			$userId = isset($record['user_id'], $record['expires_at']) && (int)$record['expires_at'] >= $now ? (int)$record['user_id'] : false;
			return array('save' => true, 'value' => $userId > 0 ? $userId : false);
		});
	}

	private static function tokenHash($token) {
		if(!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) return false;
		return hash('sha256', $token);
	}

	private static function mutate($callback) {
		if(!defined('__PATH_CONFIGS__')) return false;
		$path = self::getFilePath();
		$directory = dirname($path);
		if(!is_dir($directory) || !is_writable($directory)) return false;
		$lockPath = $path . '.lock';
		if(is_link($lockPath) || (file_exists($lockPath) && !is_file($lockPath))) return false;
		$lock = @fopen($lockPath, 'c');
		if(!$lock) return false;
		if(is_link($lockPath) || !self::matchesOpenFile($lock, $lockPath) || !self::secureFileMode($lockPath, 0600)
			|| is_link($lockPath) || !self::matchesOpenFile($lock, $lockPath) || !flock($lock, LOCK_EX)) {
			fclose($lock);
			return false;
		}
		try {
			$data = self::read();
			if(!is_array($data)) return false;
			$now = time();
			foreach($data['tokens'] as $storedHash => $record) {
				if(!isset($record['expires_at']) || (int)$record['expires_at'] < $now) unset($data['tokens'][$storedHash]);
			}
			$result = $callback($data);
			if(!is_array($result) || !array_key_exists('value', $result)) return false;
			if(!empty($result['save']) && !self::writeAtomic($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 0600)) return false;
			return $result['value'];
		} finally {
			flock($lock, LOCK_UN);
			fclose($lock);
		}
	}

	private static function getFilePath() {
		return __PATH_CONFIGS__ . self::FILE_NAME;
	}

	private static function read() {
		$path = self::getFilePath();
		if(!file_exists($path)) return is_link($path) ? false : array('tokens' => array(), 'limits' => array());
		if(is_link($path) || !is_file($path) || !is_readable($path)) return false;
		$handle = @fopen($path, 'rb');
		if(!is_resource($handle)) return false;
		$descriptor = @fstat($handle);
		$readable = self::matchesOpenFile($handle, $path)
			&& self::secureFileMode($path, 0600)
			&& self::matchesOpenFile($handle, $path)
			&& is_array($descriptor) && isset($descriptor['size']) && $descriptor['size'] <= self::MAX_STORE_BYTES;
		$content = $readable ? @stream_get_contents($handle, self::MAX_STORE_BYTES + 1) : false;
		$stillSameFile = self::matchesOpenFile($handle, $path);
		fclose($handle);
		if(!$readable || !$stillSameFile || !is_string($content) || strlen($content) > self::MAX_STORE_BYTES) return false;
		$data = is_string($content) ? json_decode($content, true) : null;
		if(!is_array($data) || !isset($data['tokens'], $data['limits']) || !is_array($data['tokens']) || !is_array($data['limits'])) return false;
		foreach($data['tokens'] as $tokenHash => $record) {
			if(!is_string($tokenHash) || !preg_match('/^[a-f0-9]{64}$/D', $tokenHash) || !is_array($record) || !isset($record['user_id'], $record['expires_at']) || !is_numeric($record['user_id']) || !is_numeric($record['expires_at'])) return false;
		}
		foreach($data['limits'] as $limitKey => $times) {
			if(!is_string($limitKey) || !preg_match('/^(?:ip|email|emailip|contactip):[a-f0-9]{64}$/D', $limitKey) || !is_array($times)) return false;
			foreach($times as $timestamp) if(!is_int($timestamp) || $timestamp < 0) return false;
		}
		return $data;
	}

	private static function writeAtomic($path, $contents, $mode) {
		if(!is_string($contents)) return false;
		$directory = dirname($path);
		if(!is_dir($directory) || !is_writable($directory)) return false;
		$temp = $path . '.tmp.' . bin2hex(random_bytes(8));
		$handle = @fopen($temp, 'xb');
		if(!$handle) return false;
		if(!self::secureFileMode($temp, $mode)) { fclose($handle); @unlink($temp); return false; }
		$written = fwrite($handle, $contents);
		$flushed = fflush($handle);
		fclose($handle);
		if($written !== strlen($contents) || !$flushed || !@rename($temp, $path)) { @unlink($temp); return false; }
		return true;
	}

	private static function secureFileMode($path, $mode) {
		if(is_link($path) || !is_file($path) || !function_exists('chmod')) return false;
		if(DIRECTORY_SEPARATOR === '\\') return @chmod($path, $mode) && !is_link($path) && is_file($path);
		$before = @lstat($path);
		if(!is_array($before) || !isset($before['dev'], $before['ino'], $before['mode'], $before['nlink'])
			|| (($before['mode'] & 0170000) !== 0100000) || $before['nlink'] !== 1) return false;
		if(!@chmod($path, $mode)) return false;
		clearstatcache(true, $path);
		if(is_link($path)) return false;
		$after = @lstat($path);
		if(!is_array($after) || !isset($after['dev'], $after['ino'], $after['mode'], $after['nlink'])
			|| $before['dev'] !== $after['dev'] || $before['ino'] !== $after['ino'] || $after['nlink'] !== 1
			|| (($after['mode'] & 0170000) !== 0100000)) return false;
		clearstatcache(true, $path);
		$actualMode = @fileperms($path);
		return is_int($actualMode) && (($actualMode & 0777) === $mode);
	}

	private static function matchesOpenFile($handle, $path) {
		if(!is_resource($handle) || is_link($path)) return false;
		if(DIRECTORY_SEPARATOR === '\\') return is_file($path);
		$descriptor = @fstat($handle);
		$pathInfo = @lstat($path);
		return is_array($descriptor) && is_array($pathInfo)
			&& isset($descriptor['dev'], $descriptor['ino'], $descriptor['mode'], $descriptor['nlink'], $pathInfo['dev'], $pathInfo['ino'], $pathInfo['mode'], $pathInfo['nlink'])
			&& $descriptor['dev'] === $pathInfo['dev'] && $descriptor['ino'] === $pathInfo['ino']
			&& $descriptor['nlink'] === 1 && $pathInfo['nlink'] === 1
			&& (($descriptor['mode'] & 0170000) === 0100000) && (($pathInfo['mode'] & 0170000) === 0100000);
	}
}
