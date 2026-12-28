<?php
$requestMethod = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : '';
if($requestMethod !== 'POST') {
	http_response_code(405);
	header('Allow: POST');
	header('Cache-Control: no-store');
	exit;
}

$rawBody = file_get_contents('php://input', false, null, 0, 65537);
if(!is_string($rawBody) || strlen($rawBody) > 65536) {
	http_response_code(413);
	header('Cache-Control: no-store');
	exit;
}

require_once(__DIR__ . '/class/class.php');
loadModuleConfigs('donation.mercadopago');
header('Cache-Control: no-store');

$notification = json_decode($rawBody, true, 32);
if(!is_array($notification) || !isset($notification['action']) || !is_string($notification['action'])) {
	http_response_code(400);
	exit;
}
$action = $notification['action'];
if(!in_array($action, array('payment.created', 'payment.updated'), true)) {
	http_response_code(200);
	exit;
}

$paymentIdValue = isset($notification['data']) && is_array($notification['data']) && array_key_exists('id', $notification['data']) ? $notification['data']['id'] : null;
if(!is_string($paymentIdValue) && !is_int($paymentIdValue)) {
	http_response_code(400);
	exit;
}
$paymentId = trim((string)$paymentIdValue);
if($paymentId === '' || strlen($paymentId) > 25 || !ctype_digit($paymentId)) {
	http_response_code(400);
	exit;
}

$queryPaymentId = isset($_GET['data_id']) && is_string($_GET['data_id']) ? trim($_GET['data_id']) : '';
if($queryPaymentId === '' || strlen($queryPaymentId) > 25 || !ctype_digit($queryPaymentId) || $queryPaymentId !== $paymentId) {
	http_response_code(400);
	exit;
}

$signatureHeader = isset($_SERVER['HTTP_X_SIGNATURE']) && is_string($_SERVER['HTTP_X_SIGNATURE']) ? $_SERVER['HTTP_X_SIGNATURE'] : '';
$requestId = isset($_SERVER['HTTP_X_REQUEST_ID']) && is_string($_SERVER['HTTP_X_REQUEST_ID']) ? $_SERVER['HTTP_X_REQUEST_ID'] : '';
$webhookSecret = MercadoPagoSecretStore::get('webhook_secret', (string)mconfig('webhook_secret'));
if($webhookSecret === '') {
	http_response_code(503);
	exit;
}
if(!access_db::verifyWebhookSignature($signatureHeader, $requestId, $paymentId, $webhookSecret)) {
	http_response_code(401);
	exit;
}

$accessToken = MercadoPagoSecretStore::get('access_token', (string)mconfig('access_token'));
if($accessToken === '' || !function_exists('curl_init')) {
	http_response_code(503);
	exit;
}
$curl = curl_init('https://api.mercadopago.com/v1/payments/' . rawurlencode($paymentId));
if($curl === false) {
	http_response_code(503);
	exit;
}
curl_setopt_array($curl, array(
	CURLOPT_RETURNTRANSFER => true,
	CURLOPT_CONNECTTIMEOUT => 5,
	CURLOPT_TIMEOUT => 10,
	CURLOPT_SSL_VERIFYPEER => true,
	CURLOPT_SSL_VERIFYHOST => 2,
	CURLOPT_FOLLOWLOCATION => false,
	CURLOPT_HTTPHEADER => array(
		'Authorization: Bearer ' . $accessToken,
		'Accept: application/json',
	),
));
$paymentResponse = curl_exec($curl);
$paymentHttpStatus = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
$paymentCurlError = curl_errno($curl);
curl_close($curl);
if(!is_string($paymentResponse) || $paymentCurlError !== 0 || $paymentHttpStatus < 200 || $paymentHttpStatus >= 300) {
	http_response_code(502);
	exit;
}
$payment = json_decode($paymentResponse, true, 32);
if(!is_array($payment) || !isset($payment['id'], $payment['status'], $payment['status_detail'])
	|| (!is_string($payment['id']) && !is_int($payment['id']))
	|| (string)$payment['id'] !== $paymentId
	|| !is_string($payment['status']) || !is_string($payment['status_detail'])) {
	http_response_code(502);
	exit;
}

