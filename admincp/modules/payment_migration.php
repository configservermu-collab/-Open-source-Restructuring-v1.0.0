<?php

if(!isLoggedIn() || !isset($_SESSION['username']) || !isAdmincpAuthenticated($_SESSION['username'])) {
	http_response_code(403);
	return;
}
require_once(__PATH_CLASSES__ . 'class.installerdatabase.php');

$ledgerSqlFile = dirname(__DIR__, 2) . '/install/sql/WEBENGINE_PAYMENT_CREDIT_LEDGER.sql';
$ledgerSql = is_file($ledgerSqlFile) && is_readable($ledgerSqlFile) ? file_get_contents($ledgerSqlFile) : false;
$mercadoPagoSqlFile = dirname(__DIR__, 2) . '/install/sql/WEBENGINE_MERCADOPAGO_TRANSACTIONS.sql';
$databaseNames = array('MuOnline', 'Me_MuOnline');
$statuses = array();
$errors = array();

function webenginePaymentMigrationHasUniquePurchaseIndex($database) {
	$indexRows = $database->query_fetch("SELECT i.name FROM sys.indexes AS i INNER JOIN sys.index_columns AS ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id INNER JOIN sys.columns AS c ON c.object_id = ic.object_id AND c.column_id = ic.column_id WHERE i.object_id = OBJECT_ID('dbo.WEBENGINE_MERCADOPAGO_TRANSACTIONS') AND i.is_unique = 1 AND i.is_disabled = 0 AND i.is_hypothetical = 0 AND i.has_filter = 0 AND c.name = 'id_compra' AND ic.key_ordinal = 1 AND (SELECT COUNT(*) FROM sys.index_columns AS key_columns WHERE key_columns.object_id = i.object_id AND key_columns.index_id = i.index_id AND key_columns.key_ordinal > 0) = 1");
	if($indexRows === false) throw new Exception('payment index inspection failed');
	return is_array($indexRows) && !empty($indexRows);
}

function webenginePaymentMigrationHasDuplicatePurchases($database) {
	$duplicateRows = $database->query_fetch('SELECT TOP 1 [id_compra] FROM [dbo].[WEBENGINE_MERCADOPAGO_TRANSACTIONS] GROUP BY [id_compra] HAVING COUNT(*) > 1');
	if($duplicateRows === false) throw new Exception('payment duplicate inspection failed');
	return is_array($duplicateRows) && !empty($duplicateRows);
}

if(isset($_POST['payment_migration_submit'])) {
	if($_SERVER['REQUEST_METHOD'] !== 'POST' || !webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		http_response_code(403);
		message('error', 'La solicitud de migración no es válida. Recarga la página e inténtalo otra vez.');
	} else {
		$mercadoPagoSql = is_file($mercadoPagoSqlFile) ? file_get_contents($mercadoPagoSqlFile) : false;
		foreach($databaseNames as $databaseName) {
			$migrationStatus = array('ledger' => false, 'mercadopago' => false, 'mercadopago_unique' => false);
			try {
				$database = Connection::Database($databaseName);
				if(!$database) throw new Exception('database unavailable');
				$ledgerExists = $database->query_fetch_single("SELECT * FROM sysobjects WHERE xtype = 'U' AND name = ?", array('WEBENGINE_PAYMENT_CREDIT_LEDGER'));
				$transactionsExist = $database->query_fetch_single("SELECT * FROM sysobjects WHERE xtype = 'U' AND name = ?", array('WEBENGINE_MERCADOPAGO_TRANSACTIONS'));
				if($ledgerExists === false) throw new Exception('ledger inspection failed');
				if(!$ledgerExists && (!is_string($ledgerSql) || trim($ledgerSql) === '' || !$database->query($ledgerSql))) throw new Exception('ledger create failed');
				if(!WebEngineInstallerDatabase::hasPaymentLedgerSchema($database)) throw new Exception('ledger schema is incompatible');
				$migrationStatus['ledger'] = true;
				if(!$transactionsExist) {
					if(!is_string($mercadoPagoSql) || trim($mercadoPagoSql) === '' || !$database->query($mercadoPagoSql)) throw new Exception('Mercado Pago table create failed');
					$migrationStatus['mercadopago'] = true;
					$migrationStatus['mercadopago_unique'] = true;
				} else {
					if(!WebEngineInstallerDatabase::hasMercadoPagoTransactionColumns($database)) throw new Exception('Mercado Pago columns are incompatible');
					$migrationStatus['mercadopago'] = true;
					if(webenginePaymentMigrationHasUniquePurchaseIndex($database)) {
						$migrationStatus['mercadopago_unique'] = true;
					} else {
						if(webenginePaymentMigrationHasDuplicatePurchases($database)) {
							$migrationStatus['mercadopago_unique'] = 'duplicates';
							throw new Exception('duplicate Mercado Pago purchases require manual review');
						}
						$createUniquePurchaseIndex = 'CREATE UNIQUE NONCLUSTERED INDEX [UQ_WEBENGINE_MERCADOPAGO_TRANSACTIONS_id_compra] ON [dbo].[WEBENGINE_MERCADOPAGO_TRANSACTIONS] ([id_compra])';
						if(!$database->query($createUniquePurchaseIndex)) throw new Exception('Mercado Pago index create failed');
						$migrationStatus['mercadopago_unique'] = true;
					}
				}
				if(!WebEngineInstallerDatabase::hasMercadoPagoTransactionsSchema($database)) throw new Exception('Mercado Pago schema is incompatible');
				$statuses[$databaseName] = $migrationStatus;
			} catch(Throwable $exception) {
				$migrationStatus['mercadopago'] = false;
				$statuses[$databaseName] = $migrationStatus;
				$errors[] = $databaseName;
			}
		}
		if(empty($errors)) message('success', 'Las tablas de pagos están disponibles en las bases configuradas. No se modificaron saldos ni transacciones existentes.');
		else message('error', 'No se pudo completar la migración en todas las bases configuradas: '.htmlspecialchars(implode(', ', $errors), ENT_QUOTES, 'UTF-8').'. Revisa el esquema del ledger, los duplicados históricos y los permisos SQL; no se borraron ni modificaron transacciones.');
	}
}

