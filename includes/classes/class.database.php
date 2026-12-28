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

class dB {
	
	public $error;
	public $ok;
	public $dead;
	
	private $_enableErrorLogs = true;
	
	protected $db;
	
	// what are you doing around here?
	function __construct($SQLHOST, $SQLPORT, $SQLDB, $SQLUSER, $SQLPWD, $SQLDRIVER, $windowsIntegratedAuth=false) {
		try {
			$pdoUser = $SQLUSER;
			$pdoPassword = $SQLPWD;
			if($windowsIntegratedAuth === true) {
				if(DIRECTORY_SEPARATOR !== '\\' || (string)$SQLDRIVER !== '2'
					|| !function_exists('webengineIsWindowsIntegratedAuthEnabled') || !webengineIsWindowsIntegratedAuthEnabled()) {
					throw new RuntimeException('Windows Integrated Authentication is restricted to local QA on Windows with PDO_SQLSRV.');
				}
				$allowedCredentials = array('');
				if(!is_string($SQLUSER) || !is_string($SQLPWD) || !in_array($SQLUSER, $allowedCredentials, true) || !in_array($SQLPWD, $allowedCredentials, true)) {
					throw new RuntimeException('Windows Integrated Authentication cannot use SQL credentials.');
				}
				if(!is_string($SQLHOST) || $SQLHOST === '' || !is_string($SQLDB) || $SQLDB === '' || preg_match('/[;\\x00-\\x1f\\x7f]/', $SQLHOST . $SQLDB)) {
					throw new RuntimeException('The local integrated SQL Server configuration is invalid.');
				}
				$hostPipeServer = webengineSqlServerNamedPipeServer($SQLHOST);
				$portPipeServer = webengineSqlServerNamedPipeServer($SQLPORT);
				if($hostPipeServer !== false && $portPipeServer !== false) throw new RuntimeException('The local integrated SQL Server endpoint is ambiguous.');
				$usesNamedPipe = $hostPipeServer !== false || $portPipeServer !== false;
				$slash = chr(92);
				if(!$usesNamedPipe && (strncasecmp($SQLHOST, 'np:', 3) === 0 || substr($SQLHOST, 0, 2) === $slash . $slash)) {
					throw new RuntimeException('The named pipe must use a local Windows SQL Server pipe.');
				}
				if($usesNamedPipe) {
					$server = $hostPipeServer !== false ? $hostPipeServer : $portPipeServer;
					$pdo_connect = 'sqlsrv:Server=np:' . $server . ';Database=' . $SQLDB;
				} else {
					if(!is_string($SQLPORT) || !ctype_digit($SQLPORT) || (int)$SQLPORT < 1 || (int)$SQLPORT > 65535
						|| preg_match('/[;\\x00-\\x1f\\x7f]/', $SQLHOST)) {
						throw new RuntimeException('The local integrated SQL Server endpoint is invalid.');
					}
					$pdo_connect = 'sqlsrv:Server=' . $SQLHOST . ',' . (int)$SQLPORT . ';Database=' . $SQLDB;
				}
				$pdoUser = '';
				$pdoPassword = '';
			} else {
				if($windowsIntegratedAuth !== false) throw new RuntimeException('The database authentication mode is invalid.');
				if($SQLDRIVER == 2 && (!is_string($SQLUSER) || trim($SQLUSER) === '')) throw new RuntimeException('The database user configuration is required to connect to SQL Server.');
				$pdo_connect = 'dblib:host='.$SQLHOST.':'.$SQLPORT.';dbname='.$SQLDB;
				if($SQLDRIVER == 2) {
					$pdo_connect = "sqlsrv:Server=".$SQLHOST.",".$SQLPORT.";Database=".$SQLDB."";
				}
			}
			$this->db = new PDO($pdo_connect, $pdoUser, $pdoPassword);
			
			// ✅ FIX SECURITY: Solo emular prepared statements para dblib (driver 1)
			// Driver SQLSRV (driver 2) debe usar prepared statements nativos
			if($SQLDRIVER == 1) {
				// dblib en Linux a veces requiere emulated prepares
				if($this->db->getAttribute(PDO::ATTR_EMULATE_PREPARES) == false) {
					$this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
				}
			}
			// Para SQLSRV: usar prepared statements NATIVOS (mejor seguridad y performance)
			
			// Configuraciones adicionales de seguridad
			$this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
			
		} catch (Throwable $e) {
			$this->dead = true;
			$this->error = 'No se pudo establecer la conexión con la base de datos.';
		}
		
	}
	
