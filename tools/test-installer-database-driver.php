<?php

require_once __DIR__ . '/../includes/classes/class.installerdatabase.php';
require_once __DIR__ . '/../includes/functions.php';

class InstallerLedgerSchemaFixtureDatabase {
	public $columnRows = array();
	public $indexRows = array();

	public function query_fetch($query, $parameters = array()) {
		if(strpos($query, 'FROM sys.columns') !== false) return $this->columnRows;
		if(strpos($query, 'FROM sys.indexes') !== false) return $this->indexRows;
		return false;
	}
}

$cases = array(
	array('1', 'pdo_dblib', array('pdo_dblib'), array('dblib'), true),
	array('1', 'pdo_dblib', array('pdo_dblib'), array('sqlsrv'), false),
	array('1', 'pdo_dblib', array('pdo_sqlsrv'), array('dblib'), false),
	array('2', 'pdo_sqlsrv', array('pdo_sqlsrv'), array('sqlsrv'), true),
	array('2', 'pdo_sqlsrv', array('pdo_dblib'), array('sqlsrv'), false),
	array('3', false, array('pdo_dblib', 'pdo_sqlsrv'), array('dblib', 'sqlsrv'), false),
	array(array('2'), false, array('pdo_sqlsrv'), array('sqlsrv'), false),
);

foreach($cases as $index => $case) {
	if(WebEngineInstallerDatabase::pdoExtensionForDriver($case[0]) !== $case[1]
		|| WebEngineInstallerDatabase::isDriverAvailable($case[0], $case[2], $case[3]) !== $case[4]) {
		throw new RuntimeException('Falló el caso de controlador PDO sintético ' . ($index + 1) . '.');
	}
}

$databaseCases = array(
	array('MuOnline', 'Me_MuOnline', array('MuOnline', 'Me_MuOnline')),
	array('MuOnline', 'MuOnline', array('MuOnline')),
	array('MuOnline', null, array('MuOnline')),
	array('MuOnline', array('Me_MuOnline'), false),
	array('MuOnline;DROP', 'Me_MuOnline', false),
	array('', null, false),
);
foreach($databaseCases as $index => $case) {
	if(WebEngineInstallerDatabase::uniqueDatabaseNames($case[0], $case[1]) !== $case[2]) {
		throw new RuntimeException('Falló el caso de nombres de bases sintético ' . ($index + 1) . '.');
	}
}
$ledgerDatabase = new InstallerLedgerSchemaFixtureDatabase();
$ledgerDatabase->columnRows = array(
	array('column_name' => 'provider', 'data_type' => 'varchar', 'max_length' => 20, 'is_nullable' => 0, 'scale' => 0, 'default_object_id' => 0),
	array('column_name' => 'transaction_id', 'data_type' => 'varchar', 'max_length' => 100, 'is_nullable' => 0, 'scale' => 0, 'default_object_id' => 0),
	array('column_name' => 'config_id', 'data_type' => 'int', 'max_length' => 4, 'is_nullable' => 0, 'scale' => 0, 'default_object_id' => 0),
	array('column_name' => 'account_identifier', 'data_type' => 'varchar', 'max_length' => 255, 'is_nullable' => 0, 'scale' => 0, 'default_object_id' => 0),
	array('column_name' => 'credit_amount', 'data_type' => 'int', 'max_length' => 4, 'is_nullable' => 0, 'scale' => 0, 'default_object_id' => 0),
	array('column_name' => 'created_at', 'data_type' => 'datetime2', 'max_length' => 6, 'is_nullable' => 0, 'scale' => 0, 'default_object_id' => 1),
);
$ledgerDatabase->indexRows = array(
	array('index_name' => 'PK_WEBENGINE_PAYMENT_CREDIT_LEDGER', 'column_name' => 'provider', 'key_ordinal' => 1),
	array('index_name' => 'PK_WEBENGINE_PAYMENT_CREDIT_LEDGER', 'column_name' => 'transaction_id', 'key_ordinal' => 2),
);
if(!WebEngineInstallerDatabase::hasPaymentLedgerSchema($ledgerDatabase)) throw new RuntimeException('No se aceptó el esquema sintético válido del ledger.');
$ledgerDatabase->indexRows = array();
if(WebEngineInstallerDatabase::hasPaymentLedgerSchema($ledgerDatabase)) throw new RuntimeException('Se aceptó un ledger sin clave única compuesta.');
$ledgerDatabase->indexRows = array(
	array('index_name' => 'UQ_wrong_order', 'column_name' => 'transaction_id', 'key_ordinal' => 1),
	array('index_name' => 'UQ_wrong_order', 'column_name' => 'provider', 'key_ordinal' => 2),
);
if(!WebEngineInstallerDatabase::hasPaymentLedgerSchema($ledgerDatabase)) throw new RuntimeException('Se rechazó una clave única segura con orden inverso.');
$ledgerDatabase->indexRows = array(
	array('index_name' => 'UQ_extra_column', 'column_name' => 'provider', 'key_ordinal' => 1),
	array('index_name' => 'UQ_extra_column', 'column_name' => 'transaction_id', 'key_ordinal' => 2),
	array('index_name' => 'UQ_extra_column', 'column_name' => 'config_id', 'key_ordinal' => 3),
);
if(WebEngineInstallerDatabase::hasPaymentLedgerSchema($ledgerDatabase)) throw new RuntimeException('Se aceptó una clave única que no cubre solo la pareja de pago.');
$ledgerDatabase->indexRows = array(
	array('index_name' => 'PK_WEBENGINE_PAYMENT_CREDIT_LEDGER', 'column_name' => 'provider', 'key_ordinal' => 1),
	array('index_name' => 'PK_WEBENGINE_PAYMENT_CREDIT_LEDGER', 'column_name' => 'transaction_id', 'key_ordinal' => 2),
);
$ledgerDatabase->columnRows[5]['default_object_id'] = 0;
if(WebEngineInstallerDatabase::hasPaymentLedgerSchema($ledgerDatabase)) throw new RuntimeException('Se aceptó un ledger sin valor predeterminado para created_at.');

