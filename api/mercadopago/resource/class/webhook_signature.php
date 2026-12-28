<?php

class MercadoPagoWebhookSignature {
	public static function verify($signatureHeader, $requestId, $paymentId, $secret) {
		if(!is_string($signatureHeader) || !is_string($requestId) || !preg_match('/^[A-Za-z0-9._-]{1,200}$/D', $requestId)
			|| !is_string($paymentId) || !ctype_digit($paymentId) || !is_string($secret) || $secret === '') return false;
		$signatureParts = array();
		foreach(explode(',', $signatureHeader) as $signaturePart) {
			$pair = explode('=', trim($signaturePart), 2);
			if(count($pair) !== 2 || !in_array($pair[0], array('ts', 'v1'), true)) continue;
			if(isset($signatureParts[$pair[0]])) return false;
			$signatureParts[$pair[0]] = $pair[1];
		}
		if(empty($signatureParts['ts']) || !ctype_digit($signatureParts['ts']) || empty($signatureParts['v1']) || !preg_match('/^[a-f0-9]{64}$/iD', $signatureParts['v1'])) return false;
		$manifest = 'id:' . strtolower($paymentId) . ';request-id:' . $requestId . ';ts:' . $signatureParts['ts'] . ';';
		$expectedSignature = hash_hmac('sha256', $manifest, $secret);
		return hash_equals(strtolower($expectedSignature), strtolower($signatureParts['v1']));
	}
}
