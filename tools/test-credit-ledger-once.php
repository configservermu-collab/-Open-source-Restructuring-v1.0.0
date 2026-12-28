<?php

define('access', 'public');
define('WEBENGINE_CREDITS_LOGS', '[dbo].[WEBENGINE_CREDITS_LOGS]');

function check_value($value) {
	return $value !== null && $value !== '';
}

function lang($key, $escape = false) {
	return (string)$key;
}

require_once __DIR__ . '/../includes/classes/class.validator.php';
require_once __DIR__ . '/../includes/classes/class.credits.php';

class WebEngineCreditLedgerDatabaseFixture {
	public $duplicate = false;
	public $transaction = false;
	public $rolledBack = false;
	public $balance = 500;
	public $ledger = array();
	public $pendingCredit = 0;
	public $pendingLedger = array();
	public $logs = array();
	public $existingLedger = null;
	public $failLedgerInsert = false;
	public $failBalanceUpdate = false;
	public $debits = array();
	public $balanceIncrements = array();

	public function beginTransaction() {
		if($this->transaction) return false;
		$this->transaction = true;
		return true;
	}

	public function query($query, $parameters = array()) {
		if(strpos($query, 'UPDATE MuData SET credits = credits - :credits') === 0) {
			$this->debits[] = $parameters;
			if(!isset($parameters['credits'], $parameters['minimum_balance']) || $this->balance < (int)$parameters['minimum_balance']) return false;
			$this->balance -= (int)$parameters['credits'];
			return true;
		}
		if(strpos($query, 'UPDATE MuData SET credits = credits + :credits') === 0) {
			$this->balanceIncrements[] = $parameters;
			if(!isset($parameters['credits'])) return false;
			$this->balance += (int)$parameters['credits'];
			return true;
		}
		if(strpos($query, 'INSERT INTO [dbo].[WEBENGINE_PAYMENT_CREDIT_LEDGER]') === 0) {
			if($this->failLedgerInsert) return false;
			if($this->duplicate) {
				$exception = new PDOException('Synthetic duplicate ledger key.');
				$exception->errorInfo = array('23000', 2627, 'Synthetic duplicate ledger key.');
				throw $exception;
			}
			$this->pendingLedger[] = $parameters;
			return true;
		}
		if(strpos($query, 'UPDATE [MuData]') === 0) {
			if(!$this->transaction || !isset($parameters['credits']) || $this->failBalanceUpdate) return false;
			$this->pendingCredit += (int)$parameters['credits'];
			return true;
		}
		if(strpos($query, 'INSERT INTO [dbo].[WEBENGINE_CREDITS_LOGS]') === 0) {
			$this->logs[] = $parameters;
			return true;
		}
		return false;
	}

	public function query_fetch_single($query, $parameters = array()) {
		if(strpos($query, 'SELECT provider, transaction_id, config_id, account_identifier, credit_amount FROM [dbo].[WEBENGINE_PAYMENT_CREDIT_LEDGER]') === 0
			&& is_array($this->existingLedger)
			&& $this->existingLedger['provider'] === $parameters[0]
			&& $this->existingLedger['transaction_id'] === $parameters[1]) {
			return $this->existingLedger;
		}
		return null;
	}

	public function commit() {
		if(!$this->transaction) return false;
		$this->balance += $this->pendingCredit;
		$this->ledger = array_merge($this->ledger, $this->pendingLedger);
		$this->pendingCredit = 0;
		$this->pendingLedger = array();
		$this->transaction = false;
		return true;
	}

	public function rollBack() {
		$this->rolledBack = true;
		$this->pendingCredit = 0;
		$this->pendingLedger = array();
		$this->transaction = false;
		return true;
	}

	public function inTransaction() {
		return $this->transaction;
	}
}

class WebEngineCreditLedgerSystemFixture extends CreditSystem {
	public $fixtureCurrentCredits = 100;

	public function showConfigs($singleConfig = false) {
		return array(
			'config_title' => 'Fixture Credits',
			'config_database' => 'Me_MuOnline',
			'config_table' => 'MuData',
			'config_credits_col' => 'credits',
			'config_user_col' => 'memb___id',
			'config_user_col_id' => 'username',
			'config_checkonline' => false,
		);
	}

	public function getCredits() {
		return $this->fixtureCurrentCredits;
	}
}

function createCreditLedgerFixture($database, $identifier = 'fixture-user') {
	$system = (new ReflectionClass('WebEngineCreditLedgerSystemFixture'))->newInstanceWithoutConstructor();
	$class = new ReflectionClass('CreditSystem');
	foreach(array('_configId' => 1, '_identifier' => $identifier, 'muonline' => $database, 'memuonline' => $database) as $name => $value) {
		$property = $class->getProperty($name);
		$property->setValue($system, $value);
	}
	return $system;
}

