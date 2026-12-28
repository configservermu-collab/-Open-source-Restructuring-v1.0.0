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
?>
<h1 class="page-header">Plugin Manager</h1>
<?php
if(!config('plugins_system_enable',true)) {
	message('warning', '<strong>WARNING</strong><br />The plugin system is not currently enabled. To enable it please change your <a href="'.admincp_base('website_settings').'">website settings</a>.');
}

define('PLUGIN_ALLOW_UNINSTALL',true);
$Plugins = new Plugins();

if(isset($_POST['plugin_action'], $_POST['plugin_id']) && is_string($_POST['plugin_action']) && is_string($_POST['plugin_id']) && Validator::UnsignedNumber($_POST['plugin_id'])) {
	$pluginId = (int)$_POST['plugin_id'];
	if($_POST['plugin_action'] === 'enable') {
		$Plugins->updatePluginStatus($pluginId, 1);
	} elseif($_POST['plugin_action'] === 'disable') {
		$Plugins->updatePluginStatus($pluginId, 0);
	} elseif($_POST['plugin_action'] === 'uninstall' && PLUGIN_ALLOW_UNINSTALL) {
		$uninstall_plugin = $Plugins->uninstallPlugin($pluginId);
	if($uninstall_plugin) {
		message('success','Plugin successfully uninstalled.');
	} else {
		message('error','Could not uninstall plugin.');
	}
	$update_cache = $Plugins->rebuildPluginsCache();
	if(!$update_cache) {
		message('error','Could not update plugins cache data, make sure the file exists and it\'s writable!');
	}
	}
}

$plugins = $Plugins->retrieveInstalledPlugins();
if(is_array($plugins)) {
	echo '<table class="table">';
		echo '<thead>';
			echo '<tr>';
			echo '<th>Name</th>';
			echo '<th>Author</th>';
			echo '<th>Version</th>';
			echo '<th>Compatibility</th>';
			echo '<th>Install Date</th>';
			echo '<th>Status</th>';
			echo '<th>Actions</th>';
			echo '</tr>';
		echo '</thead>';
		echo '<tbody>';
		foreach($plugins as $thisPlugin) {
			$pluginName = isset($thisPlugin['name']) && is_string($thisPlugin['name']) ? $thisPlugin['name'] : '';
			$pluginAuthor = isset($thisPlugin['author']) && is_string($thisPlugin['author']) ? $thisPlugin['author'] : '';
			$pluginVersion = isset($thisPlugin['version']) && is_string($thisPlugin['version']) ? $thisPlugin['version'] : '';
			$pluginCompatibility = isset($thisPlugin['compatibility']) && is_string($thisPlugin['compatibility']) ? implode(', ', explode('|', $thisPlugin['compatibility'])) : '';
			$pluginInstallDate = isset($thisPlugin['install_date']) ? (int)$thisPlugin['install_date'] : 0;
		
			if($thisPlugin['status'] == 1) {
				$status = '<span class="label label-success">enabled</span>';
				$ed = $thisPlugin['id'] > 0 ? '<form method="post" action="'.htmlspecialchars(admincp_base('plugins'), ENT_QUOTES, 'UTF-8').'" style="display:inline"><input type="hidden" name="plugin_id" value="'.(int)$thisPlugin['id'].'"><button class="btn btn-default btn-xs" type="submit" name="plugin_action" value="disable">disable</button></form>' : '<span class="text-muted">incluido</span>';
			} else {
				$status = '<span class="label label-default">disabled</span>';
				$ed = '<form method="post" action="'.htmlspecialchars(admincp_base('plugins'), ENT_QUOTES, 'UTF-8').'" style="display:inline"><input type="hidden" name="plugin_id" value="'.(int)$thisPlugin['id'].'"><button class="btn btn-success btn-xs" type="submit" name="plugin_action" value="enable">enable</button></form>';
			}
			
			$uninstall = '';
			if(PLUGIN_ALLOW_UNINSTALL && $thisPlugin['id'] > 0) {
				$uninstall = '<form method="post" action="'.htmlspecialchars(admincp_base('plugins'), ENT_QUOTES, 'UTF-8').'" style="display:inline"><input type="hidden" name="plugin_id" value="'.(int)$thisPlugin['id'].'"><button class="btn btn-danger btn-xs" type="submit" name="plugin_action" value="uninstall">uninstall</button></form>';
			}
			
			echo '<tr>';
			echo '<td>'.htmlspecialchars($pluginName, ENT_QUOTES, 'UTF-8').'</td>';
			echo '<td>'.htmlspecialchars($pluginAuthor, ENT_QUOTES, 'UTF-8').'</td>';
			echo '<td>'.htmlspecialchars($pluginVersion, ENT_QUOTES, 'UTF-8').'</td>';
			echo '<td>'.htmlspecialchars($pluginCompatibility, ENT_QUOTES, 'UTF-8').'</td>';
			echo '<td>'.date("m/d/Y",$pluginInstallDate).'</td>';
			echo '<td>'.$status.'</td>';
			echo '<td>'.$ed.'  '.$uninstall.'';
			echo '</tr>';
		}
		echo '<tbody>';
	echo '</table>';
} else {
	message('warning','You have not installed any plugin yet.');
}
?>
