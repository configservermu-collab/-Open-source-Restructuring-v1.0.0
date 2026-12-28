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

require_once(__DIR__ . '/session.php');
if(access != 'cron') {
	@ob_start();
}

# Version
define('__WEBENGINE_VERSION__', '1.2.6');

# Set Encoding
@ini_set('default_charset', 'utf-8');

# Forwarded headers are accepted only from peers explicitly trusted by the operator.
$proxyPeer = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
if(!defined('WEBENGINE_CONNECTION_PEER')) define('WEBENGINE_CONNECTION_PEER', $proxyPeer);
$forwardedClientIp = isset($_SERVER['HTTP_CF_CONNECTING_IP']) && is_string($_SERVER['HTTP_CF_CONNECTING_IP']) ? trim($_SERVER['HTTP_CF_CONNECTING_IP']) : '';
$trustedClientIp = WebEngineProxyTrust::getForwardedClientIp($proxyPeer, $forwardedClientIp);
if($trustedClientIp !== false) $_SERVER['REMOTE_ADDR'] = $trustedClientIp;
$forwardedProto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && is_string($_SERVER['HTTP_X_FORWARDED_PROTO']) ? $_SERVER['HTTP_X_FORWARDED_PROTO'] : '';
$trustedProto = WebEngineProxyTrust::getForwardedProtocol($proxyPeer, $forwardedProto);
if($trustedProto !== false) $_SERVER['HTTPS'] = $trustedProto === 'https' ? 'on' : 'off';

# Global Paths
define('__ROOT_DIR__', str_replace('\\','/',dirname(dirname(__FILE__))).'/'); // /home/user/public_html/
define('__RELATIVE_ROOT__', (!empty($_SERVER['SCRIPT_NAME'])) ? str_ireplace(rtrim(str_replace('\\','/', realpath(str_replace($_SERVER['SCRIPT_NAME'], '', $_SERVER['SCRIPT_FILENAME']))), '/'), '', __ROOT_DIR__) : '/');// /
require_once(__DIR__ . '/classes/class.publicorigin.php');
$webEngineConfigPath = WebEngineRuntimeConfig::selectedPath(__DIR__ . '/config', WEBENGINE_CONNECTION_PEER);
$webEnginePublicOrigin = WebEnginePublicOrigin::fromConfigFile($webEngineConfigPath);
if($webEnginePublicOrigin !== false) {
	$webEnginePublicOriginParts = parse_url($webEnginePublicOrigin);
	define('HTTP_HOST', $webEnginePublicOriginParts['host'] . (isset($webEnginePublicOriginParts['port']) ? ':' . $webEnginePublicOriginParts['port'] : ''));
	define('SERVER_PROTOCOL', $webEnginePublicOriginParts['scheme'] . '://');
	define('__BASE_URL__', WebEnginePublicOrigin::configuredBaseUrl($webEnginePublicOrigin, __RELATIVE_ROOT__));
} else {
	define('HTTP_HOST', '');
	define('SERVER_PROTOCOL', '');
	define('__BASE_URL__', __RELATIVE_ROOT__);
}

if(access != 'cron') {
	if(PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg' && WebEnginePublicOrigin::requiresHttps($webEnginePublicOrigin, $_SERVER)) {
		$requestMethod = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : '';
		header('Cache-Control: no-store');
		header('Referrer-Policy: no-referrer');
		if($requestMethod === 'GET' || $requestMethod === 'HEAD') {
			$requestUri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
			$httpsUrl = WebEnginePublicOrigin::httpsRequestUrl($webEnginePublicOrigin, $requestUri);
			if($httpsUrl !== false) {
				header('Location: ' . $httpsUrl, true, 302);
				http_response_code(302);
				exit;
			}
			http_response_code(400);
		} else {
			http_response_code(403);
		}
		exit;
	}
	webengineStartSession();
}