$_GET['page'] = 'donation';
$_GET['subpage'] = 'mercadopago';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$database = new WebEngineCreditLedgerDatabaseFixture();
$system = createCreditLedgerFixture($database);
if($system->addCreditsOnce(900, 'mercadopago', 'transaction-fixture-1') !== 'credited'
	|| $database->balance !== 1400 || count($database->ledger) !== 1 || count($database->logs) !== 1
	|| $database->transaction) {
	throw new RuntimeException('La acreditación sintética no confirmó saldo, ledger y cierre transaccional.');
}

$numericIdentifierDatabase = new WebEngineCreditLedgerDatabaseFixture();
$numericIdentifierSystem = createCreditLedgerFixture($numericIdentifierDatabase, 42);
if($numericIdentifierSystem->addCreditsOnce(900, 'paypal', 'numeric-identifier-fixture') !== 'credited'
	|| $numericIdentifierDatabase->balance !== 1400 || count($numericIdentifierDatabase->ledger) !== 1
	|| $numericIdentifierDatabase->ledger[0]['account_identifier'] !== '42') {
	throw new RuntimeException('El identificador numerico nativo no se normalizo para el ledger.');
}

$numericDuplicateDatabase = new WebEngineCreditLedgerDatabaseFixture();
$numericDuplicateDatabase->duplicate = true;
$numericDuplicateDatabase->existingLedger = array(
	'provider' => 'paypal',
	'transaction_id' => 'numeric-identifier-fixture',
	'config_id' => 1,
	'account_identifier' => '42',
	'credit_amount' => 900,
);
$numericDuplicateSystem = createCreditLedgerFixture($numericDuplicateDatabase, 42);
if($numericDuplicateSystem->addCreditsOnce(900, 'paypal', 'numeric-identifier-fixture') !== 'duplicate'
	|| $numericDuplicateDatabase->balance !== 500 || count($numericDuplicateDatabase->logs) !== 0
	|| !$numericDuplicateDatabase->rolledBack) {
	throw new RuntimeException('El reintento con identificador numerico nativo no se correlaciono sin duplicar saldo.');
}

$duplicateDatabase = new WebEngineCreditLedgerDatabaseFixture();
$duplicateDatabase->duplicate = true;
$duplicateDatabase->existingLedger = array(
	'provider' => 'mercadopago',
	'transaction_id' => 'transaction-fixture-1',
	'config_id' => 1,
	'account_identifier' => 'fixture-user',
	'credit_amount' => 900,
);
$duplicateSystem = createCreditLedgerFixture($duplicateDatabase);
if($duplicateSystem->addCreditsOnce(900, 'mercadopago', 'transaction-fixture-1') !== 'duplicate'
	|| $duplicateDatabase->balance !== 500 || count($duplicateDatabase->ledger) !== 0
	|| count($duplicateDatabase->logs) !== 0 || !$duplicateDatabase->rolledBack || $duplicateDatabase->transaction) {
	throw new RuntimeException('La repetición sintética no se revirtió sin acreditar saldo.');
}

$mismatchDatabase = new WebEngineCreditLedgerDatabaseFixture();
$mismatchDatabase->duplicate = true;
$mismatchDatabase->existingLedger = array(
	'provider' => 'mercadopago',
	'transaction_id' => 'transaction-fixture-1',
	'config_id' => 2,
	'account_identifier' => 'different-user',
	'credit_amount' => 900,
);
$mismatchSystem = createCreditLedgerFixture($mismatchDatabase);
if($mismatchSystem->addCreditsOnce(900, 'mercadopago', 'transaction-fixture-1') !== false
	|| $mismatchDatabase->balance !== 500 || count($mismatchDatabase->logs) !== 0 || !$mismatchDatabase->rolledBack) {
	throw new RuntimeException('El duplicado sintético con destino incoherente no fue rechazado.');
}

$failedLedgerDatabase = new WebEngineCreditLedgerDatabaseFixture();
$failedLedgerDatabase->failLedgerInsert = true;
$failedLedgerSystem = createCreditLedgerFixture($failedLedgerDatabase);
if($failedLedgerSystem->addCreditsOnce(900, 'mercadopago', 'transaction-fixture-2') !== false
	|| $failedLedgerDatabase->balance !== 500 || count($failedLedgerDatabase->ledger) !== 0 || !$failedLedgerDatabase->rolledBack) {
	throw new RuntimeException('El fallo sintético del INSERT del ledger no revirtió la operación.');
}

