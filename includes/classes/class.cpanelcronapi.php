<?php

/**
 * Alta idempotente del cron maestro mediante el API 2 de cPanel.
 * cPanel aún no ofrece equivalente UAPI para Cron::add_line.
 */
class WebEngineCpanelCronApi {
	const API_PORT = 2083;
	const MAX_RESPONSE_BYTES = 65536;

	public static function ensureMasterCron($host, $username, $apiToken, $command) {
		if(!function_exists('curl_init')) throw new RuntimeException('El hosting no tiene cURL habilitado para conectar con cPanel.');
		$host = self::validateHost($host);
		if(!is_string($username) || !preg_match('/^[a-z][a-z0-9]{0,15}$/D', $username)) throw new RuntimeException('El usuario de cPanel no tiene un formato válido.');
		if(!is_string($apiToken) || !preg_match('/^[A-Za-z0-9._~-]{8,512}$/D', $apiToken)) throw new RuntimeException('El token temporal de cPanel no tiene un formato válido.');
		if(!is_string($command) || $command === '' || strlen($command) > 2000 || preg_match('/[\x00-\x1f\x7f]/', $command)) throw new RuntimeException('El comando Cron no tiene un formato válido.');

		$addresses = @gethostbynamel($host);
		if(!is_array($addresses) || count($addresses) === 0) throw new RuntimeException('No se pudo resolver el host de cPanel.');
		foreach($addresses as $address) {
			if(!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
				throw new RuntimeException('El host de cPanel debe resolver a una dirección IPv4 pública.');
			}
		}

		$setupLock = self::acquireSetupLock();
		try {
			$existing = self::call($host, $addresses[0], $username, $apiToken, 'listcron');
			if(!isset($existing['data']) || !is_array($existing['data'])) throw new RuntimeException('cPanel devolvió una lista de tareas Cron no válida.');
			$data = $existing['data'];
			foreach($data as $row) {
				if(!is_array($row) || !isset($row['command']) || !is_string($row['command'])) throw new RuntimeException('cPanel devolvió una tarea Cron no válida.');
				if(hash_equals($command, $row['command'])) {
					$everyMinute = isset($row['minute'], $row['hour'], $row['day'], $row['month'], $row['weekday'])
						&& $row['minute'] === '*' && $row['hour'] === '*' && $row['day'] === '*'
						&& $row['month'] === '*' && $row['weekday'] === '*';
					if($everyMinute) return 'already_present';
					throw new RuntimeException('Ya existe ese comando Cron con otro horario. Revísalo manualmente en cPanel.');
				}
			}

			$created = self::call($host, $addresses[0], $username, $apiToken, 'add_line', array(
				'command' => $command,
				'minute' => '*',
				'hour' => '*',
				'day' => '*',
				'month' => '*',
				'weekday' => '*',
			));
			$createdRows = isset($created['data']) && is_array($created['data']) ? $created['data'] : array();
			if(!isset($createdRows[0]['status']) || (int)$createdRows[0]['status'] !== 1) throw new RuntimeException('cPanel no confirmó la creación de la tarea Cron.');
			return 'created';
		} finally {
			@flock($setupLock, LOCK_UN);
			fclose($setupLock);
		}
	}

