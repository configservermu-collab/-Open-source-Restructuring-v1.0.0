<?php
/**
 * WebEngine CMS
 * https://webenginecms.org/
 *
 * @version 1.2.6
 * @author Lautaro Angelico <http://lautaroangelico.com/>
 * @copyright (c) 2013-2026 Lautaro Angelico, All Rights Reserved
 * @modified-by ConfigServerMU <https://configservermu.net/>
 * @copyright (c) 2026 ConfigServerMU, All Rights Reserved
 *
 * Licensed under the MIT license
 * http://opensource.org/licenses/MIT
 */

class login {

	private $_config;

	protected $common;
	protected $me;

	function __construct() {
		global $_SESSION;

		$this->common = new common();
		$this->me = Connection::Database('Me_MuOnline');

		$loginConfigs = loadConfigurations('login');
		if(!is_array($loginConfigs)) throw new Exception(lang('error_98'));
		$this->_config = $loginConfigs;
	}

	public function validateLogin($username, $password) {

		if(!is_string($username) || !check_value($username)) throw new Exception(lang('error_4',true));
		if(!is_string($password) || !check_value($password)) throw new Exception(lang('error_4',true));
		$ipAddress = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
		if(!$this->canLogin($ipAddress)) throw new Exception(lang('error_3',true));
		if(!$this->common->userExists($username)) {
			$this->addFailedLogin($username, $ipAddress);
			message('error', lang('error_1', true));
			$failedLogins = $this->checkFailedLogins($ipAddress);
			if($failedLogins !== false) message('warning', langf('login_txt_5', array($failedLogins, mconfig('max_login_attempts'), mconfig('max_login_attempts'))));
			return false;
		}
		if($this->common->validateUser($username,$password)) {

			$userId = $this->common->retrieveUserID($username);
			if(!check_value($userId)) throw new Exception(lang('error_12',true));

			$accountData = $this->common->accountInformation($userId);
			if(!is_array($accountData)) throw new Exception(lang('error_12',true));

			# login success
			$this->removeFailedLogins($ipAddress);
			if(!session_regenerate_id(true)) throw new Exception('No se pudo asegurar la sesión. Inténtalo de nuevo.');
			$_SESSION['valid'] = true;
			$_SESSION['timeout'] = time();
			$_SESSION['userid'] = $userId;
			$_SESSION['username'] = $accountData[_CLMN_USERNM_];

			# redirect to usercp
			redirect(1,'usercp/myaccount');

		} else {
			# failed login
			$this->addFailedLogin($username, $ipAddress);
			message('error', lang('error_1',true));
			$failedLogins = $this->checkFailedLogins($ipAddress);
			if($failedLogins !== false) message('warning', langf('login_txt_5', array($failedLogins, mconfig('max_login_attempts'), mconfig('max_login_attempts'))));
		}
	}

	public function canLogin($ipaddress) {
		if(!Validator::Ip($ipaddress) || !is_object($this->me) || $this->me->dead) return false;
		$maxAttempts = isset($this->_config['max_login_attempts']) && is_numeric($this->_config['max_login_attempts']) ? (int)$this->_config['max_login_attempts'] : 0;
		if($maxAttempts < 1) return false;
		$failedLogins = $this->checkFailedLogins($ipaddress);
		if($failedLogins === false) return false;
		if($failedLogins < $maxAttempts) return true;

		$result = $this->me->query_fetch("SELECT * FROM ".WEBENGINE_FLA." WHERE ip_address = ? ORDER BY id DESC", array($ipaddress));
		if($result === false || !is_array($result) || !isset($result[0]['unlock_timestamp']) || !is_numeric($result[0]['unlock_timestamp'])) return false;
		if(time() < (int)$result[0]['unlock_timestamp']) return false;

		$this->removeFailedLogins($ipaddress);
		return true;
	}