$transactionsDatabase = new InstallerLedgerSchemaFixtureDatabase();
$transactionColumns = array(
	'id' => array('int', 4, 0, 1), 'ip_payed' => array('varchar', 50, 1, 0), 'userid' => array('varchar', 25, 1, 0),
	'user_mercadopago' => array('varchar', 50, 1, 0), 'id_compra' => array('varchar', 25, 0, 0), 'usermu' => array('varchar', 50, 1, 0),
	'credits' => array('varchar', 50, 1, 0), 'descript' => array('varchar', 50, 1, 0), 'card' => array('varchar', 50, 1, 0),
	'card_method' => array('varchar', 50, 1, 0), 'card_name' => array('varchar', 50, 1, 0), 'card_dni' => array('varchar', 50, 1, 0),
	'card_date_create' => array('varchar', 50, 1, 0), 'card_date_last_update' => array('varchar', 50, 1, 0), 'card_mount' => array('varchar', 20, 1, 0),
	'type_coin_payed' => array('varchar', 10, 1, 0), 'state_compra' => array('varchar', 50, 1, 0), 'detail_compra' => array('varchar', 50, 1, 0),
	'dato_aprobado' => array('varchar', 50, 1, 0),
);
foreach($transactionColumns as $columnName => $definition) {
	$transactionsDatabase->columnRows[] = array('column_name' => $columnName, 'data_type' => $definition[0], 'max_length' => $definition[1], 'is_nullable' => $definition[2], 'is_identity' => $definition[3]);
}
$transactionsDatabase->indexRows = array(
	array('index_name' => 'PK_WEBENGINE_MERCADOPAGO_TRANSACTIONS', 'column_name' => 'id', 'key_ordinal' => 1),
	array('index_name' => 'UQ_WEBENGINE_MERCADOPAGO_TRANSACTIONS_id_compra', 'column_name' => 'id_compra', 'key_ordinal' => 1),
);
if(!WebEngineInstallerDatabase::hasMercadoPagoTransactionsSchema($transactionsDatabase)) throw new RuntimeException('Invalid synthetic Mercado Pago schema was rejected.');
$transactionsDatabase->indexRows = array($transactionsDatabase->indexRows[0]);
if(WebEngineInstallerDatabase::hasMercadoPagoTransactionsSchema($transactionsDatabase)) throw new RuntimeException('History without a unique purchase index was accepted.');
$transactionsDatabase->indexRows[] = array('index_name' => 'UQ_WEBENGINE_MERCADOPAGO_TRANSACTIONS_id_compra', 'column_name' => 'id_compra', 'key_ordinal' => 1);
$transactionsDatabase->columnRows[4]['is_nullable'] = 1;
if(WebEngineInstallerDatabase::hasMercadoPagoTransactionsSchema($transactionsDatabase)) throw new RuntimeException('Nullable id_compra incompatible with the DDL was accepted.');

