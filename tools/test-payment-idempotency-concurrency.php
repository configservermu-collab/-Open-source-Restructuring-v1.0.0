<?php

if(PHP_SAPI !== 'cli' || DIRECTORY_SEPARATOR !== '\\') {
	fwrite(STDERR, "Esta prueba solo se ejecuta desde CLI en el entorno QA Windows autorizado.\n");
	exit(2);
}

$repoRoot = dirname(__DIR__);
define('WEBENGINE_CONNECTION_PEER', '127.0.0.1');
define('__PATH_CONFIGS__', $repoRoot . '/includes/config/');
putenv('WEBENGINE_QA_LOCAL_CONFIG=1');
require_once $repoRoot . '/includes/classes/class.publicorigin.php';
require_once $repoRoot . '/includes/functions.php';
require_once $repoRoot . '/includes/classes/class.database.php';

function webenginePaymentConcurrencyDatabase() {
	$config = webengineConfigs();
	if(!webengineIsWindowsIntegratedAuthEnabled($config)) throw new RuntimeException('QA local con Windows Integrated Authentication no está habilitado.');
	$database = new dB($config['SQL_DB_HOST'], $config['SQL_DB_PORT'], $config['SQL_DB_NAME'], $config['SQL_DB_USER'], $config['SQL_DB_PASS'], $config['SQL_PDO_DRIVER'], true);
	if($database->dead) throw new RuntimeException('No se pudo abrir la conexión SQL QA.');
	return $database;
}

function webenginePaymentConcurrencyTableName($value) {
	if(!is_string($value) || preg_match('/^##webengine_payment_[a-f0-9]{12}_(?:ledger|balance|gates|ready)$/D', $value) !== 1) throw new RuntimeException('El nombre de tabla temporal no es válido.');
	return '[' . $value . ']';
}

function webenginePaymentConcurrencyWorker($database, array $arguments) {
	if(count($arguments) !== 9) return 2;
	try {
		$ledger = webenginePaymentConcurrencyTableName($arguments[2]);
		$balance = webenginePaymentConcurrencyTableName($arguments[3]);
		$gate = webenginePaymentConcurrencyTableName($arguments[4]);
		$ready = webenginePaymentConcurrencyTableName($arguments[5]);
		$workerId = filter_var($arguments[6], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 32)));
		$provider = $arguments[7];
		$transactionId = isset($arguments[8]) ? $arguments[8] : '';
		if($workerId === false || !in_array($provider, array('mercadopago', 'paypal'), true)
			|| !is_string($transactionId) || !preg_match('/^synthetic-[a-f0-9]{12}$/D', $transactionId)) return 2;
		if(!$database->query('INSERT INTO ' . $ready . ' (worker_id) VALUES (?)', array($workerId))) return 3;
		$deadline = microtime(true) + 30;
		do {
			$gateRow = $database->query_fetch_single('SELECT started FROM ' . $gate . ' WHERE id = 1');
			if(is_array($gateRow) && isset($gateRow['started']) && (int)$gateRow['started'] === 1) break;
			if(microtime(true) >= $deadline) return 4;
			usleep(50000);
		} while(true);

		if(!$database->beginTransaction()) return 5;
		try {
			if(!$database->query('INSERT INTO ' . $ledger . ' (provider, transaction_id) VALUES (?, ?)', array($provider, $transactionId))) throw new RuntimeException('Synthetic ledger insert failed.');
			if(!$database->query('UPDATE ' . $balance . ' SET credits = credits + 100 WHERE id = 1')) throw new RuntimeException('Synthetic balance update failed.');
			if(!$database->commit()) throw new RuntimeException('Synthetic SQL commit failed.');
			echo "credited\n";
			return 0;
		} catch(PDOException $exception) {
			$errorInfo = isset($exception->errorInfo) && is_array($exception->errorInfo) ? $exception->errorInfo : array();
			$driverCode = isset($errorInfo[1]) ? (int)$errorInfo[1] : 0;
			$database->rollBack();
			if($driverCode === 2601 || $driverCode === 2627) {
				echo "duplicate\n";
				return 0;
			}
			return 6;
		} catch(Throwable $exception) {
			$database->rollBack();
			return 7;
		}
	} catch(Throwable $exception) {
		return 8;
	}
}

if(isset($argv[1]) && $argv[1] === 'worker') {
	try { $workerDatabase = webenginePaymentConcurrencyDatabase(); }
	catch(Throwable $exception) { exit(9); }
	exit(webenginePaymentConcurrencyWorker($workerDatabase, $argv));
}

$database = webenginePaymentConcurrencyDatabase();
$metadataProbe = $database->query_fetch_single("SELECT OBJECT_ID(?, 'U') AS table_id", array('dbo.WEBENGINE_MERCADOPAGO_TRANSACTIONS'));
if(!is_array($metadataProbe) || !array_key_exists('table_id', $metadataProbe)
	|| ($metadataProbe['table_id'] !== null && (int)$metadataProbe['table_id'] <= 0)) {
	throw new RuntimeException('La consulta de metadatos de la tabla de pagos no devolvió el contrato esperado.');
}
$tag = bin2hex(random_bytes(6));
$ledgerName = '##webengine_payment_' . $tag . '_ledger';
$balanceName = '##webengine_payment_' . $tag . '_balance';
$gateName = '##webengine_payment_' . $tag . '_gates';
$readyName = '##webengine_payment_' . $tag . '_ready';
$ledger = webenginePaymentConcurrencyTableName($ledgerName);
$balance = webenginePaymentConcurrencyTableName($balanceName);
$gate = webenginePaymentConcurrencyTableName($gateName);
$ready = webenginePaymentConcurrencyTableName($readyName);
$workerCount = 16;
$processes = array();