	private static function acquireSetupLock() {
		if(!defined('__PATH_CONFIGS__') || !is_dir(__PATH_CONFIGS__) || !is_writable(__PATH_CONFIGS__)) {
			throw new RuntimeException('No está disponible el almacenamiento privado para coordinar la configuración de Cron.');
		}
		$lockPath = rtrim(__PATH_CONFIGS__, '/\\') . DIRECTORY_SEPARATOR . 'cpanel_cron_setup.lock';
		if(is_link($lockPath) || (file_exists($lockPath) && !is_file($lockPath))) {
			throw new RuntimeException('El lock privado de Cron no es un archivo regular válido.');
		}
		$handle = @fopen($lockPath, 'c');
		if(!is_resource($handle)) throw new RuntimeException('No se pudo abrir el lock privado de Cron.');
		$descriptor = @fstat($handle);
		$pathInfo = @lstat($lockPath);
		$sameFile = is_array($descriptor) && is_array($pathInfo)
			&& isset($descriptor['dev'], $descriptor['ino'], $descriptor['mode'], $descriptor['nlink'], $pathInfo['dev'], $pathInfo['ino'], $pathInfo['mode'])
			&& $descriptor['dev'] === $pathInfo['dev'] && $descriptor['ino'] === $pathInfo['ino']
			&& $descriptor['nlink'] === 1 && (($descriptor['mode'] & 0170000) === 0100000) && (($pathInfo['mode'] & 0170000) === 0100000);
		if(is_link($lockPath) || !$sameFile) {
			fclose($handle);
			throw new RuntimeException('Falló la comprobación de identidad del lock privado de Cron.');
		}
		$modeApplied = @chmod($lockPath, 0600);
		clearstatcache(true, $lockPath);
		$mode = @fileperms($lockPath);
		$privateMode = $modeApplied && (DIRECTORY_SEPARATOR === '\\' || (is_int($mode) && (($mode & 0777) === 0600)));
		if(is_link($lockPath) || !$privateMode) {
			fclose($handle);
			throw new RuntimeException('No se pudo asegurar el lock privado de Cron.');
		}
		if(!@flock($handle, LOCK_EX | LOCK_NB)) {
			fclose($handle);
			throw new RuntimeException('Otra solicitud está configurando Cron en cPanel. Inténtalo de nuevo en unos segundos.');
		}
		return $handle;
	}

	private static function validateHost($host) {
		if(!is_string($host)) throw new RuntimeException('Indica el host del servidor cPanel.');
		$host = strtolower(trim($host));
		if(strlen($host) > 253 || !preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D', $host)) {
			throw new RuntimeException('Usa el nombre DNS completo del servidor cPanel, sin protocolo, puerto ni ruta.');
		}
		if(in_array($host, array('localhost', 'localhost.localdomain'), true) || preg_match('/\.(local|internal|test|invalid|example)$/', $host)) {
			throw new RuntimeException('El host de cPanel no puede ser local ni de ejemplo.');
		}
		return $host;
	}

	private static function call($host, $address, $username, $apiToken, $function, $parameters = array()) {
		$query = array_merge(array(
			'cpanel_jsonapi_user' => $username,
			'cpanel_jsonapi_apiversion' => '2',
			'cpanel_jsonapi_module' => 'Cron',
			'cpanel_jsonapi_func' => $function,
		), $parameters);
		$url = 'https://' . $host . ':' . self::API_PORT . '/json-api/cpanel';
		$body = '';
		$curl = curl_init($url);
		if($curl === false) throw new RuntimeException('No se pudo iniciar la conexión segura con cPanel.');

		$options = array(
			CURLOPT_HTTPHEADER => array('Accept: application/json', 'Content-Type: application/x-www-form-urlencoded', 'Authorization: cpanel ' . $username . ':' . $apiToken),
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => http_build_query($query, '', '&', PHP_QUERY_RFC3986),
			CURLOPT_RETURNTRANSFER => false,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT => 15,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_MAXREDIRS => 0,
			CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
			CURLOPT_RESOLVE => array($host . ':' . self::API_PORT . ':' . $address),
			CURLOPT_WRITEFUNCTION => function($handle, $chunk) use (&$body) {
				if(strlen($body) + strlen($chunk) > self::MAX_RESPONSE_BYTES) return 0;
				$body .= $chunk;
				return strlen($chunk);
			},
		);
		if(!curl_setopt_array($curl, $options)) {
			curl_close($curl);
			throw new RuntimeException('No se pudo configurar la conexión segura con cPanel.');
		}
		$result = curl_exec($curl);
		$status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
		curl_close($curl);
		if($result === false || $status < 200 || $status >= 300) throw new RuntimeException('cPanel no respondió a la solicitud autorizada.');

		$decoded = json_decode($body, true);
		if(!is_array($decoded) || !isset($decoded['cpanelresult']) || !is_array($decoded['cpanelresult'])) throw new RuntimeException('cPanel devolvió una respuesta no válida.');
		$cpanelResult = $decoded['cpanelresult'];
		if(!isset($cpanelResult['event']['result']) || (int)$cpanelResult['event']['result'] !== 1) throw new RuntimeException('cPanel rechazó la operación Cron.');
		return $cpanelResult;
	}
}
