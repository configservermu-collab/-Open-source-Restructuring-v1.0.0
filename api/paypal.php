<?php

if(!isset($_SERVER['REQUEST_METHOD']) || !is_string($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
	header('Allow: POST');
	http_response_code(405);
	exit;
}
$raw_post_data = file_get_contents('php://input', false, null, 0, 65537);
if(!is_string($raw_post_data) || strlen($raw_post_data) > 65536) {
	http_response_code(413);
	exit;
}
$req = 'cmd=_notify-validate&' . $raw_post_data;

define('access', 'api');

include('../includes/webengine.php');

// common class
$common = new common();

// Load PayPal Settings
loadModuleConfigs('donation.paypal');


if(!function_exists('curl_init')) { http_response_code(503); exit; }
$ch = curl_init();
if($ch === false) { http_response_code(503); exit; }

/* check if sandbox is enabled */
if(mconfig('paypal_enable_sandbox')) {
	curl_setopt($ch, CURLOPT_URL, 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr');
} else {
	curl_setopt($ch, CURLOPT_URL, 'https://ipnpb.paypal.com/cgi-bin/webscr');
}

curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_POSTFIELDS, $req);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Connection: Close', 'User-Agent: OpenSourceRestructuring/1.0'));
$res = curl_exec($ch);
$curl_error = curl_errno($ch);
$http_status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if($curl_error !== 0 || $http_status !== 200 || !is_string($res)) {
	http_response_code(503);
	exit;
}

// Parse only scalar IPN fields after PayPal's verification response is available.
$item_name = isset($_POST['item_name']) && is_string($_POST['item_name']) ? $_POST['item_name'] : '';
$item_number = isset($_POST['item_number']) && is_string($_POST['item_number']) ? trim($_POST['item_number']) : '';
$payment_status = isset($_POST['payment_status']) && is_string($_POST['payment_status']) ? $_POST['payment_status'] : '';
$payment_amount = isset($_POST['mc_gross']) && is_numeric($_POST['mc_gross']) ? (float)$_POST['mc_gross'] : 0;
$gross_payment_amount = $payment_amount;
$payment_currency = isset($_POST['mc_currency']) && is_string($_POST['mc_currency']) ? strtoupper(trim($_POST['mc_currency'])) : '';
$txn_id = isset($_POST['txn_id']) && is_string($_POST['txn_id']) ? trim($_POST['txn_id']) : '';
$parent_txn_id = isset($_POST['parent_txn_id']) && is_string($_POST['parent_txn_id']) ? trim($_POST['parent_txn_id']) : '';
$txn_type = isset($_POST['txn_type']) && is_string($_POST['txn_type']) ? $_POST['txn_type'] : '';
$receiver_email = isset($_POST['receiver_email']) && is_string($_POST['receiver_email']) ? trim($_POST['receiver_email']) : '';
$payer_email = isset($_POST['payer_email']) && is_string($_POST['payer_email']) ? trim($_POST['payer_email']) : '';
$account_id = isset($_POST['custom']) && is_string($_POST['custom']) ? trim($_POST['custom']) : '';
$tax = isset($_POST['tax']) && is_numeric($_POST['tax']) ? (float)$_POST['tax'] : 0;
if(!preg_match('/^[A-Z]{3}$/D', $payment_currency)) {
	http_response_code(400);
	exit;
}

// Frontend can send plain userid in `custom`; keep backward compatibility with encoded values.
$user_id = 0;
if(Validator::UnsignedNumber($account_id)) {
	$user_id = (int)$account_id;
} elseif(function_exists('Decode')) {
	$decoded_user_id = Decode($account_id);
	if(Validator::UnsignedNumber($decoded_user_id)) {
		$user_id = (int)$decoded_user_id;
	}
}


if(trim((string)$res) !== 'VERIFIED') {
	if(trim((string)$res) !== 'INVALID') http_response_code(503);
	exit;
}

$configuredReceiverEmail = trim((string)mconfig('paypal_email'));
$configuredPaypalCurrency = strtoupper(trim((string)mconfig('paypal_currency')));
if(!filter_var($configuredReceiverEmail, FILTER_VALIDATE_EMAIL)
	|| !filter_var($receiver_email, FILTER_VALIDATE_EMAIL)
	|| strcasecmp($receiver_email, $configuredReceiverEmail) !== 0
	|| !preg_match('/^[A-Z]{3}$/D', $configuredPaypalCurrency)
	|| $payment_currency !== $configuredPaypalCurrency) {
	http_response_code(200);
	exit;
}

if($payment_status === 'Reversed' || $payment_status === 'Refunded') {
	if(!preg_match('/^[A-Za-z0-9._-]{1,50}$/D', $parent_txn_id)) {
		http_response_code(200);
		exit;
	}
	try {
		$reversedUserId = $common->paypal_transaction_reversed_updatestatus($parent_txn_id);
		if($reversedUserId === false) {
			http_response_code(503);
			exit;
		}
		if(Validator::UnsignedNumber($reversedUserId) && $common->blockAccount($reversedUserId) !== true) {
			http_response_code(503);
			exit;
		}
	} catch(Throwable $exception) {
		http_response_code(503);
		exit;
	}
	http_response_code(200);
	exit;
}

if(!in_array($txn_type, array('web_accept', 'subscr_payment'), true) || $payment_status !== 'Completed') {
	http_response_code(200);
	exit;
}
if(!is_finite($payment_amount) || $payment_amount <= 0 || !is_finite($tax) || $tax < 0 || $tax > $payment_amount) {
	http_response_code(400);
	exit;
}
if(!preg_match('/^[A-Za-z0-9._-]{1,50}$/D', $txn_id) || $item_number === '' || strlen($item_number) > 50
	|| $payer_email === '' || strlen($payer_email) > 200 || preg_match('/[\x00-\x1F\x7F]/', $payer_email)
	|| !Validator::UnsignedNumber($user_id)) {
	http_response_code(400);
	exit;
}
if($tax > 0) $payment_amount -= $tax;
if($payment_amount <= 0 || !is_finite($payment_amount)) {
	http_response_code(400);
	exit;
}

$packId = 0;
$packCurrencyHint = 0;
if(preg_match('/^pack(\d{2})c(\d+)-[A-Za-z0-9._-]{1,32}$/D', $item_number, $matchPack)) {
	$packId = (int)$matchPack[1];
	$packCurrencyHint = (int)$matchPack[2];
	if($packId < 1 || $packId > 10) {
		http_response_code(400);
		exit;
	}
}

$addCredits = 0;
$packCurrencyId = (int)mconfig('credit_config');
$packIndexes = $packId > 0 ? array($packId) : range(1, 10);
foreach($packIndexes as $candidatePackId) {
	$configuredPriceValue = mconfig('pack_' . $candidatePackId . '_price');
	$configuredCreditsValue = mconfig('pack_' . $candidatePackId . '_credits');
	$configuredCurrencyValue = mconfig('pack_' . $candidatePackId . '_currency');
	if(!is_numeric($configuredPriceValue) || !is_numeric($configuredCreditsValue) || !is_numeric($configuredCurrencyValue)) continue;
	$configuredPrice = (float)$configuredPriceValue;
	$configuredCredits = (int)$configuredCreditsValue;
	$configuredCurrencyId = (int)$configuredCurrencyValue;
	if($configuredPrice <= 0 || $configuredCredits <= 0 || (int)round($configuredPrice * 100) !== (int)round($gross_payment_amount * 100)) continue;
	$resolvedCurrencyId = $configuredCurrencyId > 0 ? $configuredCurrencyId : ($packCurrencyHint > 0 ? $packCurrencyHint : $packCurrencyId);
	if($packCurrencyHint > 0 && $configuredCurrencyId > 0 && $packCurrencyHint !== $configuredCurrencyId) continue;
	$addCredits = $configuredCredits;
	$packCurrencyId = $resolvedCurrencyId;
	$packId = $candidatePackId;
	break;
}
if($addCredits <= 0 || $packCurrencyId < 0) {
	http_response_code(400);
	exit;
}

try {
	$accountInfo = $common->accountInformation($user_id);
	if(!is_array($accountInfo)) {
		http_response_code(400);
		exit;
	}
	$creditSystem = new CreditSystem();
	$creditSystem->setConfigId($packCurrencyId > 0 ? $packCurrencyId : (int)mconfig('credit_config'));
	$configSettings = $creditSystem->showConfigs(true);
	if(!is_array($configSettings) || !isset($configSettings['config_user_col_id'])) {
		http_response_code(503);
		exit;
	}
	switch($configSettings['config_user_col_id']) {
		case 'userid':
			if(!isset($accountInfo[_CLMN_MEMBID_])) throw new RuntimeException('Configured credit identifier is unavailable.');
			$creditSystem->setIdentifier($accountInfo[_CLMN_MEMBID_]);
			break;
		case 'username':
			if(!isset($accountInfo[_CLMN_USERNM_])) throw new RuntimeException('Configured credit identifier is unavailable.');
			$creditSystem->setIdentifier($accountInfo[_CLMN_USERNM_]);
			break;
		case 'email':
			if(!isset($accountInfo[_CLMN_EMAIL_])) throw new RuntimeException('Configured credit identifier is unavailable.');
			$creditSystem->setIdentifier($accountInfo[_CLMN_EMAIL_]);
			break;
		default:
			throw new RuntimeException('Configured credit identifier is invalid.');
	}

	$claimResult = $common->paypal_transaction_claim($txn_id, $user_id, $payment_amount, $payer_email, $item_number);
	if($claimResult === 'completed' || $claimResult === 'reversed') {
		http_response_code(200);
		exit;
	}
	if($claimResult !== true && $claimResult !== 'retry') {
		http_response_code(503);
		exit;
	}
	$_GET['page'] = 'api';
	$_GET['subpage'] = 'paypal';
	$creditResult = $creditSystem->addCreditsOnce($addCredits, 'paypal', $txn_id);
	if($creditResult !== 'credited' && $creditResult !== 'duplicate') {
		http_response_code(503);
		exit;
	}
	if(!$common->paypal_transaction_mark_completed($txn_id)) {
		http_response_code(503);
		exit;
	}
} catch(Throwable $exception) {
	http_response_code(503);
	exit;
}
http_response_code(200);
