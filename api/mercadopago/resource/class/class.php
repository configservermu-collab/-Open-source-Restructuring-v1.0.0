<?php
            define('access', 'api');
            require '../../../includes/webengine.php';
            require_once(__DIR__ . '/webhook_signature.php');


  class access_db{

            public static function verifyWebhookSignature($signatureHeader, $requestId, $paymentId, $secret){
                return MercadoPagoWebhookSignature::verify($signatureHeader, $requestId, $paymentId, $secret);
            }



            public static function checkMcDbStatus(){
                try {
                    $conn = Connection::Database('MuOnline');
                    $check = $conn->query_fetch_single("SELECT OBJECT_ID(?, 'U') AS table_id", array('dbo.WEBENGINE_MERCADOPAGO_TRANSACTIONS'));
                    return is_array($check) && !empty($check['table_id']);
                } catch(Throwable $exception) {
                    return false;
                }
            }



            public static function checkDbId($id){
                $conn = Connection::Database('MuOnline');
                $check = $conn->query_fetch("SELECT id_compra FROM WEBENGINE_MERCADOPAGO_TRANSACTIONS WHERE id_compra = ?", array((string)$id));
                if(!$check){
                    return false;
                }else{
                    return true;
                }
            }


            public static function userID($userMu){
                $conn = Connection::Database('MuOnline');
                $check = $conn->query_fetch("SELECT memb_guid FROM MEMB_INFO WHERE memb___id = ?", array((string)$userMu));

                // Log para debugging

                if(!$check || empty($check)){
                    return false;
                }else{
                    return $check;
                }
            }

            public static function checkDbStatus($id_compra){
                $conn = Connection::Database('MuOnline');
                $check = $conn->query_fetch("SELECT state_compra FROM WEBENGINE_MERCADOPAGO_TRANSACTIONS WHERE id_compra = ?", array((string)$id_compra));
                if(is_array($check) && isset($check[0]['state_compra']) && $check[0]['state_compra'] === "approved"){
                    return true;
                }else{
                    return false;
                }
            }

            public static function success($userID, $Credits, $configId = null, $transactionId = null){
                if(!is_string($transactionId) || preg_match('/^[A-Za-z0-9._-]{1,100}$/D', $transactionId) !== 1) return false;
                $accessDatabase = new self();
                $result = $accessDatabase->creditOnce($userID, $Credits, $configId, 'mercadopago', $transactionId);
                return $result === 'credited' || $result === 'duplicate';
            }


            public static function registerPayDb($data){

                //REGISTRAMOS EN LA BASE DE DATOS MCPAGO LOS DATOS
                $conn = Connection::Database('MuOnline');

                $query = "INSERT into WEBENGINE_MERCADOPAGO_TRANSACTIONS (ip_payed, userID, user_mercadoPago, id_compra, userMu, Credits, descript, card,
                card_method, card_name, card_dni, card_date_create, card_date_last_update, card_mount, type_coin_payed, state_compra, detail_compra, dato_aprobado) "
                ."VALUES "
			    . "(:ip_payed, :userID, :user_mercadoPago, :id_compra, :userMu, :Credits, :descript, :card, :card_method, :card_name, :card_dni, :card_date_create,
                :card_date_last_update, :card_mount, :type_coin_payed, :state_compra, :detail_compra, :dato_aprobado)";

                $saveConfig = $conn->query($query, $data);
                return $saveConfig === true;
            }

            public function creditOnce($userID, $Credits, $configId, $provider, $transactionId){
                try {
                    if(!Validator::UnsignedNumber($userID) || !Validator::UnsignedNumber($Credits) || (int)$Credits <= 0) return false;
                    $common = new common();
                    $accountInfo = $common->accountInformation($userID);
                    if(!is_array($accountInfo)) return false;
                    $creditSystem = new CreditSystem();
                    $creditSystem->setConfigId((int)$configId > 0 ? (int)$configId : (int)mconfig('credit_config'));
                    $configSettings = $creditSystem->showConfigs(true);
                    if(!is_array($configSettings) || !isset($configSettings['config_user_col_id'])) return false;
                    switch($configSettings['config_user_col_id']) {
                        case 'userid': if(!isset($accountInfo[_CLMN_MEMBID_])) return false; $creditSystem->setIdentifier($accountInfo[_CLMN_MEMBID_]); break;
                        case 'username': if(!isset($accountInfo[_CLMN_USERNM_])) return false; $creditSystem->setIdentifier($accountInfo[_CLMN_USERNM_]); break;
                        case 'email': if(!isset($accountInfo[_CLMN_EMAIL_])) return false; $creditSystem->setIdentifier($accountInfo[_CLMN_EMAIL_]); break;
                        default: return false;
                    }
                    return $creditSystem->addCreditsOnce((int)$Credits, $provider, $transactionId);
                } catch(Throwable $exception) {
                    return false;
                }
            }

            public static function Update($id, $check_state, $check_detail_state, $check_date_approved){

                //ACTUALIZAMOS LA DB
                $conn = Connection::Database('MuOnline');

				$data = array('id' => $id, 'check_state' => $check_state, 'check_detail_state' => $check_detail_state, 'check_date_approved' => $check_date_approved);
                $query = "UPDATE WEBENGINE_MERCADOPAGO_TRANSACTIONS SET state_compra = :check_state, detail_compra = :check_detail_state,
				dato_aprobado = :check_date_approved WHERE id_compra = :id";

                return $conn->query($query, $data);

				return $saveConfig;

			}

    }

?>
