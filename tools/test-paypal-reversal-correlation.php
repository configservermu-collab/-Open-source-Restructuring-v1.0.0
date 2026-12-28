<?php

define('WEBENGINE_PAYPAL_TRANSACTIONS', 'WEBENGINE_PAYPAL_TRANSACTIONS');
define('_TBL_MI_', '[dbo].[MEMB_INFO]');
define('_CLMN_BLOCCODE_', 'bloc_code');
define('_CLMN_MEMBID_', 'memb___id');

function check_value($value) {
	return $value !== null && $value !== '';
}

class Validator {
	public static function UnsignedNumber($value) {
		return is_scalar($value) && preg_match('/^\d+$/D', (string)$value) === 1;
	}
}

class PayPalReversalDatabaseFixture {
	public $row;
	public $updates = array();
	public $updateResult = true;
	public $reverseLookupError = false;
	public $reverseUpdateError = false;
	public $blockAccountResult = false;

	public function query_fetch_single($sql, $params) {
		if(strpos($sql, 'SELECT user_id, payment_amount, paypal_email, order_id') === 0) {
			if(!is_array($this->row) || $this->row['transaction_id'] !== $params[0]) return null;
			return array('user_id' => $this->row['user_id'], 'payment_amount' => $this->row['payment_amount'], 'paypal_email' => $this->row['paypal_email'], 'order_id' => $this->row['order_id'], 'transaction_status' => $this->row['transaction_status']);
		}
		if(strpos($sql, 'SELECT user_id, transaction_status FROM WEBENGINE_PAYPAL_TRANSACTIONS WHERE transaction_id = ?') !== 0) return null;
		if($this->reverseLookupError) return false;
		if(!is_array($this->row) || $this->row['transaction_id'] !== $params[0]) return null;
		return array('user_id' => $this->row['user_id'], 'transaction_status' => $this->row['transaction_status']);
	}

	public function query($sql, $params) {
		$this->updates[] = array($sql, $params);
		if(strpos($sql, 'UPDATE [dbo].[MEMB_INFO] SET bloc_code = ? WHERE memb___id = ?') === 0) return $this->blockAccountResult;
		if(strpos($sql, 'INSERT INTO WEBENGINE_PAYPAL_TRANSACTIONS') === 0) {
			if(is_array($this->row) && $this->row['transaction_id'] === $params[0]) return false;
			$this->row = array('transaction_id' => $params[0], 'user_id' => $params[1], 'payment_amount' => $params[2], 'paypal_email' => $params[3], 'transaction_status' => $params[5], 'order_id' => $params[6]);
			return true;
		}
		if(strpos($sql, 'UPDATE WEBENGINE_PAYPAL_TRANSACTIONS') === 0 && $this->reverseUpdateError) return false;
		if($this->updateResult && is_array($this->row) && $this->row['transaction_id'] === $params[1] && $this->row['transaction_status'] === $params[2]) {
			$this->row['transaction_status'] = $params[0];
			return true;
		}
		return false;
	}
}

require_once __DIR__ . '/../includes/classes/class.common.php';

$database = new PayPalReversalDatabaseFixture();
$database->row = array('transaction_id' => 'original-fixture-id', 'user_id' => 42, 'transaction_status' => 1);
$common = (new ReflectionClass('common'))->newInstanceWithoutConstructor();
$property = new ReflectionProperty('common', 'memuonline');
$property->setValue($common, $database);

$userId = $common->paypal_transaction_reversed_updatestatus('original-fixture-id');
if($userId !== 42 || $database->row['transaction_status'] !== 0 || count($database->updates) !== 1) {
	fwrite(STDERR, "El reverso válido no correlacionó con el pago original registrado.\n");
	exit(1);
}

if($common->paypal_transaction_reversed_updatestatus('unrelated-fixture-id') !== null || count($database->updates) !== 1) {
	fwrite(STDERR, "Se aceptó un reverso sin pago original registrado.\n");
	exit(1);
}

if($common->paypal_transaction_reversed_updatestatus('original-fixture-id') !== 42 || count($database->updates) !== 1) {
	fwrite(STDERR, "El pago ya revertido no conservó la correlación para reintentar el bloqueo.\n");
	exit(1);
}

if($common->blockAccount(42) !== false) {
	fwrite(STDERR, "A block failure was reported as completed.\n");
	exit(1);
}
$database->blockAccountResult = true;
if($common->blockAccount(42) !== true) {
	fwrite(STDERR, "A completed account block was not reported.\n");
	exit(1);
}

