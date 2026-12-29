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
?>
<h3>Crear tablas</h3>
<br />
<?php
try {
	$step3Action = (isset($_POST['install_step_3_action']) && is_string($_POST['install_step_3_action'])) ? $_POST['install_step_3_action'] : '';
	$continueRequested = isset($_POST['install_step_3_submit']);
	$createRequested = ($step3Action === 'create');
	$recreateRequested = ($step3Action === 'recreate');

	if($continueRequested || $createRequested || $recreateRequested) {
		if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'install_csrf_token')) throw new Exception('El token de seguridad no es válido.');
	}
	if($recreateRequested) {
		$submittedNonce = (isset($_POST['install_step_3_force_nonce']) && is_string($_POST['install_step_3_force_nonce'])) ? $_POST['install_step_3_force_nonce'] : '';
		$sessionNonce = (isset($_SESSION['install_step_3_force_nonce']) && is_string($_SESSION['install_step_3_force_nonce'])) ? $_SESSION['install_step_3_force_nonce'] : '';
		unset($_SESSION['install_step_3_force_nonce']);
		if(!isset($_POST['install_step_3_force_confirm']) || $_POST['install_step_3_force_confirm'] !== 'yes' || $sessionNonce === '' || !hash_equals($sessionNonce, $submittedNonce)) {
			throw new Exception('Confirma la eliminación usando el formulario actual del instalador.');
		}
	}
	$ledgerDatabaseNames = WebEngineInstallerDatabase::uniqueDatabaseNames(
		isset($_SESSION['install_sql_db1']) ? $_SESSION['install_sql_db1'] : '',
		array_key_exists('install_sql_db2', $_SESSION) ? $_SESSION['install_sql_db2'] : null
	);
	if($ledgerDatabaseNames === false) throw new Exception('No se pudieron validar los nombres de base para instalar el ledger de pagos.');
	$selectedInstallDatabaseName = count($ledgerDatabaseNames) > 1 ? $ledgerDatabaseNames[1] : $ledgerDatabaseNames[0];
	$installWindowsIntegratedAuth = isset($_SESSION['install_sql_integrated_auth']) && $_SESSION['install_sql_integrated_auth'] === true;

	// Conexión a base de datos
	if(count($ledgerDatabaseNames) > 1) {
		$mudb = new dB(
			$_SESSION['install_sql_host'],
			$_SESSION['install_sql_port'],
			$_SESSION['install_sql_db2'],
			$_SESSION['install_sql_user'],
			$_SESSION['install_sql_pass'],
			$_SESSION['install_sql_dsn'],
			$installWindowsIntegratedAuth
		);
	} else {
		$mudb = new dB(
			$_SESSION['install_sql_host'],
			$_SESSION['install_sql_port'],
			$_SESSION['install_sql_db1'],
			$_SESSION['install_sql_user'],
			$_SESSION['install_sql_pass'],
			$_SESSION['install_sql_dsn'],
			$installWindowsIntegratedAuth
		);
	}

	if($mudb->dead) throw new Exception("No se pudo conectar a la base de datos.");

	// Validar SQL list
	if(!is_array($install['sql_list'])) throw new Exception('No se pudo cargar la lista de tablas SQL de WebEngine.');
	$sqlDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'sql';

	foreach($install['sql_list'] as $sqlFileName => $sqlTableName) {
		$sqlFilePath = $sqlDirectory . DIRECTORY_SEPARATOR . $sqlFileName . '.sql';
		if(!is_file($sqlFilePath) || !is_readable($sqlFilePath)) {
			throw new Exception('Falta el archivo SQL: sql/' . $sqlFileName . '.sql');
		}
	}

	$error = false;
	$allTablesReady = true;
	echo '<div class="list-group">';

	foreach($install['sql_list'] as $sqlFileName => $sqlTableName) {
		$sqlFilePath = $sqlDirectory . DIRECTORY_SEPARATOR . $sqlFileName . '.sql';
		$sqlFileContents = file_get_contents($sqlFilePath);
		if(!is_string($sqlFileContents) || trim($sqlFileContents) === '') {
			echo '<div class="list-group-item">'.$sqlTableName.'<span class="label label-danger pull-right">SQL ausente</span></div>';
			$error = true;
			$allTablesReady = false;
			continue;
		}

		$query = str_replace('{TABLE_NAME}', $sqlTableName, $sqlFileContents);
		if(!$query) continue;

		$tableExists = $mudb->query_fetch_single(
			"SELECT * FROM sysobjects WHERE xtype = 'U' AND name = ?",
			array($sqlTableName)
		);
		$protectedTables = array('CashShopData', 'MasterSkillTree', 'WEBENGINE_PAYMENT_CREDIT_LEDGER', 'WEBENGINE_MERCADOPAGO_TRANSACTIONS', 'WEBENGINE_PAYPAL_TRANSACTIONS');
		if($recreateRequested && $tableExists && !in_array($sqlTableName, $protectedTables, true)) {
			if(!$mudb->query("DROP TABLE " . $sqlTableName)) {
				echo '<div class="list-group-item">'.$sqlTableName.'<span class="label label-danger pull-right">No se pudo eliminar</span></div>';
				$error = true;
				$allTablesReady = false;
				continue;
			}
			$tableExists = null;
		}

		if(!$tableExists && ($createRequested || $recreateRequested)) {
			$create = $mudb->query($query);
			if($create) {
				$tableExists = true;
				$statusLabel = 'Creada';
			} else {
				echo '<div class="list-group-item">'.$sqlTableName.'<span class="label label-danger pull-right">Error</span></div>';
				$error = true;
				$allTablesReady = false;
				continue;
			}
		} elseif($tableExists) {
			$statusLabel = 'Ya existe';
		} else {
			$statusLabel = 'Falta';
			$allTablesReady = false;
		}
		$labelClass = ($statusLabel === 'Falta') ? 'label-warning' : 'label-success';
		echo '<div class="list-group-item">'.$sqlTableName.'<span class="label '.$labelClass.' pull-right">'.$statusLabel.'</span></div>';
	}

	$ledgerSqlFile = $sqlDirectory . DIRECTORY_SEPARATOR . 'WEBENGINE_PAYMENT_CREDIT_LEDGER.sql';
	$ledgerSql = is_file($ledgerSqlFile) && is_readable($ledgerSqlFile) ? file_get_contents($ledgerSqlFile) : false;
	foreach($ledgerDatabaseNames as $ledgerDatabaseName) {
		$ledgerDatabase = $ledgerDatabaseName === $selectedInstallDatabaseName ? $mudb : new dB($_SESSION['install_sql_host'], $_SESSION['install_sql_port'], $ledgerDatabaseName, $_SESSION['install_sql_user'], $_SESSION['install_sql_pass'], $_SESSION['install_sql_dsn']);
		$ledgerExists = (!$ledgerDatabase->dead && is_string($ledgerSql) && trim($ledgerSql) !== '')
			? $ledgerDatabase->query_fetch_single("SELECT * FROM sysobjects WHERE xtype = 'U' AND name = ?", array('WEBENGINE_PAYMENT_CREDIT_LEDGER'))
			: false;
		$ledgerStatus = 'error';
		$ledgerDetail = 'No se pudo comprobar la tabla ni el archivo SQL de instalación.';
		if(!is_string($ledgerSql) || trim($ledgerSql) === '') {
			$ledgerDetail = 'No se encuentra install/sql/WEBENGINE_PAYMENT_CREDIT_LEDGER.sql.';
		} elseif($ledgerDatabase->dead) {
			$ledgerDetail = 'No se pudo conectar a esta base de datos.';
		} elseif($ledgerExists === false) {
			$ledgerDetail = 'SQL Server no pudo consultar la existencia de la tabla; revisa permisos y el log privado de errores SQL.';
		} elseif($ledgerExists === null) {
			if($createRequested || $recreateRequested) {
				if($ledgerDatabase->query($ledgerSql)) {
					$ledgerStatus = WebEngineInstallerDatabase::hasPaymentLedgerSchema($ledgerDatabase) ? 'ready' : 'incompatible';
					$ledgerDetail = ($ledgerStatus === 'ready') ? '' : 'La tabla se creó, pero sus columnas o su clave única no coinciden con el esquema requerido.';
				} else {
					$ledgerDetail = 'SQL Server rechazó la creación de la tabla; revisa permisos y el log privado de errores SQL.';
				}
			} else {
				$ledgerStatus = 'missing';
				$ledgerDetail = 'La tabla todavía no existe. Pulsa «Crear tablas faltantes» para instalarla.';
			}
		} else {
			$ledgerStatus = WebEngineInstallerDatabase::hasPaymentLedgerSchema($ledgerDatabase) ? 'ready' : 'incompatible';
			$ledgerDetail = ($ledgerStatus === 'ready') ? '' : 'La tabla existe, pero no coincide con las columnas requeridas o la clave única provider + transaction_id. El instalador no modificó ni eliminó la tabla.';
		}
		$safeLedgerDatabaseName = htmlspecialchars($ledgerDatabaseName, ENT_QUOTES, 'UTF-8');
		if($ledgerStatus !== 'ready') {
			$ledgerLabelClass = ($ledgerStatus === 'missing') ? 'label-warning' : 'label-danger';
			$ledgerLabel = ($ledgerStatus === 'missing') ? 'Falta' : (($ledgerStatus === 'incompatible') ? 'Esquema incompatible' : 'Error SQL');
			echo '<div class="list-group-item">WEBENGINE_PAYMENT_CREDIT_LEDGER ('.$safeLedgerDatabaseName.')<span class="label '.$ledgerLabelClass.' pull-right">'.$ledgerLabel.'</span><div>'.htmlspecialchars($ledgerDetail, ENT_QUOTES, 'UTF-8').'</div></div>';
			if($ledgerStatus !== 'missing') $error = true;
			$allTablesReady = false;
		} else {
			echo '<div class="list-group-item">WEBENGINE_PAYMENT_CREDIT_LEDGER ('.$safeLedgerDatabaseName.')<span class="label label-success pull-right">Lista</span></div>';
		}
	}
	$mercadoPagoSqlFile = $sqlDirectory . DIRECTORY_SEPARATOR . 'WEBENGINE_MERCADOPAGO_TRANSACTIONS.sql';
	$mercadoPagoSql = is_file($mercadoPagoSqlFile) && is_readable($mercadoPagoSqlFile) ? file_get_contents($mercadoPagoSqlFile) : false;
	foreach($ledgerDatabaseNames as $paymentDatabaseName) {
		$paymentDatabase = $paymentDatabaseName === $selectedInstallDatabaseName ? $mudb : new dB($_SESSION['install_sql_host'], $_SESSION['install_sql_port'], $paymentDatabaseName, $_SESSION['install_sql_user'], $_SESSION['install_sql_pass'], $_SESSION['install_sql_dsn']);
		$transactionsExist = (!$paymentDatabase->dead && is_string($mercadoPagoSql) && trim($mercadoPagoSql) !== '')
			? $paymentDatabase->query_fetch_single("SELECT * FROM sysobjects WHERE xtype = 'U' AND name = ?", array('WEBENGINE_MERCADOPAGO_TRANSACTIONS'))
			: false;
		$transactionsStatus = 'error';
		$transactionsDetail = 'No se pudo comprobar la tabla ni el archivo SQL de instalación.';
		if(!is_string($mercadoPagoSql) || trim($mercadoPagoSql) === '') {
			$transactionsDetail = 'No se encuentra install/sql/WEBENGINE_MERCADOPAGO_TRANSACTIONS.sql.';
		} elseif($paymentDatabase->dead) {
			$transactionsDetail = 'No se pudo conectar a esta base de datos.';
		} elseif($transactionsExist === false) {
			$transactionsDetail = 'SQL Server no pudo consultar la existencia de la tabla; revisa permisos y el log privado de errores SQL.';
		} elseif($transactionsExist === null) {
			if($createRequested || $recreateRequested) {
				if($paymentDatabase->query($mercadoPagoSql)) {
					$transactionsStatus = WebEngineInstallerDatabase::hasMercadoPagoTransactionsSchema($paymentDatabase) ? 'ready' : 'incompatible';
					$transactionsDetail = ($transactionsStatus === 'ready') ? '' : 'La tabla se creó, pero sus columnas o el índice único id_compra no coinciden con el esquema requerido.';
				} else {
					$transactionsDetail = 'SQL Server rechazó la creación de la tabla; revisa permisos y el log privado de errores SQL.';
				}
			} else {
				$transactionsStatus = 'missing';
				$transactionsDetail = 'La tabla todavía no existe. Pulsa «Crear tablas faltantes» para instalarla.';
			}
		} else {
			$transactionsStatus = WebEngineInstallerDatabase::hasMercadoPagoTransactionsSchema($paymentDatabase) ? 'ready' : 'incompatible';
			$transactionsDetail = ($transactionsStatus === 'ready') ? '' : 'La tabla existe, pero no cumple el esquema requerido o no tiene un índice único en id_compra. No se modificó ni eliminó la tabla; revisa duplicados antes de migrarla.';
		}
		$safePaymentDatabaseName = htmlspecialchars($paymentDatabaseName, ENT_QUOTES, 'UTF-8');
		if($transactionsStatus !== 'ready') {
			$transactionsLabelClass = ($transactionsStatus === 'missing') ? 'label-warning' : 'label-danger';
			$transactionsLabel = ($transactionsStatus === 'missing') ? 'Falta' : (($transactionsStatus === 'incompatible') ? 'Esquema incompatible' : 'Error SQL');
			echo '<div class="list-group-item">WEBENGINE_MERCADOPAGO_TRANSACTIONS ('.$safePaymentDatabaseName.')<span class="label '.$transactionsLabelClass.' pull-right">'.$transactionsLabel.'</span><div>'.htmlspecialchars($transactionsDetail, ENT_QUOTES, 'UTF-8').'</div></div>';
			if($transactionsStatus !== 'missing') $error = true;
			$allTablesReady = false;
		} else {
			echo '<div class="list-group-item">WEBENGINE_MERCADOPAGO_TRANSACTIONS ('.$safePaymentDatabaseName.')<span class="label label-success pull-right">Lista</span></div>';
		}
	}
	echo '</div>';

	if($error) echo '<div class="alert alert-danger" role="alert">Se registraron errores. Revisa el estado de las tablas antes de continuar.</div>';
	if($continueRequested) {
		if(!$allTablesReady) throw new Exception('Crea o verifica todas las tablas requeridas antes de continuar.');
		$_SESSION['install_cstep']++;
		header('Location: install.php');
		die();
	}

	echo '<a href="'.__INSTALL_URL__.'install.php" class="btn btn-default">Volver a comprobar</a> ';
	echo '<form method="post" style="display:inline-block; margin-right:8px;">';
	echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
	echo '<button type="submit" name="install_step_3_action" value="create" class="btn btn-primary">Crear tablas faltantes</button>';
	echo '</form>';
	echo '<form method="post" style="display:inline-block; margin-right:8px;">';
	echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
	$_SESSION['install_step_3_force_nonce'] = bin2hex(random_bytes(32));
	echo '<input type="hidden" name="install_step_3_force_nonce" value="'.htmlspecialchars($_SESSION['install_step_3_force_nonce'], ENT_QUOTES, 'UTF-8').'">';
	echo '<label><input type="checkbox" name="install_step_3_force_confirm" value="yes" required> Confirmo que deseo eliminar las tablas</label> ';
	echo '<button type="submit" name="install_step_3_action" value="recreate" class="btn btn-danger">Eliminar y volver a crear tablas</button>';
	echo '</form>';
	echo '<form method="post" style="display:inline-block;">';
	echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
	echo '<button type="submit" name="install_step_3_submit" value="continue" class="btn btn-success"'.($allTablesReady ? '' : ' disabled').'>Continuar</button>';
	echo '</form>';

} catch (Exception $ex) {
	echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8').'</div>';
}
?>
