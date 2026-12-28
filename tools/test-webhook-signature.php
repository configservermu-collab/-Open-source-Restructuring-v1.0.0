<?php

require_once __DIR__ . '/../api/mercadopago/resource/class/webhook_signature.php';

$secret = 'fixture-secret-only';
$requestId = 'req-fixture-1';
$paymentId = '123456789';
$timestamp = '1704908010';
$manifest = 'id:' . $paymentId . ';request-id:' . $requestId . ';ts:' . $timestamp . ';';
$signature = hash_hmac('sha256', $manifest, $secret);
$header = 'ts=' . $timestamp . ',v1=' . $signature;

if(!MercadoPagoWebhookSignature::verify($header, $requestId, $paymentId, $secret)) {
	fwrite(STDERR, "Firma HMAC válida rechazada.\n");
	exit(1);
}
if(MercadoPagoWebhookSignature::verify($header, 'req-other', $paymentId, $secret)) {
	fwrite(STDERR, "Se aceptó un request-id alterado.\n");
	exit(1);
}
if(MercadoPagoWebhookSignature::verify($header, $requestId, '123456788', $secret)) {
	fwrite(STDERR, "Se aceptó un ID de pago alterado.\n");
	exit(1);
}
if(MercadoPagoWebhookSignature::verify($header . ',v1=' . $signature, $requestId, $paymentId, $secret)) {
	fwrite(STDERR, "Se aceptó un campo v1 duplicado.\n");
	exit(1);
}
if(MercadoPagoWebhookSignature::verify('ts=' . $timestamp . ',v1=invalid', $requestId, $paymentId, $secret)) {
	fwrite(STDERR, "Se aceptó una firma con formato inválido.\n");
	exit(1);
}
if(MercadoPagoWebhookSignature::verify($header, $requestId, $paymentId, '')) {
	fwrite(STDERR, "Se aceptó una clave de firma vacía.\n");
	exit(1);
}

parse_str('data.id=123456789', $query);
if(!isset($query['data_id']) || $query['data_id'] !== $paymentId) {
	fwrite(STDERR, "PHP no normalizó data.id al nombre esperado por el callback.\n");
	exit(1);
}

$callbackSource = file_get_contents(__DIR__ . '/../api/mercadopago/resource/success.php');
$methodGuardPosition = is_string($callbackSource) ? strpos($callbackSource, '$requestMethod !== \'POST\'') : false;
$bodyReadPosition = is_string($callbackSource) ? strpos($callbackSource, '$rawBody = file_get_contents') : false;
$bodyReadLimitPosition = is_string($callbackSource) ? strpos($callbackSource, '0, 65537)') : false;
$bodySizeCheckPosition = is_string($callbackSource) ? strpos($callbackSource, 'strlen($rawBody) > 65536') : false;
$engineLoadPosition = is_string($callbackSource) ? strpos($callbackSource, "require_once(__DIR__ . '/class/class.php');") : false;
if($methodGuardPosition === false || $bodyReadPosition === false || $bodyReadLimitPosition === false || $bodySizeCheckPosition === false || $engineLoadPosition === false
	|| strpos($callbackSource, 'http_response_code(413);', $bodyReadPosition) === false
	|| $methodGuardPosition > $bodyReadPosition || $bodyReadPosition > $bodyReadLimitPosition || $bodyReadPosition > $bodySizeCheckPosition || $bodySizeCheckPosition > $engineLoadPosition) {
	throw new RuntimeException('El webhook debe limitarse a POST y 64 KiB antes de cargar WebEngine.');
}

$paymentIdTypePosition = is_string($callbackSource) ? strpos($callbackSource, '!is_string($paymentIdValue) && !is_int($paymentIdValue)') : false;
$paymentIdCastPosition = is_string($callbackSource) ? strpos($callbackSource, 'trim((string)$paymentIdValue)') : false;
if($paymentIdTypePosition === false || $paymentIdCastPosition === false || $paymentIdTypePosition > $paymentIdCastPosition) {
	throw new RuntimeException('El webhook debe validar el tipo del ID antes de convertirlo a texto.');
}


$signatureVerificationPosition = is_string($callbackSource) ? strpos($callbackSource, 'access_db::verifyWebhookSignature(') : false;
$queryPaymentIdPosition = is_string($callbackSource) ? strpos($callbackSource, '$queryPaymentId !== $paymentId') : false;
$remotePaymentIdPosition = is_string($callbackSource) ? strpos($callbackSource, '(string)$payment[\'id\'] !== $paymentId') : false;
$authorizationHeaderPosition = is_string($callbackSource) ? strpos($callbackSource, 'Authorization: Bearer ') : false;
$packValidationPosition = is_string($callbackSource) ? strpos($callbackSource, 'if(!$validPack)') : false;
$creditOncePosition = is_string($callbackSource) ? strpos($callbackSource, '->creditOnce(') : false;
if($signatureVerificationPosition === false || $queryPaymentIdPosition === false || $remotePaymentIdPosition === false
	|| $authorizationHeaderPosition === false || $packValidationPosition === false || $creditOncePosition === false
	|| $signatureVerificationPosition > $authorizationHeaderPosition || $packValidationPosition > $creditOncePosition) {
	throw new RuntimeException('El callback debe validar firma, IDs, autorización remota y pack antes de acreditar una sola vez.');
}
$transactionSchema = file_get_contents(__DIR__ . '/../install/sql/WEBENGINE_MERCADOPAGO_TRANSACTIONS.sql');
if(!is_string($transactionSchema) || strpos($transactionSchema, 'CREATE UNIQUE NONCLUSTERED INDEX [UQ_WEBENGINE_MERCADOPAGO_TRANSACTIONS_id_compra]') === false
	|| strpos($transactionSchema, '([id_compra])') === false) {
	throw new RuntimeException('El esquema de transacciones debe impedir IDs de pago repetidos.');
}

echo "Firma HMAC, método POST y parseo data.id: casos positivos/negativos correctos.\n";