$externalReference = isset($payment['external_reference']) && is_string($payment['external_reference']) ? trim($payment['external_reference']) : '';
$referenceParts = explode('|', $externalReference);
if(($externalReference === '') || (count($referenceParts) !== 3 && count($referenceParts) !== 4)) {
	http_response_code(400);
	exit;
}
$accountName = trim($referenceParts[0]);
$creditsValue = isset($referenceParts[1]) ? $referenceParts[1] : '';
$creditConfigValue = isset($referenceParts[2]) ? $referenceParts[2] : '';
if($accountName === '' || strlen($accountName) > 50 || preg_match('/[|\x00-\x1F\x7F]/', $accountName)
	|| !is_string($creditsValue) || !ctype_digit($creditsValue) || (int)$creditsValue <= 0
	|| !is_string($creditConfigValue) || !ctype_digit($creditConfigValue)) {
	http_response_code(400);
	exit;
}
$credits = (int)$creditsValue;
$creditConfigId = (int)$creditConfigValue;
$requestedPackIndex = 0;
if(count($referenceParts) === 4) {
	$packIndexValue = $referenceParts[3];
	if(!is_string($packIndexValue) || !ctype_digit($packIndexValue) || (int)$packIndexValue < 1 || (int)$packIndexValue > 10) {
		http_response_code(400);
		exit;
	}
	$requestedPackIndex = (int)$packIndexValue;
}

$paidAmountValue = isset($payment['transaction_amount']) ? $payment['transaction_amount'] : null;
$paidCurrencyValue = isset($payment['currency_id']) ? $payment['currency_id'] : null;
if(!is_numeric($paidAmountValue) || !is_finite((float)$paidAmountValue) || (float)$paidAmountValue <= 0 || !is_string($paidCurrencyValue)) {
	http_response_code(400);
	exit;
}
$paidAmountCents = (int)round((float)$paidAmountValue * 100);
$paidCurrency = strtoupper(trim($paidCurrencyValue));
if($paidAmountCents <= 0 || !preg_match('/^[A-Z]{3}$/D', $paidCurrency)) {
	http_response_code(400);
	exit;
}
$configuredCurrency = strtoupper(trim((string)mconfig('mercadopago_currency')));
$currencyAliases = array(
	'PESOS ARGENTINOS' => 'ARS',
	'PESO ARGENTINO' => 'ARS',
);
if(isset($currencyAliases[$configuredCurrency])) $configuredCurrency = $currencyAliases[$configuredCurrency];
if(!preg_match('/^[A-Z]{3}$/D', $configuredCurrency) || $configuredCurrency !== $paidCurrency) {
	http_response_code(400);
	exit;
}

$validPack = false;
$matchedPackIndex = 0;
$packIndexes = $requestedPackIndex > 0 ? array($requestedPackIndex) : range(1, 10);
foreach($packIndexes as $candidatePackIndex) {
	$packPriceValue = mconfig('pack_' . $candidatePackIndex . '_price');
	$packCreditsValue = mconfig('pack_' . $candidatePackIndex . '_credits');
	$packCurrencyValue = mconfig('pack_' . $candidatePackIndex . '_currency');
	if(!is_numeric($packPriceValue) || !is_numeric($packCreditsValue) || !is_numeric($packCurrencyValue)) continue;
	$packPriceCents = (int)round((float)$packPriceValue * 100);
	$packCredits = (int)$packCreditsValue;
	$packCurrencyId = (int)$packCurrencyValue;
	if($packPriceCents > 0 && $packCredits === $credits && $packCurrencyId === $creditConfigId && $packPriceCents === $paidAmountCents) {
		$validPack = true;
		$matchedPackIndex = $candidatePackIndex;
		break;
	}
}
if(!$validPack) {
	http_response_code(400);
	exit;
}

$userLookup = access_db::userID($accountName);
$userId = null;
if(is_array($userLookup)) {
	if(isset($userLookup['memb_guid'])) {
		$userId = $userLookup['memb_guid'];
	} elseif(isset($userLookup[0]) && is_array($userLookup[0]) && isset($userLookup[0]['memb_guid'])) {
		$userId = $userLookup[0]['memb_guid'];
	}
} elseif(is_string($userLookup) || is_int($userLookup)) {
	$userId = $userLookup;
}
if(!Validator::UnsignedNumber($userId)) {
	http_response_code(400);
	exit;
}
$userId = (string)$userId;