	public function checkFailedLogins($ipaddress) {
		if(!Validator::Ip($ipaddress) || !is_object($this->me) || $this->me->dead) return false;
		$result = $this->me->query_fetch("SELECT * FROM ".WEBENGINE_FLA." WHERE ip_address = ? ORDER BY id DESC", array($ipaddress));
		if($result === false) return false;
		if(!is_array($result) || !isset($result[0])) return 0;
		if(!isset($result[0]['failed_attempts']) || !is_numeric($result[0]['failed_attempts'])) return false;
		return max(0, (int)$result[0]['failed_attempts']);
	}

	public function addFailedLogin($username, $ipaddress) {
		if(!is_string($username) || !check_value($username) || !Validator::Ip($ipaddress) || !is_object($this->me) || $this->me->dead) return false;
		if(!Validator::UsernameLength($username) || !Validator::AlphaNumeric($username)) $username = 'invalid';
		$maxAttempts = isset($this->_config['max_login_attempts']) && is_numeric($this->_config['max_login_attempts']) ? (int)$this->_config['max_login_attempts'] : 0;
		$failedTimeout = isset($this->_config['failed_login_timeout']) && is_numeric($this->_config['failed_login_timeout']) ? max(1, (int)$this->_config['failed_login_timeout']) : 1;
		if($maxAttempts < 1 || !$this->me->beginTransaction()) return false;

		try {
			$lockName = 'webengine_fla_' . hash('sha256', $ipaddress);
			$lock = $this->me->query("DECLARE @lockResult int; EXEC @lockResult = sys.sp_getapplock @Resource = ?, @LockMode = 'Exclusive', @LockOwner = 'Transaction', @LockTimeout = 5000; IF @lockResult < 0 RAISERROR('Login limiter lock unavailable.', 16, 1)", array($lockName));
			if(!$lock) {
				$this->me->rollBack();
				return false;
			}

			$result = $this->me->query_fetch("SELECT TOP 1 id, failed_attempts FROM ".WEBENGINE_FLA." WHERE ip_address = ? ORDER BY id DESC", array($ipaddress));
			if($result === false) {
				$this->me->rollBack();
				return false;
			}

			$now = time();
			if(is_array($result) && isset($result[0])) {
				if(!isset($result[0]['id'], $result[0]['failed_attempts']) || !is_numeric($result[0]['id']) || !is_numeric($result[0]['failed_attempts'])) {
					$this->me->rollBack();
					return false;
				}
				$nextAttempts = max(0, (int)$result[0]['failed_attempts']) + 1;
				if($nextAttempts >= $maxAttempts) {
					$updated = $this->me->query("UPDATE ".WEBENGINE_FLA." SET username = ?, failed_attempts = ?, unlock_timestamp = ?, timestamp = ? WHERE id = ?", array($username, $nextAttempts, $now + ($failedTimeout * 60), $now, (int)$result[0]['id']));
				} else {
					$updated = $this->me->query("UPDATE ".WEBENGINE_FLA." SET username = ?, failed_attempts = ?, timestamp = ? WHERE id = ?", array($username, $nextAttempts, $now, (int)$result[0]['id']));
				}
			} else {
				$updated = $this->me->query("INSERT INTO ".WEBENGINE_FLA." (username, ip_address, unlock_timestamp, failed_attempts, timestamp) VALUES (?, ?, ?, ?, ?)", array($username, $ipaddress, 0, 1, $now));
			}

			if(!$updated || !$this->me->commit()) {
				if($this->me->inTransaction()) $this->me->rollBack();
				return false;
			}
			return true;
		} catch(Throwable $exception) {
			if($this->me->inTransaction()) $this->me->rollBack();
			return false;
		}
	}

	public function removeFailedLogins($ipaddress) {
		if(!Validator::Ip($ipaddress)) return;
		$this->me->query("DELETE FROM ".WEBENGINE_FLA." WHERE ip_address = ?", array($ipaddress));
	}

	public function logout() {
		webengineDestroySession();
		redirect();
	}

}
