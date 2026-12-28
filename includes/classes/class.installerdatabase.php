<?php

class WebEngineInstallerDatabase {
	public static function pdoExtensionForDriver($driver) {
		if($driver === '1') return 'pdo_dblib';
		if($driver === '2') return 'pdo_sqlsrv';
		return false;
	}

	public static function pdoDriverName($driver) {
		if($driver === '1') return 'dblib';
		if($driver === '2') return 'sqlsrv';
		return false;
	}

	public static function isDriverAvailable($driver, $loadedExtensions = null, $availableDrivers = null) {
		$extension = self::pdoExtensionForDriver($driver);
		$driverName = self::pdoDriverName($driver);
		if($extension === false || $driverName === false) return false;
		$extensionLoaded = $loadedExtensions === null
			? extension_loaded($extension)
			: (is_array($loadedExtensions) && in_array($extension, $loadedExtensions, true));
		if(!$extensionLoaded) return false;
		if($availableDrivers === null) {
			if(!class_exists('PDO')) return false;
			$availableDrivers = PDO::getAvailableDrivers();
		}
		return is_array($availableDrivers) && in_array($driverName, $availableDrivers, true);
	}

	public static function uniqueDatabaseNames($primary, $secondary = null) {
		if(!self::validDatabaseName($primary)) return false;
		$names = array($primary);
		if($secondary === null || $secondary === '') return $names;
		if(!self::validDatabaseName($secondary)) return false;
		if($secondary !== $primary) $names[] = $secondary;
		return $names;
	}

	public static function hasPaymentLedgerSchema($database) {
		if(!is_object($database) || !method_exists($database, 'query_fetch')) return false;
		$columnRows = $database->query_fetch(
			"SELECT c.name AS column_name, TYPE_NAME(c.user_type_id) AS data_type, c.max_length, c.is_nullable, c.scale, c.default_object_id FROM sys.columns AS c INNER JOIN sys.tables AS t ON t.object_id = c.object_id INNER JOIN sys.schemas AS s ON s.schema_id = t.schema_id WHERE s.name = ? AND t.name = ?",
			array('dbo', 'WEBENGINE_PAYMENT_CREDIT_LEDGER')
		);
		if(!is_array($columnRows)) return false;
		$requiredColumns = array(
			'provider' => array('varchar', 20),
			'transaction_id' => array('varchar', 100),
			'config_id' => array('int', 4),
			'account_identifier' => array('varchar', 255),
			'credit_amount' => array('int', 4),
			'created_at' => array('datetime2', 6),
		);
		$foundColumns = array();
		foreach($columnRows as $row) {
			if(!is_array($row) || !isset($row['column_name'], $row['data_type'], $row['max_length'], $row['is_nullable'], $row['scale'], $row['default_object_id'])
				|| !is_string($row['column_name']) || !is_string($row['data_type']) || !is_numeric($row['max_length']) || !is_numeric($row['is_nullable']) || !is_numeric($row['scale']) || !is_numeric($row['default_object_id'])) return false;
			$name = strtolower($row['column_name']);
			$type = strtolower($row['data_type']);
			if(!isset($requiredColumns[$name]) || isset($foundColumns[$name])) return false;
			$expected = $requiredColumns[$name];
			if($type !== $expected[0] || (int)$row['max_length'] !== $expected[1] || (int)$row['is_nullable'] !== 0) return false;
			if($name === 'created_at' && (int)$row['scale'] !== 0) return false;
			if($name === 'created_at' && (int)$row['default_object_id'] < 1) return false;
			$foundColumns[$name] = true;
		}
		if(count($foundColumns) !== count($requiredColumns)) return false;

		$indexRows = $database->query_fetch(
			"SELECT i.name AS index_name, c.name AS column_name, ic.key_ordinal FROM sys.indexes AS i INNER JOIN sys.index_columns AS ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id INNER JOIN sys.columns AS c ON c.object_id = ic.object_id AND c.column_id = ic.column_id WHERE i.object_id = OBJECT_ID('dbo.WEBENGINE_PAYMENT_CREDIT_LEDGER') AND i.is_unique = 1 AND i.is_disabled = 0 AND i.is_hypothetical = 0 AND i.has_filter = 0 AND ic.is_included_column = 0 AND ic.key_ordinal > 0 ORDER BY i.name, ic.key_ordinal"
		);
		if(!is_array($indexRows)) return false;
		$indexes = array();
		foreach($indexRows as $row) {
			if(!is_array($row) || !isset($row['index_name'], $row['column_name'], $row['key_ordinal'])
				|| !is_string($row['index_name']) || !is_string($row['column_name']) || !is_numeric($row['key_ordinal'])) return false;
			$ordinal = (int)$row['key_ordinal'];
			if($ordinal < 1 || isset($indexes[$row['index_name']][$ordinal])) return false;
			$indexes[$row['index_name']][$ordinal] = strtolower($row['column_name']);
		}
		foreach($indexes as $columns) {
			ksort($columns, SORT_NUMERIC);
			$columns = array_values($columns);
			if(count($columns) === 2 && in_array('provider', $columns, true) && in_array('transaction_id', $columns, true)) return true;
		}
		return false;
	}