try {
	if(!$database->query('CREATE TABLE ' . $ledger . ' (provider varchar(24) NOT NULL, transaction_id varchar(64) NOT NULL, CONSTRAINT [PK_' . $ledgerName . '] PRIMARY KEY (provider, transaction_id))')) throw new RuntimeException('No se pudo crear el ledger temporal de QA.');
	if(!$database->query('CREATE TABLE ' . $balance . ' (id int NOT NULL PRIMARY KEY, credits int NOT NULL)')) throw new RuntimeException('No se pudo crear el saldo temporal de QA.');
	if(!$database->query('CREATE TABLE ' . $gate . ' (id int NOT NULL PRIMARY KEY, started bit NOT NULL)') || !$database->query('INSERT INTO ' . $gate . ' (id, started) VALUES (1, 0)')) throw new RuntimeException('No se pudo crear la barrera temporal de QA.');
	if(!$database->query('CREATE TABLE ' . $ready . ' (worker_id int NOT NULL PRIMARY KEY)')) throw new RuntimeException('No se pudo crear el control temporal de workers.');
	if(!$database->query('INSERT INTO ' . $balance . ' (id, credits) VALUES (1, 0)')) throw new RuntimeException('No se pudo inicializar el saldo sintético.');

	$phpExecutable = PHP_BINARY;
	$scriptPath = __FILE__;
	foreach(array('mercadopago', 'paypal') as $provider) {
		$transactionId = 'synthetic-' . $tag;
		if(!$database->query('DELETE FROM ' . $ready) || !$database->query('DELETE FROM ' . $gate) || !$database->query('INSERT INTO ' . $gate . ' (id, started) VALUES (1, 0)')) throw new RuntimeException('No se pudo reiniciar la barrera temporal de QA.');
		$processes = array();
		for($workerId = 1; $workerId <= $workerCount; $workerId++) {
			$command = array($phpExecutable, $scriptPath, 'worker', $ledgerName, $balanceName, $gateName, $readyName, (string)$workerId, $provider, $transactionId);
			$descriptors = array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w'));
			$process = @proc_open($command, $descriptors, $pipes, $repoRoot, null, array('bypass_shell' => true));
			if(!is_resource($process)) throw new RuntimeException('No se pudo iniciar un worker sintético.');
			fclose($pipes[0]);
			$processes[] = array('process' => $process, 'stdout' => $pipes[1], 'stderr' => $pipes[2]);
		}

		$readyDeadline = microtime(true) + 30;
		do {
			$readyCountRow = $database->query_fetch_single('SELECT COUNT(*) AS ready_count FROM ' . $ready);
			$readyCount = is_array($readyCountRow) && isset($readyCountRow['ready_count']) ? (int)$readyCountRow['ready_count'] : 0;
			if($readyCount === $workerCount) break;
			if(microtime(true) >= $readyDeadline) throw new RuntimeException('Los workers sintéticos no llegaron a la barrera SQL.');
			usleep(50000);
		} while(true);
		if(!$database->query('UPDATE ' . $gate . ' SET started = 1 WHERE id = 1')) throw new RuntimeException('No se pudo liberar la barrera SQL.');

		$credited = 0;
		$duplicates = 0;
		foreach($processes as $worker) {
			$stdout = stream_get_contents($worker['stdout']);
			$stderr = stream_get_contents($worker['stderr']);
			fclose($worker['stdout']);
			fclose($worker['stderr']);
			$exitCode = proc_close($worker['process']);
			if($exitCode !== 0 || $stderr !== '') throw new RuntimeException('Falló un worker SQL sintético.');
			if(trim((string)$stdout) === 'credited') $credited++;
			elseif(trim((string)$stdout) === 'duplicate') $duplicates++;
			else throw new RuntimeException('Un worker SQL devolvió un resultado inesperado.');
		}
		$processes = array();
		if($credited !== 1 || $duplicates !== $workerCount - 1) throw new RuntimeException('La carrera no produjo exactamente una acreditación sintética.');
		$ledgerRow = $database->query_fetch_single('SELECT COUNT(*) AS ledger_count FROM ' . $ledger . ' WHERE provider = ? AND transaction_id = ?', array($provider, $transactionId));
		$balanceRow = $database->query_fetch_single('SELECT credits FROM ' . $balance . ' WHERE id = 1');
		if(!is_array($ledgerRow) || (int)$ledgerRow['ledger_count'] !== 1 || !is_array($balanceRow) || (int)$balanceRow['credits'] !== 100 * ($provider === 'mercadopago' ? 1 : 2)) {
			throw new RuntimeException('El ledger o el saldo sintético no coincide con los pagos concurrentes.');
		}
	}
	if(!$database->query('DROP TABLE ' . $ready) || !$database->query('DROP TABLE ' . $gate) || !$database->query('DROP TABLE ' . $balance) || !$database->query('DROP TABLE ' . $ledger)) throw new RuntimeException('No se pudo limpiar las tablas temporales QA.');
	echo "Idempotencia SQL concurrente: 16 intentos por proveedor, 1 crédito por transacción y saldo sintético único verificados; tablas temporales eliminadas.\n";
} catch(Throwable $exception) {
	foreach($processes as $worker) {
		if(is_resource($worker['stdout'])) fclose($worker['stdout']);
		if(is_resource($worker['stderr'])) fclose($worker['stderr']);
		if(is_resource($worker['process'])) @proc_terminate($worker['process']);
	}
	fwrite(STDERR, "La prueba de concurrencia de pagos no se completó; se usaron solo tablas globales temporales QA.\n");
	exit(1);
}
