<?php

class GiftCodeFixtureDatabase {
	public $code;
	public $logs = array();
	public $commits = 0;
	public $rollbacks = 0;
	public $inTransaction = false;
	public $failCharacterUpdate = false;
	public $lockSeen = false;
	private $snapshot;

	public function __construct() {
		$this->code = array(
			'Codigo' => 'TESTCODE', 'UsedActual' => 0, 'UsedMax' => 2,
			'Usuario' => '0', 'Personaje' => '0', 'TypeCode' => 2,
			'Niveles' => 1, 'Resets' => 0, 'MResets' => 0, 'pLevel' => 0,
			'Coins' => 0, 'VipDays' => 0, 'VipType' => 0, 'DarItem' => 0,
			'TypeWare' => 0, 'iGroup' => 0, 'iIndex' => 0, 'iLevel' => 0,
			'iName' => '', 'TypeCoin' => 'wcoinC'
		);
	}

	public function beginTransaction() {
		if($this->inTransaction) return false;
		$this->snapshot = array($this->code, $this->logs);
		$this->inTransaction = true;
		return true;
	}

	public function commit() {
		if(!$this->inTransaction) return false;
		$this->inTransaction = false;
		$this->commits++;
		return true;
	}

	public function rollBack() {
		if(!$this->inTransaction) return false;
		$this->code = $this->snapshot[0];
		$this->logs = $this->snapshot[1];
		$this->inTransaction = false;
		$this->rollbacks++;
		return true;
	}

	public function inTransaction() {
		return $this->inTransaction;
	}

	public function query_fetch_single($sql, $params = array()) {
		if(strpos($sql, 'WEBENGINE_GIFT_CODE WITH (UPDLOCK, HOLDLOCK)') !== false) {
			$this->lockSeen = true;
			return $this->code;
		}
		if(strpos($sql, 'WEBENGINE_GIFT_CODE_LOGS') !== false) {
			foreach($this->logs as $log) {
				if(strpos($sql, 'Usuario = ?') !== false && $log['Usuario'] === $params[1]) return $log;
				if(strpos($sql, 'Personaje = ?') !== false && $log['Personaje'] === $params[1]) return $log;
			}
		}
		return null;
	}

	public function query($sql, $params = array()) {
		if(strpos($sql, 'UPDATE WEBENGINE_GIFT_CODE SET UsedActual') === 0) {
			if($this->code['UsedActual'] >= $this->code['UsedMax']) return false;
			$this->code['UsedActual']++;
			return true;
		}
		if(strpos($sql, 'INSERT INTO WEBENGINE_GIFT_CODE_LOGS') === 0) {
			$this->logs[] = array('Codigo' => $params[0], 'Usuario' => $params[1], 'Personaje' => $params[2]);
			return true;
		}
		if(strpos($sql, 'UPDATE Character SET') === 0 && $this->failCharacterUpdate) throw new RuntimeException('Fallo sintético de recompensa.');
		return true;
	}
}

class Connection {
	public static $database;
	public static function Database($name) { return self::$database; }
}
class common { public function accountOnline($username) { return false; } }
class Character { public function AccountCharacter($username) { return array($username . 'Char'); } }
class Validator {
	public static function UsernameLength($value) { return is_string($value) && strlen($value) >= 4; }
	public static function AlphaNumeric($value) { return is_string($value) && preg_match('/^[A-Za-z0-9]+$/D', $value) === 1; }
}

function check_value($value) { return is_string($value) && $value !== ''; }
function lang($id, $escape = false) { return 'Dato no válido.'; }
function message($type, $text) { $GLOBALS['giftCodeFixtureMessages'][] = array($type, $text); }

define('_TBL_CHR_', 'Character');
define('_CLMN_CHR_NAME_', 'Name');
define('_CLMN_CHR_LVL_', 'Level');
define('_CLMN_CHR_RSTS_', 'Resets');
define('_CLMN_CHR_GRSTS_', 'MasterResets');
define('_CLMN_CHR_LVLUP_POINT_', 'LevelUpPoint');

require_once __DIR__ . '/../includes/classes/class.giftcode.php';

function runGiftCodeFixture($database, $username) {
	Connection::$database = $database;
	$giftCode = new GiftCode();
	$giftCode->GiftCode($username, $username . 'Char', 'TESTCODE');
}

$GLOBALS['giftCodeFixtureMessages'] = array();
$database = new GiftCodeFixtureDatabase();
runGiftCodeFixture($database, 'PlayerA');
if($database->code['UsedActual'] !== 1 || count($database->logs) !== 1 || $database->commits !== 1 || !$database->lockSeen) {
	throw new RuntimeException('El canje correcto no confirmó una reserva y un log bajo bloqueo.');
}

runGiftCodeFixture($database, 'PlayerA');
if($database->code['UsedActual'] !== 1 || count($database->logs) !== 1 || $database->rollbacks !== 1) {
	throw new RuntimeException('Un canje duplicado modificó el contador o duplicó el log.');
}

$rollbackDatabase = new GiftCodeFixtureDatabase();
$rollbackDatabase->failCharacterUpdate = true;
runGiftCodeFixture($rollbackDatabase, 'PlayerB');
if($rollbackDatabase->code['UsedActual'] !== 0 || count($rollbackDatabase->logs) !== 0 || $rollbackDatabase->rollbacks !== 1) {
	throw new RuntimeException('El fallo de recompensa no revirtió el contador y el log.');
}

$itemDatabase = new GiftCodeFixtureDatabase();
$itemDatabase->code['DarItem'] = 1;
$itemDatabase->code['iName'] = 'Objeto de prueba';
runGiftCodeFixture($itemDatabase, 'PlayerC');
if($itemDatabase->code['UsedActual'] !== 0 || count($itemDatabase->logs) !== 0 || $itemDatabase->rollbacks !== 1) {
	throw new RuntimeException('El canje con entrega de objeto no disponible no revirtió el contador y el log.');
}

$gremoryDatabase = new GiftCodeFixtureDatabase();
$gremoryDatabase->code['DarItem'] = 1;
$gremoryDatabase->code['TypeWare'] = 1;
$gremoryDatabase->code['iName'] = 'Objeto de prueba';
runGiftCodeFixture($gremoryDatabase, 'PlayerD');
if($gremoryDatabase->code['UsedActual'] !== 0 || count($gremoryDatabase->logs) !== 0 || $gremoryDatabase->rollbacks !== 1) {
	throw new RuntimeException('El canje con Gremory Case no disponible no revirtió el contador y el log.');
}

echo "OK: reserva serializada, canje duplicado y rollback de recompensas con Warehouse/Gremory no disponibles cubiertos.\n";