$paymentStatus = $payment['status'];
$paymentStatusDetail = $payment['status_detail'];
$isApproved = $paymentStatus === 'approved' && $paymentStatusDetail === 'accredited';
$additionalInfo = isset($payment['additional_info']) && is_array($payment['additional_info']) ? $payment['additional_info'] : array();
$card = isset($payment['card']) && is_array($payment['card']) ? $payment['card'] : array();
$cardholder = isset($card['cardholder']) && is_array($card['cardholder']) ? $card['cardholder'] : array();
$identification = isset($cardholder['identification']) && is_array($cardholder['identification']) ? $cardholder['identification'] : array();
$safeField = static function($value, $maximumLength) {
	if(!is_scalar($value)) return '';
	$text = trim((string)$value);
	$text = preg_replace('/[\x00-\x1F\x7F]/', ' ', $text);
	return substr($text, 0, $maximumLength);
};
$buyerIp = isset($additionalInfo['ip_address']) && is_string($additionalInfo['ip_address']) && filter_var($additionalInfo['ip_address'], FILTER_VALIDATE_IP) ? $additionalInfo['ip_address'] : '';
$paymentData = array(
	'ip_payed' => $safeField($buyerIp, 50),
	'userID' => $safeField($userId, 25),
	'user_mercadoPago' => $safeField(isset($payment['statement_descriptor']) ? $payment['statement_descriptor'] : '', 50),
	'id_compra' => $paymentId,
	'userMu' => $safeField($accountName, 50),
	'Credits' => $safeField($credits, 50),
	'descript' => $safeField(isset($payment['description']) ? $payment['description'] : '', 50),
	'card' => $safeField(isset($payment['payment_method_id']) ? $payment['payment_method_id'] : '', 50),
	'card_method' => $safeField(isset($payment['payment_type_id']) ? $payment['payment_type_id'] : '', 50),
	'card_name' => $safeField(isset($cardholder['name']) ? $cardholder['name'] : '', 50),
	'card_dni' => $safeField(isset($identification['number']) ? $identification['number'] : '', 50),
	'card_date_create' => $safeField(isset($payment['date_created']) ? $payment['date_created'] : '', 50),
	'card_date_last_update' => $safeField(isset($card['date_last_updated']) ? $card['date_last_updated'] : '', 50),
	'card_mount' => $safeField($paidAmountValue, 20),
	'type_coin_payed' => $safeField($paidCurrency, 10),
	'state_compra' => $safeField($paymentStatus, 50),
	'detail_compra' => $safeField($paymentStatusDetail, 50),
	'dato_aprobado' => $safeField(isset($payment['date_approved']) ? $payment['date_approved'] : '', 50),
);
if(!access_db::checkMcDbStatus()) {
	http_response_code(503);
	exit;
}

try {
	$paymentExists = access_db::checkDbId($paymentId);
	$alreadyApproved = $paymentExists && access_db::checkDbStatus($paymentId);
	if($isApproved && !$alreadyApproved) {
		// Pending/processing is retryable: the ledger is the source of truth if the callback is repeated.
		$paymentData['state_compra'] = 'processing';
	}
	if($paymentExists) {
		if(!access_db::Update($paymentId, $paymentData['state_compra'], $paymentData['detail_compra'], $paymentData['dato_aprobado'])) {
			http_response_code(503);
			exit;
		}
	} else {
		$registered = access_db::registerPayDb($paymentData);
		if(!$registered && !access_db::checkDbId($paymentId)) {
			http_response_code(503);
			exit;
		}
	}

	if(!$isApproved) {
		http_response_code(200);
		exit;
	}
	if($alreadyApproved) {
		// Legacy approved rows may predate the credit ledger; do not risk crediting them twice.
		http_response_code(200);
		exit;
	}

	$accessDatabase = new access_db();
	$creditResult = $accessDatabase->creditOnce($userId, $credits, $creditConfigId, 'mercadopago', $paymentId);
	if($creditResult !== 'credited' && $creditResult !== 'duplicate') {
		http_response_code(503);
		exit;
	}
	if(!access_db::Update($paymentId, $paymentStatus, $paymentStatusDetail, $paymentData['dato_aprobado'])) {
		http_response_code(503);
		exit;
	}
} catch(Throwable $exception) {
	http_response_code(503);
	exit;
}

http_response_code(200);