# Private Paths
define('__PATH_INCLUDES__', __ROOT_DIR__.'includes/');
define('__PATH_TEMPLATES__', __ROOT_DIR__.'templates/');
define('__PATH_LANGUAGES__', __PATH_INCLUDES__ . 'languages/');
define('__PATH_CLASSES__', __PATH_INCLUDES__.'classes/');
define('__PATH_FUNCTIONS__', __PATH_INCLUDES__.'functions/');
define('__PATH_MODULES__', __ROOT_DIR__.'modules/');
define('__PATH_MODULES_USERCP__', __PATH_MODULES__.'usercp/');
define('__PATH_EMAILS__', __PATH_INCLUDES__.'emails/');
define('__PATH_CACHE__', __PATH_INCLUDES__.'cache/');
define('__PATH_ADMINCP__', __ROOT_DIR__.'admincp/');
define('__PATH_ADMINCP_INC__', __ROOT_DIR__.'admincp/inc/');
define('__PATH_ADMINCP_MODULES__', __ROOT_DIR__.'admincp/modules/');
define('__PATH_NEWS_CACHE__', __PATH_CACHE__.'news/');
define('__PATH_NEWS_TRANSLATIONS_CACHE__', __PATH_NEWS_CACHE__.'translations/');
define('__PATH_PLUGINS__', __PATH_INCLUDES__.'plugins/');
define('__PATH_CONFIGS__', __PATH_INCLUDES__.'config/');
define('__PATH_MODULE_CONFIGS__', __PATH_CONFIGS__.'modules/');
define('__PATH_CRON__', __PATH_INCLUDES__.'cron/');
define('__PATH_LOGS__', __PATH_INCLUDES__.'logs/');
define('__PATH_GUILD_PROFILES_CACHE__', __PATH_CACHE__.'profiles/guilds/');
define('__PATH_PLAYER_PROFILES_CACHE__', __PATH_CACHE__.'profiles/players/');

# Public Paths
define('__PATH_MODULES_RANKINGS__', __BASE_URL__.'rankings/');
define('__PATH_ADMINCP_HOME__', __BASE_URL__.'admincp/');
define('__PATH_IMG__', __BASE_URL__.'img/');
define('__PATH_COUNTRY_FLAGS__', __PATH_IMG__.'flags/');
define('__PATH_API__', __BASE_URL__.'api/');
define('__PATH_ONLINE_STATUS__', __PATH_IMG__.'online.png');
define('__PATH_OFFLINE_STATUS__', __PATH_IMG__.'offline.png');

# Other Paths
define('WEBENGINE_DATABASE_ERRORLOG', __PATH_LOGS__.'database_errors.log');
define('WEBENGINE_WRITABLE_PATHS', __PATH_CONFIGS__.'writable.paths.json');
define('WEBENGINE_PHP_ERRORLOG', __PATH_LOGS__.'php_errors.log');

# PHP Error Logs
ini_set('log_errors', 1);
ini_set('error_log', WEBENGINE_PHP_ERRORLOG);

# WebEngine CMS Tables
if(!@include_once(__PATH_CONFIGS__ . 'webengine.tables.php')) throw new Exception('Could not load WebEngine CMS table definitions.');

# Timezone
if(!@include_once(__PATH_CONFIGS__ . 'timezone.php')) throw new Exception('Could not load timezone.');