$lookupErrorDatabase = new PayPalReversalDatabaseFixture();
$lookupErrorDatabase->row = array('transaction_id' => 'lookup-error-id', 'user_id' => 42, 'transaction_status' => 1);
$lookupErrorDatabase->reverseLookupError = true;
$lookupErrorCommon = (new ReflectionClass('common'))->newInstanceWithoutConstructor();
$property->setValue($lookupErrorCommon, $lookupErrorDatabase);
if($lookupErrorCommon->paypal_transaction_reversed_updatestatus('lookup-error-id') !== false || count($lookupErrorDatabase->updates) !== 0) {
	fwrite(STDERR, "El fallo SQL de lectura del reverso no se distinguio de un aviso ya procesado.\n");
	exit(1);
}

$updateErrorDatabase = new PayPalReversalDatabaseFixture();
$updateErrorDatabase->row = array('transaction_id' => 'update-error-id', 'user_id' => 42, 'transaction_status' => 1);
$updateErrorDatabase->reverseUpdateError = true;
$updateErrorCommon = (new ReflectionClass('common'))->newInstanceWithoutConstructor();
$property->setValue($updateErrorCommon, $updateErrorDatabase);
if($updateErrorCommon->paypal_transaction_reversed_updatestatus('update-error-id') !== false || $updateErrorDatabase->row['transaction_status'] !== 1 || count($updateErrorDatabase->updates) !== 1) {
	fwrite(STDERR, "El fallo SQL de actualizacion del reverso no solicito reintento.\n");
	exit(1);
}

$paypalApiSource = file_get_contents(__DIR__ . '/../api/paypal.php');
$paypalIpnSource = file_get_contents(__DIR__ . '/../includes/classes/paypal/PaypalIPN.php');
if(!is_string($paypalIpnSource) || strpos($paypalIpnSource, 'get_magic_quotes_gpc') !== false) {
	throw new RuntimeException('El cliente IPN no debe depender de magic quotes, eliminado de PHP moderno.');
}
if(!is_string($paypalApiSource) || strpos($paypalApiSource, '$reversedUserId === false') === false
	|| strpos($paypalApiSource, '$common->blockAccount($reversedUserId) !== true') === false
	|| strpos($paypalApiSource, 'http_response_code(503)') === false) {
	throw new RuntimeException('El callback PayPal no convierte errores SQL del reverso en respuestas reintentables.');
}
$postGuardPosition = strpos($paypalApiSource, 'REQUEST_METHOD');
$bodyLimitPosition = strpos($paypalApiSource, '$raw_post_data = file_get_contents');
$bodyReadLimitPosition = strpos($paypalApiSource, '0, 65537)');
$bodySizeCheckPosition = strpos($paypalApiSource, 'strlen($raw_post_data) > 65536');
$webengineBootstrapPosition = strpos($paypalApiSource, "include('../includes/webengine.php');");
$paypalRequestPosition = strpos($paypalApiSource, 'curl_init()');
if($postGuardPosition === false || $bodyLimitPosition === false || $bodyReadLimitPosition === false || $bodySizeCheckPosition === false
	|| $webengineBootstrapPosition === false || $paypalRequestPosition === false
	|| strpos($paypalApiSource, "header('Allow: POST');", $postGuardPosition) === false
	|| strpos($paypalApiSource, 'http_response_code(405);', $postGuardPosition) === false
	|| strpos($paypalApiSource, 'http_response_code(413);', $bodyLimitPosition) === false
	|| $postGuardPosition > $bodyLimitPosition || $bodyLimitPosition > $bodyReadLimitPosition || $bodyLimitPosition > $bodySizeCheckPosition
	|| $bodySizeCheckPosition > $webengineBootstrapPosition || $bodySizeCheckPosition > $paypalRequestPosition) {
	throw new RuntimeException('PayPal IPN debe limitar el método y el tamaño antes del bootstrap y de contactar a PayPal.');
}

$paymentDatabase = new PayPalReversalDatabaseFixture();
$paymentCommon = (new ReflectionClass('common'))->newInstanceWithoutConstructor();
$property->setValue($paymentCommon, $paymentDatabase);
if($paymentCommon->paypal_transaction('payment-fixture-id', 42, 12.50, 'payer@example.invalid', 'pack01c1-fixture') !== true) {
	fwrite(STDERR, "No se pudo guardar la auditoria de un pago PayPal sintetico.\n");
	exit(1);
}
$insertCount = count($paymentDatabase->updates);
if($paymentCommon->paypal_transaction('payment-fixture-id', 42, 12.50, 'payer@example.invalid', 'pack01c1-fixture') !== true || count($paymentDatabase->updates) !== $insertCount) {
	fwrite(STDERR, "El aviso PayPal repetido no se reconocio como el mismo pago registrado.\n");
	exit(1);
}
if($paymentCommon->paypal_transaction('payment-fixture-id', 77, 12.50, 'payer@example.invalid', 'pack01c1-fixture') !== false) {
	fwrite(STDERR, "Se acepto una repeticion con la cuenta alterada.\n");
	exit(1);
}