	public static function hasMercadoPagoTransactionColumns($database) {
		if(!is_object($database) || !method_exists($database, 'query_fetch')) return false;
		$columnRows = $database->query_fetch(
			"SELECT c.name AS column_name, TYPE_NAME(c.user_type_id) AS data_type, c.max_length, c.is_nullable, c.is_identity FROM sys.columns AS c INNER JOIN sys.tables AS t ON t.object_id = c.object_id INNER JOIN sys.schemas AS s ON s.schema_id = t.schema_id WHERE s.name = ? AND t.name = ?",
			array('dbo', 'WEBENGINE_MERCADOPAGO_TRANSACTIONS')
		);
		if(!is_array($columnRows)) return false;
		$requiredColumns = array(
			'id' => array('int', 4, 0, true),
			'ip_payed' => array('varchar', 50, 1, false),
			'userid' => array('varchar', 25, 1, false),
			'user_mercadopago' => array('varchar', 50, 1, false),
			'id_compra' => array('varchar', 25, 0, false),
			'usermu' => array('varchar', 50, 1, false),
			'credits' => array('varchar', 50, 1, false),
			'descript' => array('varchar', 50, 1, false),
			'card' => array('varchar', 50, 1, false),
			'card_method' => array('varchar', 50, 1, false),
			'card_name' => array('varchar', 50, 1, false),
			'card_dni' => array('varchar', 50, 1, false),
			'card_date_create' => array('varchar', 50, 1, false),
			'card_date_last_update' => array('varchar', 50, 1, false),
			'card_mount' => array('varchar', 20, 1, false),
			'type_coin_payed' => array('varchar', 10, 1, false),
			'state_compra' => array('varchar', 50, 1, false),
			'detail_compra' => array('varchar', 50, 1, false),
			'dato_aprobado' => array('varchar', 50, 1, false),
		);
		$foundColumns = array();
		foreach($columnRows as $row) {
			if(!is_array($row) || !isset($row['column_name'], $row['data_type'], $row['max_length'], $row['is_nullable'], $row['is_identity'])
				|| !is_string($row['column_name']) || !is_string($row['data_type']) || !is_numeric($row['max_length']) || !is_numeric($row['is_nullable']) || !is_numeric($row['is_identity'])) return false;
			$name = strtolower($row['column_name']);
			$type = strtolower($row['data_type']);
			if(!isset($requiredColumns[$name]) || isset($foundColumns[$name])) return false;
			$expected = $requiredColumns[$name];
			if($type !== $expected[0] || (int)$row['max_length'] !== $expected[1] || (int)$row['is_nullable'] !== $expected[2] || (int)$row['is_identity'] !== ($expected[3] ? 1 : 0)) return false;
			$foundColumns[$name] = true;
		}
		return count($foundColumns) === count($requiredColumns);
	}

	public static function hasMercadoPagoTransactionsSchema($database) {
		if(!self::hasMercadoPagoTransactionColumns($database)) return false;
		$indexRows = $database->query_fetch(
			"SELECT i.name AS index_name, c.name AS column_name, ic.key_ordinal FROM sys.indexes AS i INNER JOIN sys.index_columns AS ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id INNER JOIN sys.columns AS c ON c.object_id = ic.object_id AND c.column_id = ic.column_id WHERE i.object_id = OBJECT_ID('dbo.WEBENGINE_MERCADOPAGO_TRANSACTIONS') AND i.is_unique = 1 AND i.is_disabled = 0 AND i.is_hypothetical = 0 AND i.has_filter = 0 AND ic.is_included_column = 0 AND ic.key_ordinal > 0 ORDER BY i.name, ic.key_ordinal"
		);
		if(!is_array($indexRows)) return false;
		$indexes = array();
		foreach($indexRows as $row) {
			if(!is_array($row) || !isset($row['index_name'], $row['column_name'], $row['key_ordinal'])
				|| !is_string($row['index_name']) || !is_string($row['column_name']) || !is_numeric($row['key_ordinal'])) return false;
			$ordinal = (int)$row['key_ordinal'];
			if($ordinal < 1 || isset($indexes[$row['index_name']][$ordinal])) return false;
			$indexes[$row['index_name']][$ordinal] = strtolower($row['column_name']);
		}
		$hasId = false;
		$hasPurchaseId = false;
		foreach($indexes as $columns) {
			ksort($columns, SORT_NUMERIC);
			$columns = array_values($columns);
			if(count($columns) === 1 && $columns[0] === 'id') $hasId = true;
			if(count($columns) === 1 && $columns[0] === 'id_compra') $hasPurchaseId = true;
		}
		return $hasId && $hasPurchaseId;
	}

	private static function validDatabaseName($name) {
		return is_string($name) && trim($name) !== '' && strlen($name) <= 128 && preg_match('/[;\x00-\x1f\x7f]/', $name) !== 1;
	}
}
