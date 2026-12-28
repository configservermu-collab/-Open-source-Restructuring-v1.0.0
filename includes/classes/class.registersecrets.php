<?php

class RegisterSecretStore {
	const FILE_NAME = 'register.secrets.json';

	public static function get($legacyValue = '') {
		$data = self::read();
		if(!is_array($data)) return '';
		if(isset($data['recaptcha_secret']) && is_string($data['recaptcha_secret']) && $data['recaptcha_secret'] !== '') {
			return self::clearLegacyValue() ? $data['recaptcha_secret'] : '';
		}
		$legacyValue = is_string($legacyValue) ? trim($legacyValue) : '';
		if($legacyValue === '') return '';
		return self::set($legacyValue) ? $legacyValue : '';
	}

	public static function getStored() {
		$data = self::read();
		if(!is_array($data) || !isset($data['recaptcha_secret']) || !is_string($data['recaptcha_secret'])) return '';
		return $data['recaptcha_secret'];
	}

	public static function set($value) {
		if(!is_string($value) || strlen($value) > 4096 || preg_match('/[\r\n\x00]/', $value)) return false;
		if(!defined('__PATH_CONFIGS__')) return false;
		$path = self::getFilePath();
		$directory = dirname($path);
		if(!is_dir($directory) || !is_writable($directory)) return false;
		$lock = @fopen($path . '.lock', 'c');
		if(!$lock) return false;
		if(!self::secureFileMode($path . '.lock', 0600)) { fclose($lock); return false; }
		if(!flock($lock, LOCK_EX)) { fclose($lock); return false; }
		try {
			$data = self::read();
			if(!is_array($data)) $data = array();
			$data['recaptcha_secret'] = $value;
			$encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
			if(!is_string($encoded) || !self::writeAtomic($path, $encoded, 0600)) return false;
		} finally {
			flock($lock, LOCK_UN);
			fclose($lock);
		}
		return self::clearLegacyValue();
	}

	private static function getFilePath() {
		return __PATH_CONFIGS__ . self::FILE_NAME;
	}

	private static function read() {
		$path = self::getFilePath();
		if(!file_exists($path)) return array();
		if(!is_file($path) || !is_readable($path)) return false;
		if(!self::secureFileMode($path, 0600)) return false;
		$content = @file_get_contents($path);
		$data = is_string($content) ? json_decode($content, true) : null;
		return is_array($data) ? $data : false;
	}

	private static function clearLegacyValue() {
		if(!defined('__PATH_MODULE_CONFIGS__')) return false;
		$path = __PATH_MODULE_CONFIGS__ . 'register.xml';
		if(!is_file($path)) return true;
		if(!is_writable($path) || !function_exists('simplexml_load_file')) return false;
		$xml = @simplexml_load_file($path);
		if(!$xml) return false;
		if(!isset($xml->register_recaptcha_secret_key) || (string)$xml->register_recaptcha_secret_key === '') return true;
		$xml->register_recaptcha_secret_key = '';
		$contents = $xml->asXML();
		$mode = @fileperms($path);
		if(!is_string($contents) || !is_int($mode)) return false;
		return self::writeAtomic($path, $contents, $mode & 0777);
	}

	private static function writeAtomic($path, $contents, $mode) {
		$directory = dirname($path);
		if(!is_dir($directory) || !is_writable($directory)) return false;
		$temp = $path . '.tmp.' . bin2hex(random_bytes(8));
		$handle = @fopen($temp, 'xb');
		if(!$handle) return false;
		if(!self::secureFileMode($temp, $mode)) { fclose($handle); @unlink($temp); return false; }
		$written = fwrite($handle, $contents);
		$flushed = fflush($handle);
		fclose($handle);
		if($written !== strlen($contents) || !$flushed) { @unlink($temp); return false; }
		if(!@rename($temp, $path)) { @unlink($temp); return false; }
		return true;
	}

	private static function secureFileMode($path, $mode) {
		if(!function_exists('chmod') || !@chmod($path, $mode)) return false;
		if(DIRECTORY_SEPARATOR === '\\') return true;
		clearstatcache(true, $path);
		$actualMode = @fileperms($path);
		return is_int($actualMode) && (($actualMode & 0777) === $mode);
	}
}
