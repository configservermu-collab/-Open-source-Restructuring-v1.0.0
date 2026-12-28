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

if(!defined('access') or !access or access != 'install') die();

/**
 * INSTALLER_VERSION
 */
define('INSTALLER_VERSION', '1.2.6');

/**
 * WEBENGINE_CONFIGURATION_FILE
 */
define('WEBENGINE_CONFIGURATION_FILE', 'webengine.json');

/**
 * WEBENGINE_WRITABLE_PATHS_FILE
 */
define('WEBENGINE_WRITABLE_PATHS_FILE', 'writable.paths.json');

/**
 * WEBENGINE_DEFAULT_CONFIGURATION_FILE
 */
define('WEBENGINE_DEFAULT_CONFIGURATION_FILE', 'webengine.json.default');

$install['PDO_DSN'] = array(
	1 => 'dblib',
	2 => 'sqlsrv',
);

// INICIO SQL_LIST
$install['sql_list'] = array(
	'CashShopData' => 'CashShopData',
	'MasterSkillTree' => 'MasterSkillTree',
	'Gens_Rank' => 'Gens_Rank',
    'WEBENGINE_ACCOUNT_COUNTRY' => 'WEBENGINE_ACCOUNT_COUNTRY',
    'WEBENGINE_BAN_LOG' => 'WEBENGINE_BAN_LOG',
    'WEBENGINE_BANS' => 'WEBENGINE_BANS',
    'WEBENGINE_BLOCKED_IP' => 'WEBENGINE_BLOCKED_IP',
    'WEBENGINE_CHANGELOGS' => 'WEBENGINE_CHANGELOGS',
    'WEBENGINE_CHANGELOGS_TRANSLATIONS' => 'WEBENGINE_CHANGELOGS_TRANSLATIONS',
    'WEBENGINE_CREDITS_CONFIG' => 'WEBENGINE_CREDITS_CONFIG',
    'WEBENGINE_CREDITS_LOGS' => 'WEBENGINE_CREDITS_LOGS',
    'WEBENGINE_CRON' => 'WEBENGINE_CRON',
    'WEBENGINE_DOWNLOADS' => 'WEBENGINE_DOWNLOADS',
    'WEBENGINE_EXCHANGERESETS' => 'WEBENGINE_EXCHANGERESETS',
    'WEBENGINE_FLA' => 'WEBENGINE_FLA',
    'WEBENGINE_GIFT_CODE' => 'WEBENGINE_GIFT_CODE',
    'WEBENGINE_GIFT_CODE_ITEMS' => 'WEBENGINE_GIFT_CODE_ITEMS',
    'WEBENGINE_GIFT_CODE_LOGS' => 'WEBENGINE_GIFT_CODE_LOGS',
    'WEBENGINE_GIFT_CODE_PACKS' => 'WEBENGINE_GIFT_CODE_PACKS',
    'WEBENGINE_GUIDES' => 'WEBENGINE_GUIDES',
    'WEBENGINE_GUIDES_TRANSLATIONS' => 'WEBENGINE_GUIDES_TRANSLATIONS',
    'WEBENGINE_MERCADOPAGO_TRANSACTIONS' => 'WEBENGINE_MERCADOPAGO_TRANSACTIONS',
	'WEBENGINE_PAYMENT_CREDIT_LEDGER' => 'WEBENGINE_PAYMENT_CREDIT_LEDGER',
    'WEBENGINE_NEWS' => 'WEBENGINE_NEWS',
    'WEBENGINE_NEWS_TRANSLATIONS' => 'WEBENGINE_NEWS_TRANSLATIONS',
    'WEBENGINE_PASSCHANGE_REQUEST' => 'WEBENGINE_PASSCHANGE_REQUEST',
    'WEBENGINE_PAYPAL_TRANSACTIONS' => 'WEBENGINE_PAYPAL_TRANSACTIONS',
    'WEBENGINE_PLUGIN_TICKETSYSTEM' => 'WEBENGINE_PLUGIN_TICKETSYSTEM',
    'WEBENGINE_PLUGIN_TICKETSYSTEM_CONTENT' => 'WEBENGINE_PLUGIN_TICKETSYSTEM_CONTENT',
    'WEBENGINE_PLUGINS' => 'WEBENGINE_PLUGINS',
    'WEBENGINE_REDEEMCODE' => 'WEBENGINE_REDEEMCODE',
    'WEBENGINE_REDEEMCODE_LOGS' => 'WEBENGINE_REDEEMCODE_LOGS',
    'WEBENGINE_REFERRALSYSTEM' => 'WEBENGINE_REFERRALSYSTEM',
    'WEBENGINE_REGISTER_ACCOUNT' => 'WEBENGINE_REGISTER_ACCOUNT',
    'WEBENGINE_VOTE_LOGS' => 'WEBENGINE_VOTE_LOGS',
    'WEBENGINE_VOTE_SITES' => 'WEBENGINE_VOTE_SITES',
    'WEBENGINE_VOTES' => 'WEBENGINE_VOTES',
    'WEBENGINE_ITEMS_WEBSHOP' => 'WEBENGINE_ITEMS_WEBSHOP',
    'WEBENGINE_WEBSHOP_LOGS' => 'WEBENGINE_WEBSHOP_LOGS'
);
// FIN SQL_LIST


