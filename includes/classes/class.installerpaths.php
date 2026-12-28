<?php

class WebEngineInstallerPaths {
	public static function hasSafePrivateDirectoryPermissions($directoryPath) {
		if(!is_string($directoryPath) || !is_dir($directoryPath) || !is_writable($directoryPath)) return false;
		if(DIRECTORY_SEPARATOR === '\\') return true;
		clearstatcache(true, $directoryPath);
		$permissions = @fileperms($directoryPath);
		if(!is_int($permissions)) return false;
		$mode = $permissions & 0777;
		return ($mode & 0700) === 0700 && ($mode & 0027) === 0;
	}

	public static function canCreatePrivateFile($directoryPath) {
		if(!is_string($directoryPath) || !is_dir($directoryPath) || !is_writable($directoryPath)) return false;
		if(DIRECTORY_SEPARATOR === '\\') return true;
		$probePath = rtrim($directoryPath, '/\\') . DIRECTORY_SEPARATOR . '.webengine-private-check-' . bin2hex(random_bytes(8));
		$handle = @fopen($probePath, 'x+b');
		if(!$handle) return false;
		$closed = @fclose($handle);
		$modeApplied = @chmod($probePath, 0600);
		clearstatcache(true, $probePath);
		$permissions = @fileperms($probePath);
		$removed = @unlink($probePath);
		return $closed && $modeApplied && is_int($permissions) && (($permissions & 0777) === 0600) && $removed;
	}

	public static function isContained($rootPath, $candidatePath, $allowMissingLeaf = false) {
		if(!is_string($rootPath) || $rootPath === '' || !is_string($candidatePath) || $candidatePath === '') return false;
		$resolvedRoot = realpath($rootPath);
		if(!is_string($resolvedRoot) || $resolvedRoot === '') return false;

		$resolvedCandidate = realpath($candidatePath);
		if(is_string($resolvedCandidate) && $resolvedCandidate !== '') return self::isWithin($resolvedRoot, $resolvedCandidate);
		if(is_link($candidatePath) || !$allowMissingLeaf) return false;

		$resolvedParent = realpath(dirname($candidatePath));
		return is_string($resolvedParent) && $resolvedParent !== '' && self::isWithin($resolvedRoot, $resolvedParent);
	}

	private static function isWithin($rootPath, $candidatePath) {
		if($candidatePath === $rootPath) return true;
		$prefix = rtrim($rootPath, '/\\') . DIRECTORY_SEPARATOR;
		if($prefix === DIRECTORY_SEPARATOR) return strpos($candidatePath, $prefix) === 0;
		if(DIRECTORY_SEPARATOR === '\\') return strncasecmp($candidatePath, $prefix, strlen($prefix)) === 0;
		return strncmp($candidatePath, $prefix, strlen($prefix)) === 0;
	}
}
