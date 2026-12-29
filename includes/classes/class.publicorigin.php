<?php

class WebEngineRuntimeConfig {
	public static function selectedPath($configDirectory, $connectionPeer) {
		if(!is_string($configDirectory) || $configDirectory === '') throw new RuntimeException('The configuration directory is unavailable.');
		$canonicalDirectory = realpath($configDirectory);
		if($canonicalDirectory === false || !is_dir($canonicalDirectory)) throw new RuntimeException('The configuration directory is unavailable.');
		$flag = getenv('WEBENGINE_QA_LOCAL_CONFIG');
		if($flag === false) $configName = 'webengine.json';
		else {
			if($flag !== '1' || !self::isLoopbackPeer($connectionPeer)) throw new RuntimeException('The local QA configuration requires a loopback connection.');
			$configName = 'webengine.qa.local.json';
		}
		$configPath = rtrim($canonicalDirectory, '/\\') . DIRECTORY_SEPARATOR . $configName;
		if(is_link($configPath) || !is_file($configPath) || !is_readable($configPath)) throw new RuntimeException('The selected configuration file is unavailable.');
		$canonicalPath = realpath($configPath);
		if($canonicalPath === false) throw new RuntimeException('The selected configuration file is unavailable.');
		$canonicalParent = dirname($canonicalPath);
		if(DIRECTORY_SEPARATOR === '\\') {
			if(strtolower($canonicalParent) !== strtolower($canonicalDirectory)) throw new RuntimeException('The selected configuration file is outside its private directory.');
		} elseif($canonicalParent !== $canonicalDirectory) {
			throw new RuntimeException('The selected configuration file is outside its private directory.');
		}
		$configJson = @file_get_contents($canonicalPath);
		$config = is_string($configJson) ? json_decode($configJson, true) : null;
		if(!is_array($config) || json_last_error() !== JSON_ERROR_NONE) throw new RuntimeException('The selected configuration file is invalid.');
		return $canonicalPath;
	}

	private static function isLoopbackPeer($peer) {
		if(!is_string($peer) || filter_var($peer, FILTER_VALIDATE_IP) === false) return false;
		$packedPeer = @inet_pton($peer);
		$packedV6Loopback = @inet_pton('::1');
		$isV4Loopback = is_string($packedPeer) && strlen($packedPeer) === 4 && ord($packedPeer[0]) === 127;
		$isV6Loopback = is_string($packedPeer) && is_string($packedV6Loopback) && hash_equals($packedV6Loopback, $packedPeer);
		return $isV4Loopback || $isV6Loopback;
	}
}

class WebEnginePublicOrigin {
	public static function fromConfigFile($configPath) {
		if(!is_string($configPath) || $configPath === '' || !is_readable($configPath)) return false;
		$configJson = @file_get_contents($configPath);
		if(!is_string($configJson) || $configJson === '') return false;
		$config = json_decode($configJson, true);
		if(!is_array($config) || !isset($config['website_origin']) || !is_string($config['website_origin'])) return false;
		return self::normalize($config['website_origin']);
	}

