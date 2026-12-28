<?php
/**
 * WebEngine CMS
 * https://webenginecms.org/
 * 
 * @version 1.2.1
 * @author Lautaro Angelico <http://lautaroangelico.com/>
 * @copyright (c) 2013-2026 Lautaro Angelico, All Rights Reserved
 * @modified-by ConfigServerMU <https://configservermu.net/>
 * @copyright (c) 2026 ConfigServerMU, All Rights Reserved
 * 
 * Licensed under the MIT license
 * http://opensource.org/licenses/MIT
 */

class Plugins {

	private $db;
	
	function __construct() {
		
		// load database
		$this->db = Connection::Database('Me_MuOnline');
		
	}
	
	public function importPlugin($_FILE) {
		if(!is_array($_FILE) || !isset($_FILE['file']) || !is_array($_FILE['file'])
			|| !isset($_FILE['file']['error'], $_FILE['file']['tmp_name'])
			|| $_FILE['file']['error'] !== UPLOAD_ERR_OK || !is_string($_FILE['file']['tmp_name'])
			|| !is_uploaded_file($_FILE['file']['tmp_name'])) {
			message('error', 'No se pudo recibir el manifiesto del plugin.');
			return false;
		}
		$fileSize = @filesize($_FILE['file']['tmp_name']);
		if(!is_int($fileSize) || $fileSize <= 0 || $fileSize > 262144) {
			message('error', 'El manifiesto del plugin está vacío o supera los 256 KB.');
			return false;
		}
		$xmlContents = @file_get_contents($_FILE['file']['tmp_name']);
		$xml = is_string($xmlContents) && strlen($xmlContents) === $fileSize
			? @simplexml_load_string($xmlContents, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOBLANKS)
			: false;
		if(!($xml instanceof SimpleXMLElement)) {
			message('error', 'El manifiesto del plugin no contiene XML válido.');
			return false;
		}
		$pluginDATA = convertXML($xml->children());
		if(!$this->checkXML($pluginDATA)) {
			message('error', 'El manifiesto del plugin no contiene los datos requeridos.');
			return false;
		}
		if(!$this->checkCompatibility($pluginDATA['compatibility'])) {
			message('error', 'El plugin no es compatible con esta versión de WebEngine.');
			return false;
		}
		if(!$this->checkPluginDirectory($pluginDATA['folder'])) {
			message('error', 'La carpeta declarada del plugin no es válida o no existe dentro de includes/plugins/.');
			return false;
		}
		if(!$this->checkFiles($pluginDATA['files'], $pluginDATA['folder'])) {
			message('error', 'El manifiesto declara archivos no válidos o fuera de la carpeta del plugin.');
			return false;
		}
		if(!$this->installPlugin($pluginDATA)) {
			message('error', 'No se pudo importar el plugin.');
			return false;
		}
		message('success', 'Plugin importado correctamente.');
		if(!$this->rebuildPluginsCache()) message('error', 'No se pudo actualizar la caché de plugins.');
		return true;
	}
	
	private function checkXML($array) {
		if(!is_array($array)) return false;
		$limits = array('name' => 100, 'author' => 50, 'version' => 50, 'folder' => 128);
		foreach($limits as $field => $limit) {
			if(!isset($array[$field]) || !is_string($array[$field]) || trim($array[$field]) === ''
				|| strlen($array[$field]) > $limit || preg_match('//u', $array[$field]) !== 1) return false;
		}
		return isset($array['compatibility'], $array['files']) && is_array($array['compatibility']) && is_array($array['files']);
	}
	
	private function checkCompatibility($array) {
		if(!is_array($array) || !isset($array['webengine'])) return false;
		$versions = is_array($array['webengine']) ? $array['webengine'] : array($array['webengine']);
		foreach($versions as $version) if(!is_string($version)) return false;
		return in_array(__WEBENGINE_VERSION__, $versions, true);
	}
	
	private function checkPluginDirectory($name) {
		return webenginePluginDirectoryPath($name) !== false;
	}
	
	private function checkFiles($array,$plugin_name) {
		if(!is_array($array) || !array_key_exists('file', $array)) return false;
		$files = is_array($array['file']) ? $array['file'] : array($array['file']);
		if(empty($files)) return false;
		foreach($files as $thisFile) if(webenginePluginFilePath($plugin_name, $thisFile) === false) return false;
		return true;
	}
	
