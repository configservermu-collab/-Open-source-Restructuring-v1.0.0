<?php

/** Generación y vencimiento de tokens de verificación de correo. */
class RegistrationVerification {
	public static function createToken() {
		return bin2hex(random_bytes(24));
	}

	public static function matches($storedToken, $providedToken) {
		return is_string($storedToken) && $storedToken !== '' && is_string($providedToken)
			&& hash_equals($storedToken, $providedToken);
	}

	public static function expiresAt($registrationDate, $timeLimitHours, $now = null) {
		if((!is_string($registrationDate) && !is_int($registrationDate))
			|| (!is_string($timeLimitHours) && !is_int($timeLimitHours))) return false;

		$createdAt = filter_var((string)$registrationDate, FILTER_VALIDATE_INT);
		$hours = filter_var((string)$timeLimitHours, FILTER_VALIDATE_INT);
		if($createdAt === false || $createdAt <= 0 || $hours === false || $hours <= 0) return false;
		if($now === null) $now = time();
		if(!is_int($now) || $now <= 0 || $createdAt > $now) return false;
		if($hours > intdiv(PHP_INT_MAX, 3600)) return false;

		$duration = $hours * 3600;
		if($createdAt > PHP_INT_MAX - $duration) return false;
		return $createdAt + $duration;
	}

	public static function isActive($expiresAt, $now = null) {
		if(!is_int($expiresAt) || $expiresAt <= 0) return false;
		if($now === null) $now = time();
		if(!is_int($now) || $now <= 0) return false;
		return $expiresAt > $now;
	}
}