$installerStep3Source = file_get_contents(__DIR__ . '/../install/install_step_3.php');
$installerLoaderSource = file_get_contents(__DIR__ . '/../install/loader.php');
$installerStep2Source = file_get_contents(__DIR__ . '/../install/install_step_2.php');
$installerStep5Source = file_get_contents(__DIR__ . '/../install/install_step_5.php');
if(!is_string($installerLoaderSource) || strpos($installerLoaderSource, 'WebEngineRuntimeConfig::selectedPath(__PATH_CONFIGS__, $installerConnectionPeer)') === false
	|| strpos($installerLoaderSource, "basename(\$webengineConfigsPath) === 'webengine.qa.local.json'") === false
	|| strpos($installerLoaderSource, 'array_replace($webengineDefaultConfig, $webengineInstallConfig)') === false
	|| !is_string($installerStep2Source) || strpos($installerStep2Source, 'install_step_2_qa_local_submit') === false
	|| strpos($installerStep2Source, 'webengineIsWindowsIntegratedAuthEnabled($webengineInstallConfig)') === false
	|| strpos($installerStep2Source, "new dB(\$host, \$port, \$db1, '', '', '2', true)") === false
	|| strpos($installerStep2Source, "new dB(\$host, \$port, \$db2, '', '', '2', true)") === false
	|| strpos($installerStep2Source, "'install_step_2_2'") === false
	|| !is_string($installerStep5Source) || strpos($installerStep5Source, "'SQL_WINDOWS_INTEGRATED_AUTH'") === false
	|| strpos($installerStep5Source, "\$_SESSION['install_sql_integrated_auth'] === true") === false
	|| strpos($installerStep5Source, '$webengineConfigsPath') === false
	|| strpos($installerStep3Source, "\$_SESSION['install_sql_integrated_auth'] === true") === false) {
	throw new RuntimeException('El instalador debe mantener SQL convencional en hosting y limitar WIA a la configuración QA seleccionada explícitamente.');
}
if(!is_string($installerStep3Source) || strpos($installerStep3Source, 'uniqueDatabaseNames(') === false || strpos($installerStep3Source, 'foreach($ledgerDatabaseNames as $ledgerDatabaseName)') === false || strpos($installerStep3Source, 'hasPaymentLedgerSchema($ledgerDatabase)') === false || strpos($installerStep3Source, 'foreach($ledgerDatabaseNames as $paymentDatabaseName)') === false || strpos($installerStep3Source, 'hasMercadoPagoTransactionsSchema($paymentDatabase)') === false) {
	throw new RuntimeException('El instalador debe verificar el ledger en cada base SQL configurada.');
}
$paymentMigrationSource = file_get_contents(__DIR__ . '/../admincp/modules/payment_migration.php');
if(!is_string($paymentMigrationSource) || strpos($paymentMigrationSource, 'hasPaymentLedgerSchema($database)') === false || strpos($paymentMigrationSource, 'hasMercadoPagoTransactionColumns($database)') === false || strpos($paymentMigrationSource, 'hasMercadoPagoTransactionsSchema($database)') === false
	|| strpos($paymentMigrationSource, "'/install/sql/WEBENGINE_PAYMENT_CREDIT_LEDGER.sql'") === false || strpos($paymentMigrationSource, "\$migrationStatus['mercadopago'] = false;") === false) {
	throw new RuntimeException('La migración AdminCP debe validar el ledger usando el SQL de instalación compartido.');
}
if(strpos($installerStep3Source, "\$sqlDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'sql';") === false
	|| strpos($installerStep3Source, "file_get_contents('sql/") !== false) {
	throw new RuntimeException('El instalador debe resolver los scripts SQL desde su propio directorio.');
}