	public function query($sql, $array='') {
		if(!is_array($array)) {
        	if($array == '') {
            	$array = array();
            } else {
        		$array = array($array);
            }
        }
		$query = $this->db->prepare($sql);
		if (!$query) {
			$this->error = $this->trow_error();
			return false;
		} else {
			if($query->execute($array)) {
				$query->closeCursor();
				return true;
			} else {
				$this->error = $this->trow_error($query);
				return false;
			}
		}
	}

	public function beginTransaction() {
		if(!$this->db || $this->db->inTransaction()) return false;
		return $this->db->beginTransaction();
	}

	public function commit() {
		if(!$this->db || !$this->db->inTransaction()) return false;
		return $this->db->commit();
	}

	public function rollBack() {
		if(!$this->db || !$this->db->inTransaction()) return false;
		return $this->db->rollBack();
	}

	public function inTransaction() {
		return $this->db && $this->db->inTransaction();
	}
	
	public function query_fetch($sql, $array='') {
		if(!is_array($array)) {
        	if($array == '') {
            	$array = array();
            } else {
        		$array = array($array);
            }
        }
		$query = $this->db->prepare($sql);
		if (!$query) {
			$this->error = $this->trow_error();
			return false;
		} else {
			if($query->execute($array)) {
				$result = $query->fetchAll(PDO::FETCH_ASSOC);
				$query->closeCursor();
				return (check_value($result)) ? $result : NULL;
			} else {
				$this->error = $this->trow_error($query);
				return false;
			}
		}
	}
	
	public function query_fetch_single($sql, $array='') {
		$result = $this->query_fetch($sql, $array);
		return (isset($result[0])) ? $result[0] : NULL;
	}
	
	private function trow_error($state='') {
		if(!check_value($state)) {
			$error = $this->db->errorInfo();
		} else {
			$error = $state->errorInfo();
		}
		$sqlState = isset($error[0]) && is_string($error[0]) && preg_match('/^[A-Z0-9]{5}$/D', $error[0]) ? $error[0] : 'unknown';
		$driverCode = isset($error[1]) && (is_int($error[1]) || (is_string($error[1]) && preg_match('/^-?[0-9]{1,10}$/D', $error[1]))) ? (string)$error[1] : 'unknown';
		$driverName = 'unknown';
		try { $driverName = (string)$this->db->getAttribute(PDO::ATTR_DRIVER_NAME); } catch(Throwable $exception) {}
		if(preg_match('/^[a-zA-Z0-9_-]{1,32}$/D', $driverName) !== 1) $driverName = 'unknown';
		$errorMessage = 'No se pudo completar la consulta a la base de datos.';
		$logLine = '['.gmdate('c').'] [SQL '.$sqlState.'] ['.$driverName.' '.$driverCode.'] Consulta fallida.' . "\r\n";
		if($this->_enableErrorLogs && defined('WEBENGINE_DATABASE_ERRORLOG')) {
			$logPath = WEBENGINE_DATABASE_ERRORLOG;
			$handle = @fopen($logPath, 'ab');
			if($handle) {
				if(function_exists('chmod') && @chmod($logPath, 0600) && flock($handle, LOCK_EX)) {
					fwrite($handle, $logLine);
					fflush($handle);
					flock($handle, LOCK_UN);
				}
				fclose($handle);
			}
		}
		return $errorMessage;
	}

}
