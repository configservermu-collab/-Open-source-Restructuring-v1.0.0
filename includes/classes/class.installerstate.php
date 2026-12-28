<?php

class WebEngineInstallerState {
	public static function classifyConfiguration($contents) {
		if(!is_string($contents)) return 'invalid';
		$config = json_decode($contents, true);
		if(!is_array($config) || !array_key_exists('webengine_cms_installed', $config) || !is_bool($config['webengine_cms_installed'])) return 'invalid';
		return $config['webengine_cms_installed'] ? 'installed' : 'ready';
	}
}
