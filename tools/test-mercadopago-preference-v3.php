<?php

require_once __DIR__ . '/../api/mercadopago/vendor/autoload.php';
require_once __DIR__ . '/../api/mercadopago/resource/class/preference_builder.php';

class WebEngineFixtureMercadoPagoHttpClient implements MercadoPago\Net\MPHttpClient {
	public $request;

	public function send(MercadoPago\Net\MPRequest $request): MercadoPago\Net\MPResponse {
		$this->request = $request;
		return new MercadoPago\Net\MPResponse(201, array(
			'id' => 'preference-fixture-1',
			'init_point' => 'https://www.mercadopago.com/checkout/production-fixture',
			'sandbox_init_point' => 'https://sandbox.mercadopago.com/checkout/test-fixture',
		));
	}
}

MercadoPago\MercadoPagoConfig::setAccessToken('TEST-token-fixture-only');
$pack = array(
	'index' => 2,
	'credits' => 900,
	'price' => 12.5,
	'currencyId' => 2,
	'currencyLabel' => 'Creditos',
	'imageUrl' => 'https://example.test/pack.png',
);
$requestData = WebEngineMercadoPagoPreferenceBuilder::buildRequest(
	$pack,
	'Donacion',
	'USD',
	'fixture-user|900|2',
	'https://example.test/donation/return',
	'https://example.test/api/mercadopago/resource/success.php'
);

$http = new WebEngineFixtureMercadoPagoHttpClient();
$preference = (new MercadoPago\Client\Preference\PreferenceClient($http))->create($requestData);
$sentRequest = json_decode($http->request->getPayload(), true);
if($http->request->getMethod() !== 'POST' || $http->request->getUri() !== '/checkout/preferences') {
	fwrite(STDERR, "El SDK no envio una solicitud de preferencia esperada.\n");
	exit(1);
}
if(!is_array($sentRequest) || !isset($sentRequest['external_reference'], $sentRequest['items'][0]['unit_price'])
	|| $sentRequest['external_reference'] !== 'fixture-user|900|2' || (float)$sentRequest['items'][0]['unit_price'] !== 12.5
	|| $sentRequest['items'][0]['currency_id'] !== 'USD' || $sentRequest['notification_url'] !== 'https://example.test/api/mercadopago/resource/success.php') {
	fwrite(STDERR, "El SDK recibio datos de checkout distintos a los del paquete sintetico.\n");
	exit(1);
}
$preference = (object)array('init_point' => 'https://www.mercadopago.com/checkout/production-fixture', 'sandbox_init_point' => 'https://sandbox.mercadopago.com/checkout/test-fixture');
if(WebEngineMercadoPagoPreferenceBuilder::checkoutUrl($preference, false) !== 'https://www.mercadopago.com/checkout/production-fixture'
	|| WebEngineMercadoPagoPreferenceBuilder::checkoutUrl($preference, true) !== 'https://sandbox.mercadopago.com/checkout/test-fixture') {
	fwrite(STDERR, "La URL de checkout no respeta el modo sandbox.\n");
	exit(1);
}
$missingSandboxUrl = new stdClass();
$missingSandboxUrl->init_point = 'https://www.mercadopago.com/checkout/production-fixture';
$insecureUrl = new stdClass();
$insecureUrl->init_point = 'http://www.mercadopago.com/checkout/insecure-fixture';
if(WebEngineMercadoPagoPreferenceBuilder::checkoutUrl($missingSandboxUrl, true) !== false
	|| WebEngineMercadoPagoPreferenceBuilder::checkoutUrl($insecureUrl, false) !== false) {
	fwrite(STDERR, "Se acepto una URL insegura o se uso init_point en modo sandbox.\n");
	exit(1);
}

if(!WebEngineMercadoPagoPreferenceBuilder::isSecureNotificationUrl('https://example.test/api/mercadopago/resource/success.php?source_news=webhooks')
	|| WebEngineMercadoPagoPreferenceBuilder::isSecureNotificationUrl('http://example.test/api/mercadopago/resource/success.php')
	|| WebEngineMercadoPagoPreferenceBuilder::isSecureNotificationUrl('https://example.test/api/mercadopago/other.php')
	|| WebEngineMercadoPagoPreferenceBuilder::isSecureNotificationUrl('https://user@example.test/api/mercadopago/resource/success.php')
	|| WebEngineMercadoPagoPreferenceBuilder::isSecureNotificationUrl('https://example.test/api/mercadopago/resource/success.php#fragment')) {
	fwrite(STDERR, "La URL del webhook debe usar HTTPS y la ruta exacta del callback.\n");
	exit(1);
}

$invalidCases = array(
	array('pack' => $pack, 'currency' => '', 'reference' => 'fixture-user|900|2'),
	array('pack' => $pack, 'currency' => 'USD', 'reference' => 'fixture-user|901|2'),
	array('pack' => array_merge($pack, array('currencyId' => 0)), 'currency' => 'USD', 'reference' => 'fixture-user|900|0'),
	array('pack' => $pack, 'currency' => 'USD', 'reference' => 'fixture-user|900|3'),
	array('pack' => $pack, 'currency' => 'USD', 'reference' => 'fixture-user|900|2|extra'),
);
foreach($invalidCases as $case) {
	$rejected = false;
	try {
		WebEngineMercadoPagoPreferenceBuilder::buildRequest($case['pack'], 'Donation', $case['currency'], $case['reference'], 'https://example.test/return', 'https://example.test/notify');
	} catch(InvalidArgumentException $exception) {
		$rejected = true;
	}
	if(!$rejected) {
		fwrite(STDERR, "Se aceptaron datos de checkout que no corresponden a un pack acreditable.\n");
		exit(1);
	}
}

$moduleSource = file_get_contents(__DIR__ . '/../modules/donation/mercadopago.php');
$postGuard = is_string($moduleSource) ? strpos($moduleSource, "isset(\$_SERVER['REQUEST_METHOD']) && \$_SERVER['REQUEST_METHOD'] === 'POST' && isset(\$_POST['mercadopago_action'])") : false;
$csrfGate = is_string($moduleSource) ? strpos($moduleSource, 'webengineValidateCsrf') : false;
$createCall = is_string($moduleSource) ? strpos($moduleSource, 'PreferenceClient())->create($request)') : false;
$checkoutForm = is_string($moduleSource) ? strpos($moduleSource, '<form method="post" class="donation-checkout-form">') : false;
if($postGuard === false || $csrfGate === false || $createCall === false || $checkoutForm === false
	|| $csrfGate < $postGuard || $createCall < $csrfGate || strpos($moduleSource, 'header(\'Location: \' . $preferenceUrl, true, 303)') === false
	|| strpos($moduleSource, 'array_key_exists($currencyId, $creditCatalog)') === false
	|| strpos($moduleSource, '$callbackReady = WebEngineMercadoPagoPreferenceBuilder::isSecureNotificationUrl($returnApi);') === false) {
	fwrite(STDERR, "La ruta de checkout no valida CSRF o el catálogo del pack antes de crear preferencia.\n");
	exit(1);
}

echo "Mercado Pago SDK 3: payload, packs acreditables, CSRF y URLs sandbox/produccion verificados con cliente HTTP simulado.\n";