# Load Libraries
if(!@include_once(__PATH_CLASSES__ . 'class.database.php')) throw new Exception('Could not load class (database).');
if(!@include_once(__PATH_CLASSES__ . 'class.common.php')) throw new Exception('Could not load class (common).');
if(!@include_once(__PATH_CLASSES__ . 'class.handler.php')) throw new Exception('Could not load class (handler).');
if(!@include_once(__PATH_CLASSES__ . 'class.validator.php')) throw new Exception('Could not load class (validator).');
if(!@include_once(__PATH_CLASSES__ . 'class.login.php')) throw new Exception('Could not load class (login).');
if(!@include_once(__PATH_CLASSES__ . 'class.admincpauth.php')) throw new Exception('Could not load class (AdminCP authentication).');
if(!@include_once(__PATH_CLASSES__ . 'class.mercadopagosecrets.php')) throw new Exception('Could not load class (Mercado Pago secrets).');
if(!@include_once(__PATH_CLASSES__ . 'class.registersecrets.php')) throw new Exception('Could not load class (registration secrets).');
if(!@include_once(__PATH_CLASSES__ . 'class.passwordrecovery.php')) throw new Exception('Could not load class (password recovery).');
if(!@include_once(__PATH_CLASSES__ . 'class.vote.php')) throw new Exception('Could not load class (vote).');
if(!@include_once(__PATH_CLASSES__ . 'class.character.php')) throw new Exception('Could not load class (character).');
if(!@include_once(__PATH_CLASSES__ . 'phpmailer/autoload.php')) throw new Exception('Could not load class (phpmailer).');
if(!@include_once(__PATH_CLASSES__ . 'class.rankings.php')) throw new Exception('Could not load class (rankings).');
if(!@include_once(__PATH_CLASSES__ . 'class.news.php')) throw new Exception('Could not load class (news).');
if(!@include_once(__PATH_CLASSES__ . 'class.plugins.php')) throw new Exception('Could not load class (plugins).');
if(!@include_once(__PATH_CLASSES__ . 'class.profiles.php')) throw new Exception('Could not load class (profiles).');
if(!@include_once(__PATH_CLASSES__ . 'class.credits.php')) throw new Exception('Could not load class (credits).');
if(!@include_once(__PATH_CLASSES__ . 'class.email.php')) throw new Exception('Could not load class (email).');
if(!@include_once(__PATH_CLASSES__ . 'class.account.php')) throw new Exception('Could not load class (account).');
if(!@include_once(__PATH_CLASSES__ . 'class.connection.php')) throw new Exception('Could not load class (connection).');
if(!@include_once(__PATH_CLASSES__ . 'class.castlesiege.php')) throw new Exception('Could not load class (castlesiege).');
if(!@include_once(__PATH_CLASSES__ . 'class.cron.php')) throw new Exception('Could not load class (cron).');
if(!@include_once(__PATH_CLASSES__ . 'class.cache.php')) throw new Exception('Could not load class (cache).');
if(!@include_once(__PATH_CLASSES__ . 'paypal/PaypalIPN.php')) throw new Exception('Could not load class (PayalIPN).');
if(!@include_once(__PATH_CLASSES__ . 'class.guides.php')) throw new Exception('Could not load class (guides).');


# Load Functions
if(!@include_once(__PATH_INCLUDES__ . 'functions.php')) throw new Exception('Could not load functions.');

# WebEngine Configurations
$config = webengineConfigs();

# Installation Status
if($config['webengine_cms_installed'] == false) {
	header('Location: '.__BASE_URL__.'install/');
	die();
}

if(array_key_exists('blacklisted', $config)) {
	throw new Exception('Could not load WebEngine CMS.');
}

# Compatibility
if(!@include_once(__PATH_CONFIGS__ . 'compatibility.php')) throw new Exception('Could not load file compatibility.');
if(!array_key_exists(strtolower($config['server_files']), $webengine['file_compatibility'])) throw new Exception('The server files configuration is not valid.');

