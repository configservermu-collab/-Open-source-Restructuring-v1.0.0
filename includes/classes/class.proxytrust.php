<?php

class WebEngineProxyTrust {
	public static function isTrustedProxy($ipAddress) {
		if(!is_string($ipAddress) || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) return false;
		$path = defined('__PATH_CONFIGS__') ? __PATH_CONFIGS__ . 'trusted_proxies.json' : __DIR__ . '/../config/trusted_proxies.json';
		if(!is_file($path) || !is_readable($path) || filesize($path) > 65536) return false;
		if(DIRECTORY_SEPARATOR !== '\\') {
			$permissions = @fileperms($path);
			if(!is_int($permissions) || ($permissions & 0777) !== 0600) return false;
		}
		$content = @file_get_contents($path);
		$proxies = is_string($content) ? json_decode($content, true) : null;
		if(!is_array($proxies) || count($proxies) > 1000) return false;
		foreach($proxies as $range) {
			if(is_string($range) && self::ipMatchesRange($ipAddress, $range)) return true;
		}
		return false;
	}

	public static function getForwardedClientIp($proxyIp, $forwardedIp) {
		if(!self::isTrustedProxy($proxyIp) || !is_string($forwardedIp) || filter_var($forwardedIp, FILTER_VALIDATE_IP) === false) return false;
		return $forwardedIp;
	}

	public static function getForwardedProtocol($proxyIp, $forwardedProto) {
		if(!self::isTrustedProxy($proxyIp) || !is_string($forwardedProto)) return false;
		$forwardedProto = strtolower(trim($forwardedProto));
		return in_array($forwardedProto, array('http', 'https'), true) ? $forwardedProto : false;
	}

	public static function ipMatchesRange($ipAddress, $range) {
		if(!is_string($ipAddress) || !is_string($range)) return false;
		$parts = explode('/', trim($range), 2);
		$networkAddress = trim($parts[0]);
		$ipBytes = @inet_pton($ipAddress);
		$networkBytes = @inet_pton($networkAddress);
		if($ipBytes === false || $networkBytes === false || strlen($ipBytes) !== strlen($networkBytes)) return false;

		$maximumBits = strlen($ipBytes) * 8;
		$prefixBits = isset($parts[1]) ? $parts[1] : (string)$maximumBits;
		if(!ctype_digit($prefixBits) || (int)$prefixBits > $maximumBits) return false;
		$prefixBits = (int)$prefixBits;
		$wholeBytes = (int)floor($prefixBits / 8);
		$remainingBits = $prefixBits % 8;
		if($wholeBytes > 0 && substr($ipBytes, 0, $wholeBytes) !== substr($networkBytes, 0, $wholeBytes)) return false;
		if($remainingBits === 0) return true;
		$mask = (0xff << (8 - $remainingBits)) & 0xff;
		return (ord($ipBytes[$wholeBytes]) & $mask) === (ord($networkBytes[$wholeBytes]) & $mask);
	}
}