foreach($databaseNames as $databaseName) {
	if(array_key_exists($databaseName, $statuses)) continue;
	try {
		$database = Connection::Database($databaseName);
		$transactionsExist = (bool)$database->query_fetch_single("SELECT * FROM sysobjects WHERE xtype = 'U' AND name = ?", array('WEBENGINE_MERCADOPAGO_TRANSACTIONS'));
		$statuses[$databaseName] = array(
			'ledger' => WebEngineInstallerDatabase::hasPaymentLedgerSchema($database),
			'mercadopago' => WebEngineInstallerDatabase::hasMercadoPagoTransactionsSchema($database),
			'mercadopago_unique' => $transactionsExist ? webenginePaymentMigrationHasUniquePurchaseIndex($database) : false
		);
	} catch(Throwable $exception) {
		$statuses[$databaseName] = array('ledger' => false, 'mercadopago' => false, 'mercadopago_unique' => false);
	}
}

$allReady = true;
foreach($statuses as $status) {
	if(empty($status['ledger']) || empty($status['mercadopago']) || $status['mercadopago_unique'] !== true) $allReady = false;
}
?>
<h1 class="page-header">Migración de pagos</h1>
<p>Esta migración crea las tablas que falten y protege las compras de Mercado Pago contra IDs duplicados cuando no existen duplicados históricos. No altera ni elimina saldos, pagos o registros existentes.</p>
<table class="table table-striped table-bordered">
	<thead><tr><th>Base lógica</th><th>Ledger de créditos</th><th>Transacciones Mercado Pago</th><th>Índice único de compra</th></tr></thead>
	<tbody>
	<?php foreach($statuses as $databaseName => $status) { ?>
		<tr>
			<td><?php echo htmlspecialchars($databaseName, ENT_QUOTES, 'UTF-8'); ?></td>
			<td><?php echo $status['ledger'] ? 'Disponible' : 'Pendiente'; ?></td>
			<td><?php echo $status['mercadopago'] ? 'Disponible' : 'Pendiente'; ?></td>
			<td><?php echo $status['mercadopago_unique'] === true ? 'Disponible' : ($status['mercadopago_unique'] === 'duplicates' ? 'Duplicados: revisión requerida' : 'Pendiente'); ?></td>
		</tr>
	<?php } ?>
	</tbody>
</table>
<?php if(!$allReady) { ?>
	<form method="post">
		<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
		<button type="submit" name="payment_migration_submit" value="1" class="btn btn-primary">Aplicar migración de pagos</button>
	</form>
<?php } else { ?>
	<div class="alert alert-success">Las tablas requeridas están listas.</div>
<?php } ?>