$install['step_list'] = array(
	array('install_intro.php', 'Introducción'),
	array('install_step_1.php', 'Requisitos del servidor web'),
	array('install_step_2.php', 'Conexión a la base de datos'),
	array('install_step_3.php', 'Creación de tablas'),
	array('install_step_4.php', 'Tareas programadas'),
	array('install_step_5.php', 'Configuración del sitio'),
);

$install['cron_jobs'] = array(
	// cron_name,cron_description,cron_file_run,cron_run_time,cron_status,cron_protected,cron_file_md5
	array('Ranking de niveles','Actualiza la clasificación de personajes por nivel','levels_ranking.php','300','1','0'),
	array('Ranking de reinicios','Actualiza la clasificación de personajes por reinicios','resets_ranking.php','300','1','0'),
	array('Ranking de asesinatos','Actualiza la clasificación de los mejores asesinos','killers_ranking.php','300','1','0'),
	array('Ranking de nivel maestro','Actualiza la clasificación de personajes por nivel maestro','masterlevel_ranking.php','300','1','0'),
	array('Ranking de clanes','Actualiza la clasificación de los mejores clanes','guilds_ranking.php','300','1','0'),
	array('Ranking de reinicios maestros','Actualiza la clasificación de personajes por MasterReset','grandresets_ranking.php','300','1','0'),
	array('Ranking de jugadores en línea','Actualiza la clasificación de jugadores conectados','online_ranking.php','300','1','0'),
	array('Ranking Gens','Actualiza la clasificación de Gens','gens_ranking.php','300','1','0'),
	array('Ranking de votos','Actualiza la clasificación de votos','votes_ranking.php','300','1','0'),
	array('Castle Siege','Guarda en caché la información de Castle Siege','castle_siege.php','300','1','0'),
	array('Sistema de bloqueos','Retira los bloqueos temporales vencidos','temporal_bans.php','300','1','0'),
	array('Información del servidor','Actualiza las estadísticas del panel lateral','server_info.php','300','1','0'),
	array('País de las cuentas','Detecta el país de las cuentas mediante su dirección IP','account_country.php','60','1','0'),
	array('País de los personajes','Guarda en caché el país de los personajes','character_country.php','300','1','0'),
	array('Personajes en línea','Guarda en caché los personajes conectados','online_characters.php','300','1','0'),
	array('Ranking general','Actualiza la clasificación general de personajes','general_ranking.php','300','1','0'),
	array('Ranking de Blood Castle','Actualiza la clasificación de Blood Castle','bloodcastle_ranking.php','300','1','0'),
	array('Ranking de Chaos Castle','Actualiza la clasificación de Chaos Castle','chaoscastle_ranking.php','300','1','0'),
	array('Ranking de Devil Square','Actualiza la clasificación de Devil Square','devilsquare_ranking.php','300','1','0'),
	array('Ranking de Illusion Temple','Actualiza la clasificación de Illusion Temple','illusiontemple_ranking.php','300','1','0'),
	array('Ranking de duelos','Actualiza la clasificación de duelos','duel_ranking.php','300','1','0'),
	// TvT queda fuera hasta que exista un cron y una consulta compatibles con su módulo.
);

$install['PDO_PWD_ENCRYPT'] = array(
	'none',
	'wzmd5',
	'phpmd5',
	'sha256',
);