$repoRoot = dirname(__DIR__);
$configSource = file_get_contents($repoRoot . '/includes/functions.php');
$configResolverSource = file_get_contents($repoRoot . '/includes/classes/class.publicorigin.php');
$databaseSource = file_get_contents($repoRoot . '/includes/classes/class.database.php');
$connectionSource = file_get_contents($repoRoot . '/includes/classes/class.connection.php');
$bootstrapSource = file_get_contents($repoRoot . '/includes/webengine.php');
$gitIgnoreSource = file_get_contents($repoRoot . '/.gitignore');
if(!is_string($configResolverSource) || strpos($configResolverSource, "getenv('WEBENGINE_QA_LOCAL_CONFIG')") === false
	|| strpos($configResolverSource, "'webengine.qa.local.json'") === false
	|| strpos($configResolverSource, "'webengine.json'") === false
	|| strpos($configResolverSource, "!self::isLoopbackPeer(\$connectionPeer)") === false
	|| strpos($configResolverSource, 'is_link($configPath) || !is_file($configPath) || !is_readable($configPath)') === false
	|| strpos($configResolverSource, 'realpath($configPath)') === false
	|| strpos($configResolverSource, 'dirname($canonicalPath)') === false
	|| strpos($configResolverSource, 'WEBENGINE_QA_LOCAL_CONFIG') === false
	|| !is_string($configSource) || strpos($configSource, 'WebEngineRuntimeConfig::selectedPath(__PATH_CONFIGS__, $peer)') === false
	|| strpos($configSource, "'SQL_WINDOWS_INTEGRATED_AUTH'") === false
	|| !is_string($bootstrapSource) || strpos($bootstrapSource, "selectedPath(__DIR__ . '/config', WEBENGINE_CONNECTION_PEER)") === false
	|| strpos($bootstrapSource, 'WebEnginePublicOrigin::fromConfigFile($webEngineConfigPath)') === false) {
	throw new RuntimeException('La configuración QA local debe ser opt-in, usar loopback real y no hacer fallback.');
}
if(!is_string($databaseSource) || strpos($databaseSource, "Server=np:' . \$server") === false
	|| strpos($databaseSource, ';Trusted_Connection=yes') !== false
	|| strpos($databaseSource, 'webengineSqlServerNamedPipeServer($SQLPORT)') === false
	|| strpos($databaseSource, "trim(\$SQLUSER) === ''") === false
	|| strpos($databaseSource, "DIRECTORY_SEPARATOR !== '\\\\'") === false
	|| strpos($databaseSource, "'sqlsrv:Server=' . \$SQLHOST . ',' . (int)\$SQLPORT") === false) {
	throw new RuntimeException('PDO_SQLSRV debe limitar Trusted Connection a QA Windows y conservar el DSN SQL convencional.');
}
if(!is_string($connectionSource) || strpos($connectionSource, 'webengineIsWindowsIntegratedAuthEnabled()') === false
	|| !is_string($bootstrapSource) || strpos($bootstrapSource, '!$windowsIntegratedAuth && !check_value($config[\'SQL_DB_USER\'])') === false
	|| strpos($bootstrapSource, "define('WEBENGINE_CONNECTION_PEER', \$proxyPeer)") === false
	|| !is_string($gitIgnoreSource) || strpos($gitIgnoreSource, 'includes/config/webengine.qa.local.json') === false
	|| strpos($gitIgnoreSource, 'includes/config/webengine.qa.local.json.lock') === false
	|| strpos($gitIgnoreSource, 'includes/config/webengine.qa.local.json.tmp.*') === false) {
	throw new RuntimeException('El modo integrado debe propagarse solo desde QA y mantener privados sus temporales.');
}

$pipeSlash = chr(92);
$syntheticPipe = $pipeSlash . $pipeSlash . '.' . $pipeSlash . 'pipe' . $pipeSlash . 'sql' . $pipeSlash . 'query';
$namedPipeCases = array(
	array($syntheticPipe, $syntheticPipe),
	array('np:' . $syntheticPipe, $syntheticPipe),
	array('Server=' . $syntheticPipe, $syntheticPipe),
	array(';Server=np:' . $syntheticPipe, $syntheticPipe),
	array('np:' . $pipeSlash . $pipeSlash . 'remote' . $pipeSlash . 'pipe' . $pipeSlash . 'sql' . $pipeSlash . 'query', false),
	array('Server=' . $syntheticPipe . ';Trusted_Connection=yes', false),
	array('Server=' . $syntheticPipe . ';Server=' . $syntheticPipe, false),
);
foreach($namedPipeCases as $index => $case) {
	if(webengineSqlServerNamedPipeServer($case[0]) !== $case[1]) throw new RuntimeException('Falló el caso sintético de named pipe ' . ($index + 1) . '.');
}

echo 'Contrato SQL Server: instalador, QA local y named pipes sintéticos verificados.' . PHP_EOL;