# Configurations Check
$checkConfigs = true;
if($checkConfigs) {
	$windowsIntegratedAuth = webengineIsWindowsIntegratedAuthEnabled($config);
	
	# default template
	if(!file_exists(__PATH_TEMPLATES__ . $config['website_template'])) throw new Exception('The default template doesn\'t exist.');
	
	# required configs
	if(!check_value($config['SQL_DB_HOST'])) throw new Exception('The database host configuration is required to connect to your database.');
	if(!check_value($config['SQL_DB_NAME'])) throw new Exception('The database name configuration is required to connect to your database.');
	if(!$windowsIntegratedAuth && !check_value($config['SQL_DB_USER'])) throw new Exception('The database user configuration is required to connect to your database.');
	if(!$windowsIntegratedAuth && !check_value($config['SQL_DB_PASS'])) throw new Exception('The database password configuration is required to connect to your database.');
	if(!$windowsIntegratedAuth || !webengineSqlServerUsesLocalNamedPipe($config['SQL_DB_HOST'], $config['SQL_DB_PORT'])) {
		if(!check_value($config['SQL_DB_PORT'])) throw new Exception('The database port configuration is required to connect to your database.');
	}
	if($config['SQL_USE_2_DB']) if(!check_value($config['SQL_DB_2_NAME'])) throw new Exception('The additional database name configuration is required to connect to your database.');
	if(!check_value($config['SQL_PDO_DRIVER'])) throw new Exception('The PDO driver configuration is required to connect to your database.');
}

# Load Table Definitions
if(!@include_once(__PATH_CONFIGS__ . $webengine['file_compatibility'][strtolower($config['server_files'])]['file'])) throw new Exception('Could not load the table definitions.');

# CMS Status
if(!$config['system_active'] && access != 'cron') {
	if(!array_key_exists($_SESSION['username'], $config['admins'])) {
		header('Location: ' . $config['maintenance_page']);
		die();
	}
	
	# show website status to the admin
	echo '<div style="text-align:center;border-bottom:1px solid #aa0000;padding:15px;background:#000;color:#ff0000;font-size:12pt;">';
		echo 'OFFLINE MODE';
	echo '</div>';
}

# Error Reporting
if($config['error_reporting']) {
	ini_set('display_errors', true);
	error_reporting(E_ALL);
} else {
	ini_set('display_errors', false);
	error_reporting(0);
}

# IP Blocking System
if($config['ip_block_system_enable']) {
	if(checkBlockedIp()) throw new Exception('Your IP address has been blocked.');
}

# Load Plugins
if($config['plugins_system_enable']) {
	$pluginsCache = loadCache('plugins.cache');
	if(is_array($pluginsCache)) {
		foreach($pluginsCache as $pluginData) {
			if(!is_array($pluginData) || !isset($pluginData['status'], $pluginData['folder'], $pluginData['files'])
				|| (int)$pluginData['status'] !== 1 || !is_string($pluginData['folder']) || !is_array($pluginData['files'])) continue;
			foreach($pluginData['files'] as $pluginFile) {
				$pluginFilePath = webenginePluginFilePath($pluginData['folder'], $pluginFile);
				if($pluginFilePath === false) continue;
				if(!@include_once($pluginFilePath)) throw new Exception('Could not load plugin file.');
			}
		}
	} else {
		$bundledPluginDirectories = is_dir(__PATH_PLUGINS__) ? scandir(__PATH_PLUGINS__) : array();
		foreach($bundledPluginDirectories as $pluginFolder) {
			if($pluginFolder === '.' || $pluginFolder === '..') continue;
			$pluginLoader = webenginePluginFilePath($pluginFolder, 'loader.php');
			if($pluginLoader === false) continue;
			if(!@include_once($pluginLoader)) throw new Exception('Could not load bundled plugin.');
		}
	}
}

# Template Paths
define('__PATH_TEMPLATE_ROOT__', __PATH_TEMPLATES__ . $config['website_template'] . '/');
define('__PATH_TEMPLATE__', __BASE_URL__ . 'templates/' . $config['website_template'] . '/');
define('__PATH_TEMPLATE_IMG__', __PATH_TEMPLATE__ . 'img/');
define('__PATH_TEMPLATE_CSS__', __PATH_TEMPLATE__ . 'css/');
define('__PATH_TEMPLATE_JS__', __PATH_TEMPLATE__ . 'js/');
define('__PATH_TEMPLATE_FONTS__', __PATH_TEMPLATE__ . 'fonts/');

# Handler Instance
$handler = new Handler();
$handler->loadPage();