$completedClaim = $paymentCommon->paypal_transaction_claim('payment-fixture-id', 42, 12.50, 'payer@example.invalid', 'pack01c1-fixture');
if($completedClaim !== 'completed' || count($paymentDatabase->updates) !== $insertCount) {
	fwrite(STDERR, "El claim completado no se reconocio sin insertar una segunda transaccion.\\n");
	exit(1);
}
$pendingDatabase = new PayPalReversalDatabaseFixture();
$pendingDatabase->row = array('transaction_id' => 'pending-fixture-id', 'user_id' => 42, 'payment_amount' => '12.50', 'paypal_email' => 'payer@example.invalid', 'transaction_status' => 2, 'order_id' => 'pack01c1-fixture');
$pendingCommon = (new ReflectionClass('common'))->newInstanceWithoutConstructor();
$property->setValue($pendingCommon, $pendingDatabase);
if($pendingCommon->paypal_transaction_claim('pending-fixture-id', 42, 12.50, 'payer@example.invalid', 'pack01c1-fixture') !== 'retry') {
	fwrite(STDERR, "El claim pendiente no permitio reintentar el ledger.\\n");
	exit(1);
}
$reversedDatabase = new PayPalReversalDatabaseFixture();
$reversedDatabase->row = array('transaction_id' => 'reversed-fixture-id', 'user_id' => 42, 'payment_amount' => '12.50', 'paypal_email' => 'payer@example.invalid', 'transaction_status' => 0, 'order_id' => 'pack01c1-fixture');
$reversedCommon = (new ReflectionClass('common'))->newInstanceWithoutConstructor();
$property->setValue($reversedCommon, $reversedDatabase);
if($reversedCommon->paypal_transaction_claim('reversed-fixture-id', 42, 12.50, 'payer@example.invalid', 'pack01c1-fixture') !== 'reversed') {
	fwrite(STDERR, "El claim revertido no quedo bloqueado frente a otro credito.\\n");
	exit(1);
}
$claimPosition = strpos($paypalApiSource, '$common->paypal_transaction_claim(');
$ledgerPosition = strpos($paypalApiSource, '->addCreditsOnce(');
$completePosition = strpos($paypalApiSource, '$common->paypal_transaction_mark_completed(');
$reversalCorrelationPosition = strpos($paypalApiSource, '$common->paypal_transaction_reversed_updatestatus($parent_txn_id)');
$amountValidationPosition = strpos($paypalApiSource, '(int)round($configuredPrice * 100) !== (int)round($gross_payment_amount * 100)');
$reversalBranchPosition = strpos($paypalApiSource, 'if($payment_status === \'Reversed\' || $payment_status === \'Refunded\')');
$completedAmountGuardPosition = strpos($paypalApiSource, 'if(!is_finite($payment_amount) || $payment_amount <= 0');
$reversalFixture = array('payment_status' => 'Reversed', 'mc_gross' => '0.00', 'mc_currency' => 'USD', 'parent_txn_id' => 'original-fixture-id');
$currencyValidationPosition = strpos($paypalApiSource, '$payment_currency !== $configuredPaypalCurrency');
if($claimPosition === false || $ledgerPosition === false || $completePosition === false || $reversalCorrelationPosition === false
	|| $amountValidationPosition === false || $currencyValidationPosition === false
	|| $reversalBranchPosition === false || $completedAmountGuardPosition === false || $reversalBranchPosition > $completedAmountGuardPosition
	|| $reversalFixture['payment_status'] !== 'Reversed' || (float)$reversalFixture['mc_gross'] > 0 || $reversalFixture['parent_txn_id'] === ''
	|| $claimPosition > $ledgerPosition || $ledgerPosition > $completePosition
	|| strpos($paypalApiSource, 'parent_txn_id') === false || strpos($paypalApiSource, 'paypal_debug.log') !== false) {
	throw new RuntimeException('PayPal debe validar la compra, acreditar por ledger y completar su claim sin registrar datos sensibles.');
}
echo "Correlacion de pagos/reembolsos PayPal: registro, duplicados, cuenta alterada y reversion idempotente cubiertos.\n";
