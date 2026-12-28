<?php

class PublicContactLink {
	public static function resolve($value) {
		if(!is_string($value)) return false;
		$value = trim($value);
		if($value === '' || strlen($value) > 2048 || preg_match('/[\x00-\x20\x7f]/', $value)) return false;

		if(filter_var($value, FILTER_VALIDATE_EMAIL) !== false) return 'mailto:' . $value;
		if(filter_var($value, FILTER_VALIDATE_URL) === false) return false;

		$parts = parse_url($value);
		if(!is_array($parts) || !isset($parts['scheme'], $parts['host'])
			|| !in_array(strtolower($parts['scheme']), array('http', 'https'), true)
			|| isset($parts['user']) || isset($parts['pass'])) return false;

		return $value;
	}
}