	public static function normalize($origin) {
		if(!is_string($origin) || $origin === '' || strlen($origin) > 255 || trim($origin) !== $origin
			|| preg_match('/[\x00-\x20\x7f]/', $origin) === 1) return false;
		try {
			$parts = parse_url($origin);
		} catch(Throwable $exception) {
			return false;
		}
		if(!is_array($parts) || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) return false;
		$scheme = strtolower($parts['scheme']);
		$host = strtolower($parts['host']);
		if($scheme !== 'https' && $scheme !== 'http') return false;
		if($scheme === 'http' && !self::isLoopbackHost($host)) return false;
		if(!self::isValidHost($host)) return false;
		if(isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/') return false;
		$port = isset($parts['port']) ? (int)$parts['port'] : null;
		if(isset($parts['port']) && ($port < 1 || $port > 65535)) return false;
		$displayHost = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? '[' . $host . ']' : $host;
		$normalized = $scheme . '://' . $displayHost;
		if($port !== null && !(($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80))) $normalized .= ':' . $port;
		return $normalized;
	}

	public static function configuredBaseUrl($origin, $relativeRoot) {
		$normalizedOrigin = self::normalize($origin);
		if($normalizedOrigin === false || !is_string($relativeRoot) || $relativeRoot === '' || $relativeRoot[0] !== '/') return false;
		if(preg_match('~[\\\\?#\x00-\x20\x7f]|%(?:2f|5c)~i', $relativeRoot) === 1) return false;
		$decodedRoot = rawurldecode($relativeRoot);
		if(strpos($decodedRoot, '\\') !== false) return false;
		foreach(explode('/', $decodedRoot) as $segment) if($segment === '..') return false;
		if(preg_match('~[^A-Za-z0-9._\~!$&\'()*+,;=:@%/-]~', $relativeRoot) === 1) return false;
		$normalizedRoot = '/' . trim($relativeRoot, '/') . '/';
		if($normalizedRoot === '//') $normalizedRoot = '/';
		return $normalizedOrigin . $normalizedRoot;
	}

	public static function isRequestSecure($server) {
		if(!is_array($server)) return false;
		$https = isset($server['HTTPS']) && is_string($server['HTTPS']) ? strtolower(trim($server['HTTPS'])) : '';
		if($https !== '' && $https !== 'off' && $https !== '0') return true;
		if(isset($server['SERVER_PORT']) && (string)$server['SERVER_PORT'] === '443') return true;
		if(class_exists('WebEngineProxyTrust') && isset($server['REMOTE_ADDR'], $server['HTTP_X_FORWARDED_PROTO'])
			&& is_string($server['REMOTE_ADDR']) && is_string($server['HTTP_X_FORWARDED_PROTO'])) {
			return WebEngineProxyTrust::getForwardedProtocol($server['REMOTE_ADDR'], $server['HTTP_X_FORWARDED_PROTO']) === 'https';
		}
		return false;
	}

	public static function requiresHttps($origin, $server) {
		$normalizedOrigin = self::normalize($origin);
		if($normalizedOrigin === false) return false;
		$parts = parse_url($normalizedOrigin);
		return is_array($parts) && isset($parts['scheme']) && strtolower($parts['scheme']) === 'https' && !self::isRequestSecure($server);
	}

	public static function httpsRequestUrl($origin, $requestUri) {
		$normalizedOrigin = self::normalize($origin);
		if($normalizedOrigin === false || !is_string($requestUri) || $requestUri === '' || strlen($requestUri) > 8192
			|| $requestUri[0] !== '/' || substr($requestUri, 0, 2) === '//'
			|| preg_match('/[\x00-\x20\x7f\\\\]/', $requestUri) === 1) return false;
		$parts = parse_url($requestUri);
		if(!is_array($parts) || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
			|| !isset($parts['path']) || $parts['path'] === '' || $parts['path'][0] !== '/' || substr($parts['path'], 0, 2) === '//') return false;
		$originParts = parse_url($normalizedOrigin);
		if(!is_array($originParts) || !isset($originParts['scheme']) || strtolower($originParts['scheme']) !== 'https') return false;
		return $normalizedOrigin . $requestUri;
	}

	private static function isValidHost($host) {
		if(filter_var($host, FILTER_VALIDATE_IP) !== false) return true;
		if(strtolower($host) === 'localhost') return true;
		if(strlen($host) > 253 || strpos($host, '.') === false) return false;
		return preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/iD', $host) === 1;
	}

	private static function isLoopbackHost($host) {
		if(strtolower($host) === 'localhost') return true;
		return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
			&& (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && strpos($host, '127.') === 0
				|| filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false && in_array(strtolower($host), array('::1', '0:0:0:0:0:0:0:1'), true));
	}
}