$failedBalanceDatabase = new WebEngineCreditLedgerDatabaseFixture();
$failedBalanceDatabase->failBalanceUpdate = true;
$failedBalanceSystem = createCreditLedgerFixture($failedBalanceDatabase);
if($failedBalanceSystem->addCreditsOnce(900, 'mercadopago', 'transaction-fixture-3') !== false
	|| $failedBalanceDatabase->balance !== 500 || count($failedBalanceDatabase->ledger) !== 0 || !$failedBalanceDatabase->rolledBack) {
	throw new RuntimeException('El fallo sintético de actualización no revirtió el ledger.');
}

$debitDatabase = new WebEngineCreditLedgerDatabaseFixture();
$debitSystem = createCreditLedgerFixture($debitDatabase);
$debitSystem->fixtureCurrentCredits = 300;
$debitSystem->subtractCredits(200);
if($debitDatabase->balance !== 300 || count($debitDatabase->debits) !== 1
	|| $debitDatabase->debits[0]['credits'] !== 200 || $debitDatabase->debits[0]['minimum_balance'] !== 200) {
	throw new RuntimeException('El débito válido no aplicó la guarda de saldo en SQL.');
}

$staleBalanceDatabase = new WebEngineCreditLedgerDatabaseFixture();
$staleBalanceDatabase->balance = 50;
$staleBalanceSystem = createCreditLedgerFixture($staleBalanceDatabase);
$staleBalanceRejected = false;
try { $staleBalanceSystem->subtractCredits(80); } catch(Exception $exception) { $staleBalanceRejected = true; }
if(!$staleBalanceRejected || $staleBalanceDatabase->balance !== 50 || count($staleBalanceDatabase->debits) !== 1) {
	throw new RuntimeException('El saldo actual inferior al importe permitió un débito concurrente.');
}

$incrementDatabase = new WebEngineCreditLedgerDatabaseFixture();
$incrementSystem = createCreditLedgerFixture($incrementDatabase);
$incrementSystem->addCredits(75);
if($incrementDatabase->balance !== 575 || count($incrementDatabase->balanceIncrements) !== 1
	|| $incrementDatabase->balanceIncrements[0]['credits'] !== 75) {
	throw new RuntimeException('El incremento concurrente no se aplicó de forma aritmética.');
}

$creditsSource = file_get_contents(__DIR__ . '/../includes/classes/class.credits.php');
$addStart = is_string($creditsSource) ? strpos($creditsSource, 'public function addCredits(') : false;
$subtractStart = is_string($creditsSource) ? strpos($creditsSource, 'public function subtractCredits(') : false;
$addSource = $addStart !== false && $subtractStart !== false ? substr($creditsSource, $addStart, $subtractStart - $addStart) : '';
$subtractEnd = is_string($creditsSource) ? strpos($creditsSource, 'public function setConfigId(', $subtractStart === false ? 0 : $subtractStart) : false;
$subtractSource = $subtractStart !== false && $subtractEnd !== false ? substr($creditsSource, $subtractStart, $subtractEnd - $subtractStart) : '';
if(strpos($addSource, 'SET {COLUMN} = {COLUMN} + :credits') === false
	|| strpos($addSource, 'Credit account row missing.') === false
	|| strpos($subtractSource, 'AND {COLUMN} >= :minimum_balance') === false
	|| strpos($subtractSource, 'RAISERROR(N\'Insufficient or missing credit account row.\'') === false) {
	throw new RuntimeException('Los incrementos y débitos de créditos deben ser atómicos y validar la fila objetivo.');
}
$buyZenSource = file_get_contents(__DIR__ . '/../modules/usercp/buyzen.php');
$debitPosition = is_string($buyZenSource) ? strpos($buyZenSource, '$creditSystem->subtractCredits($_POST[\'credits\']);') : false;
$zenUpdatePosition = is_string($buyZenSource) ? strpos($buyZenSource, '$zenUpdated = $db->query(') : false;
if($debitPosition === false || $zenUpdatePosition === false || $debitPosition >= $zenUpdatePosition
	|| strpos($buyZenSource, '._CLMN_CHR_ZEN_." <= ?; IF @@ROWCOUNT = 0 RAISERROR(') === false
	|| strpos($buyZenSource, '$creditSystem->addCredits($_POST[\'credits\'])') === false
	|| strpos($buyZenSource, 'Verifica el personaje antes de volver a intentarlo.') === false) {
	throw new RuntimeException('BuyZen debe limitar el saldo de Zen en SQL y devolver créditos si la entrega falla.');
}

echo 'Ledger/BuyZen: idempotencia, incrementos y débitos atómicos, límite de Zen y devolución ante fallo verificados en fixture.' . PHP_EOL;