	public function pluginPath($name) {
		$pluginDirectory = webenginePluginDirectoryPath($name);
		return $pluginDirectory === false ? false : rtrim($pluginDirectory, '/\\') . DIRECTORY_SEPARATOR;
	}
	
	private function installPlugin($pluginDATA) {
		$compatibility = $pluginDATA['compatibility']['webengine'];
		$files = $pluginDATA['files']['file'];
		if(is_array($pluginDATA['compatibility']['webengine'])) {
			$compatibility = implode("|",$pluginDATA['compatibility']['webengine']);
		}
		if(is_array($pluginDATA['files']['file'])) {
			$files = implode("|",$pluginDATA['files']['file']);
		}
		$data = array(
			$pluginDATA['name'],
			$pluginDATA['author'],
			$pluginDATA['version'],
			$compatibility,
			$pluginDATA['folder'],
			$files,
			1,
			time(),
			$_SESSION['username']
		);
		$query = $this->db->query("INSERT INTO ".WEBENGINE_PLUGINS." (name, author, version, compatibility, folder, files, status, install_date, installed_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", $data);
		if($query) {
			return true;
		} else {
			return false;
		}
	}
	
	public function retrieveInstalledPlugins() {
		$plugins = $this->db->query_fetch("SELECT * FROM ".WEBENGINE_PLUGINS." ORDER BY id ASC");
		if(is_array($plugins) && !empty($plugins)) return $plugins;
		return $this->discoverBundledPlugins();
	}

	public function discoverBundledPlugins() {
		if(!is_dir(__PATH_PLUGINS__)) return array();
		$plugins = array();
		$directories = scandir(__PATH_PLUGINS__);
		foreach($directories as $folder) {
			if($folder === '.' || $folder === '..') continue;
			if(webenginePluginFilePath($folder, 'loader.php') === false) continue;
			$plugins[] = array(
				'id' => 0,
				'name' => ucwords(str_replace(array('-', '_'), ' ', $folder)),
				'author' => 'Incluido en la CMS',
				'version' => __WEBENGINE_VERSION__,
				'compatibility' => __WEBENGINE_VERSION__,
				'folder' => $folder,
				'files' => array('loader.php'),
				'status' => 1,
				'install_date' => 0,
				'installed_by' => 'Sistema'
			);
		}
		return $plugins;
	}
	
	public function updatePluginStatus($plugin_id,$new_status) {
		$update = $this->db->query("UPDATE ".WEBENGINE_PLUGINS." SET status = ? WHERE id = ?", array($new_status, $plugin_id));
		$update_cache = $this->rebuildPluginsCache();
		if(!$update_cache) {
			message('error','Could not update plugins cache data, make sure the file exists and it\'s writable!');
		}
	}
	
	public function uninstallPlugin($plugin_id) {
		$uninstall = $this->db->query("DELETE FROM ".WEBENGINE_PLUGINS." WHERE id = ?", array($plugin_id));
		if($uninstall) {
			return true;
		} else {
			return false;
		}
	}
	
	public function rebuildPluginsCache() {
		$plugins = $this->db->query_fetch("SELECT * FROM ".WEBENGINE_PLUGINS." ORDER BY id ASC");
		if(!is_array($plugins)) {
			$update = updateCacheFile('plugins.cache', "");
			if(!$update) return;
			return true;
		}
		
		foreach($plugins as $key => $row) {
			if(!is_array($row) || !isset($row['status']) || (int)$row['status'] !== 1) {
				unset($plugins[$key]);
				continue;
			}
			if(!isset($row['compatibility'], $row['files'], $row['folder'])
				|| !is_string($row['compatibility']) || !is_string($row['files']) || !is_string($row['folder'])) {
				unset($plugins[$key]);
				continue;
			}
			$compatibility = explode('|', $row['compatibility']);
			if(!is_array($compatibility)) continue;
			if(!in_array(__WEBENGINE_VERSION__, $compatibility, true)) {
				unset($plugins[$key]);
				continue;
			}
			
			$files = explode('|', $row['files']);
			if(empty($files)) {
				unset($plugins[$key]);
				continue;
			}
			foreach($files as $pluginFile) {
				if(webenginePluginFilePath($row['folder'], $pluginFile) === false) {
					unset($plugins[$key]);
					continue 2;
				}
			}
			
			$plugins[$key]['compatibility'] = $compatibility;
			$plugins[$key]['files'] = $files;
		}
		
		$cacheData = encodeCache($plugins);
		$update = updateCacheFile('plugins.cache', $cacheData);
		if(!$update) return;
		return true;
	}
	
}
