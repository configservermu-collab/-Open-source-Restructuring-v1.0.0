<?php

class WebEngineMercadoPagoPreferenceBuilder {
	public static function isSecureNotificationUrl($notificationUrl) {
		if(!is_string($notificationUrl) || $notificationUrl === '' || strlen($notificationUrl) > 2048 || trim($notificationUrl) !== $notificationUrl
			|| filter_var($notificationUrl, FILTER_VALIDATE_URL) === false) return false;
		try {
			$parts = parse_url($notificationUrl);
		} catch(Throwable $exception) {
			return false;
		}
		if(!is_array($parts) || !isset($parts['scheme'], $parts['host'], $parts['path']) || strtolower($parts['scheme']) !== 'https'
			|| isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) return false;
		return preg_match('~(?:^|/)api/mercadopago/resource/success\.php$~D', $parts['path']) === 1;
	}

	public static function buildRequest(array $pack, $title, $currencyCode, $externalReference, $successUrl, $notificationUrl) {
		foreach(array('index', 'credits', 'price', 'currencyId', 'currencyLabel', 'imageUrl') as $key) {
			if(!array_key_exists($key, $pack)) throw new InvalidArgumentException('Mercado Pago pack is incomplete.');
		}
		$packIndex = filter_var($pack['index'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 10)));
		$credits = filter_var($pack['credits'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
		$currencyId = filter_var($pack['currencyId'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
		$price = is_numeric($pack['price']) ? (float)$pack['price'] : 0;
		$referenceParts = is_string($externalReference) ? explode('|', $externalReference) : array();
		$referenceCredits = isset($referenceParts[1]) ? filter_var($referenceParts[1], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;
		$referenceCurrencyId = isset($referenceParts[2]) ? filter_var($referenceParts[2], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;
		if($packIndex === false || $credits === false || $currencyId === false
			|| !is_numeric($pack['price']) || !is_finite($price) || $price <= 0
			|| !is_string($currencyCode) || preg_match('/^[A-Z]{3}$/D', $currencyCode) !== 1
			|| !is_string($externalReference) || $externalReference === ''
			|| count($referenceParts) !== 3 || trim($referenceParts[0]) === '' || strlen($referenceParts[0]) > 50
			|| $referenceCredits !== $credits || $referenceCurrencyId !== $currencyId
			|| !is_string($successUrl) || !self::isSecureNotificationUrl($notificationUrl)) {
			throw new InvalidArgumentException('Mercado Pago pack data is invalid.');
		}

		$item = array(
			'id' => 'pack' . $packIndex,
			'title' => (string)$title . ' - ' . $credits . ' ' . (string)$pack['currencyLabel'],
			'description' => (string)$title . ' - ' . $credits . ' ' . (string)$pack['currencyLabel'],
			'category_id' => 'home',
			'quantity' => 1,
			'unit_price' => $price,
		);
		$item['currency_id'] = $currencyCode;
		if(is_string($pack['imageUrl']) && $pack['imageUrl'] !== '') $item['picture_url'] = $pack['imageUrl'];

		return array(
			'items' => array($item),
			'external_reference' => $externalReference,
			'back_urls' => array('success' => $successUrl, 'failure' => $successUrl, 'pending' => $successUrl),
			'auto_return' => 'approved',
			'notification_url' => $notificationUrl,
		);
	}

	public static function checkoutUrl($preference, $sandbox) {
		if(!is_object($preference)) return false;
		$field = $sandbox ? 'sandbox_init_point' : 'init_point';
		if(!isset($preference->$field) || !is_string($preference->$field)) return false;
		$url = trim($preference->$field);
		$parts = parse_url($url);
		if($url === '' || !is_array($parts) || !isset($parts['scheme'], $parts['host']) || strtolower($parts['scheme']) !== 'https') return false;
		return $url;
	}
}
