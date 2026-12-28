<?php
/**
 * GiftCode class – WebEngine CMS
 * Limpieza de deprecated properties y timezone válido (PHP 8.2+)
 */

class GiftCode {

    /** @var common */
    private $common;

    /** @var Database */
    private $dB;

    /* --------------------------------------------------------- */
    /** CONSTRUCTOR */
    public function __construct() {

        // Common helpers
        $this->common = new common();

        // Conexión a MuOnline
        $this->dB = Connection::Database('MuOnline');
    }
    /* --------------------------------------------------------- */
    /* -------------- MÉTODOS AUXILIARES / QUERIES ------------- */

    public function SetDefaultClass($Character_Class) {
        switch($Character_Class) {
            case 0:  case 1:  case 2:  case 3:  return 0;          // SM
            case 16: case 17: case 18: case 19: return 16;         // BK
            case 32: case 33: case 34: case 35: return 32;         // ELF
            case 48: case 49: case 50:         return 48;         // MG
            case 64: case 65: case 66:         return 64;         // DL
            case 80: case 81: case 82: case 83:return 80;         // SUM
            case 96: case 97: case 98:         return 96;         // RF
            default:                            return 0;
        }
    }

    public function GetStatsChar($Character_Class) {
        return $this->dB->query_fetch_single(
            "SELECT * FROM DefaultClassType WHERE Class = ?", [$Character_Class]
        );
    }

    public function GetClassChar($Character_Name) {
        return $this->dB->query_fetch_single(
            "SELECT Class FROM Character WHERE Name = ?", [$Character_Name]
        );
    }

    public function CheckCodeGift($codigo) {
        if(!check_value($codigo)) return null;
        return $this->dB->query_fetch_single(
            "SELECT * FROM WEBENGINE_GIFT_CODE WHERE Codigo = ?", [$codigo]
        );
    }

    public function CheckAccCharLOGS($Username,$Character_Name,$Codigo) {
        if(!check_value($Username) || !check_value($Character_Name) || !check_value($Codigo)) return null;
        return $this->dB->query_fetch_single(
            "SELECT * FROM WEBENGINE_GIFT_CODE_LOGS WHERE Codigo = ?", [$Codigo]
        );
    }

    public function GetLogs() {
        return $this->dB->query_fetch("SELECT * FROM WEBENGINE_GIFT_CODE_LOGS ORDER BY id DESC");
    }

    private function UserUsedCode($codigo,$Username) {
        return $this->dB->query_fetch_single(
            "SELECT * FROM WEBENGINE_GIFT_CODE_LOGS WHERE Codigo = ? AND Usuario = ?",
            [$codigo,$Username]
        );
    }

    private function CharUsedCode($codigo,$Character_Name) {
        return $this->dB->query_fetch_single(
            "SELECT * FROM WEBENGINE_GIFT_CODE_LOGS WHERE Codigo = ? AND Personaje = ?",
            [$codigo,$Character_Name]
        );
    }

    /* --------------------------------------------------------- */
    /* -------------------- LÓGICA PRINCIPAL ------------------- */

    public function Verificaciones($Username,$Character_Name,$Codigo) {
        try {
            if(!check_value($Username)   || !check_value($Character_Name) || !check_value($Codigo))                 throw new Exception("[GIFT Code] Datos incompletos.");

            if(!$this->common->accountOnline($Username)) { /* ok */ } else                                         throw new Exception("[GIFT Code] Debes estar desconectado.");
            if(!Validator::UsernameLength($Username) || !Validator::AlphaNumeric($Username))                       throw new Exception("[GIFT Code] Usuario inválido.");
            if(!Validator::AlphaNumeric($Codigo))                                                                  throw new Exception("[GIFT Code] Código inválido.");

            $Character = new Character();
            $accountCharacters = $Character->AccountCharacter($Username);
            if(!is_array($accountCharacters) || !is_string($Character_Name) || !in_array($Character_Name, $accountCharacters, true)) throw new Exception(lang('error_24', true));

            $CodeGifResult     = $this->CheckCodeGift($Codigo);
            if(!is_array($CodeGifResult) || $CodeGifResult['Codigo'] != $Codigo)                                   throw new Exception("[GIFT Code] El código no es correcto.");

            if($CodeGifResult['UsedActual'] >= $CodeGifResult['UsedMax'])                                          throw new Exception("[GIFT Code] El código ya alcanzó su límite de usos.");
            if($this->UserUsedCode($Codigo,$Username))                                                             throw new Exception("[GIFT Code] Esta cuenta ya reclamó este código.");
            if($this->CharUsedCode($Codigo,$Character_Name))                                                       throw new Exception("[GIFT Code] Este personaje ya reclamó este código.");

            if($CodeGifResult['Usuario']   != '0' && $CodeGifResult['Usuario']   != $Username)                    throw new Exception("[GIFT Code] Código asignado a otra cuenta.");
            if($CodeGifResult['Personaje'] != '0' && $CodeGifResult['Personaje'] != $Character_Name)              throw new Exception("[GIFT Code] Código asignado a otro personaje.");

            /* --- ejecutar recompensas --- */
            $this->GiftCode($Username,$Character_Name,$Codigo);

        } catch(Exception $ex) {
            message('error',$ex->getMessage());
        }
    }

    public function GiftCode($Username,$Character_Name,$Codigo) {
        $CodeGifResult = null;
        try {
            if(!is_string($Username) || !is_string($Character_Name) || !is_string($Codigo)
                || !check_value($Username) || !check_value($Character_Name) || !check_value($Codigo)) throw new Exception('Datos incompletos para canjear el código.');
            if(!Validator::UsernameLength($Username) || !Validator::AlphaNumeric($Username) || !Validator::AlphaNumeric($Codigo)) throw new Exception('Los datos del canje no son válidos.');
            if($this->common->accountOnline($Username)) throw new Exception('[GIFT Code] Debes estar desconectado.');

            $Character = new Character();
            $accountCharacters = $Character->AccountCharacter($Username);
            if(!is_array($accountCharacters) || !in_array($Character_Name, $accountCharacters, true)) throw new Exception(lang('error_24', true));
            if(!$this->dB->beginTransaction()) throw new Exception('No se pudo iniciar el canje. Inténtalo más tarde.');

            $Fecha = (new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d H:i:s');
            // El bloqueo de actualización serializa los canjes del mismo código hasta confirmar las recompensas.
            $CodeGifResult = $this->dB->query_fetch_single(
                'SELECT * FROM WEBENGINE_GIFT_CODE WITH (UPDLOCK, HOLDLOCK) WHERE Codigo = ?',
                [$Codigo]
            );
            if(!is_array($CodeGifResult) || !isset($CodeGifResult['Codigo']) || (string)$CodeGifResult['Codigo'] !== $Codigo) throw new Exception('[GIFT Code] El código no es correcto.');
            if((int)$CodeGifResult['UsedActual'] >= (int)$CodeGifResult['UsedMax']) throw new Exception('[GIFT Code] El código ya alcanzó su límite de usos.');
            if($this->UserUsedCode($Codigo,$Username)) throw new Exception('[GIFT Code] Esta cuenta ya reclamó este código.');
            if($this->CharUsedCode($Codigo,$Character_Name)) throw new Exception('[GIFT Code] Este personaje ya reclamó este código.');
            if((string)$CodeGifResult['Usuario'] !== '0' && (string)$CodeGifResult['Usuario'] !== $Username) throw new Exception('[GIFT Code] Código asignado a otra cuenta.');
            if((string)$CodeGifResult['Personaje'] !== '0' && (string)$CodeGifResult['Personaje'] !== $Character_Name) throw new Exception('[GIFT Code] Código asignado a otro personaje.');

            $reserved = $this->dB->query(
                "UPDATE WEBENGINE_GIFT_CODE SET UsedActual = UsedActual + 1 WHERE Codigo = ? AND UsedActual < UsedMax; IF @@ROWCOUNT = 0 RAISERROR(N'Gift code usage limit reached or code missing.', 16, 1);",
                [$Codigo]
            );
            if(!$reserved) throw new Exception('No se pudo reservar el uso del código.');
            $logged = $this->dB->query(
                'INSERT INTO WEBENGINE_GIFT_CODE_LOGS (Codigo,Usuario,Personaje,Fecha) VALUES (?,?,?,?)',
                [$Codigo,$Username,$Character_Name,$Fecha]
            );
            if(!$logged) throw new Exception('No se pudo registrar el canje.');

            /* --- Actualizar personaje (niveles, resets, puntos ...) --- */
            $set  = "UPDATE "._TBL_CHR_." SET ";
            if($CodeGifResult['TypeCode'] == 1) {
                $classInfo = $this->GetClassChar($Character_Name);
                if(!is_array($classInfo) || !isset($classInfo['Class'])) throw new Exception('No se pudo validar el personaje del canje.');
                $baseClass = $this->SetDefaultClass($classInfo['Class']);
                $baseStats = $this->GetStatsChar($baseClass);
                if(!is_array($baseStats)) throw new Exception('No se pudo cargar la configuración de atributos.');
                $set .= _CLMN_CHR_LVL_.'      = '.$CodeGifResult['Niveles'].', '
                      . _CLMN_CHR_RSTS_.'     = '.$CodeGifResult['Resets'].', '
                      . _CLMN_CHR_GRSTS_.'    = '.$CodeGifResult['MResets'].', '
                      . _CLMN_CHR_STAT_STR_.' = '.$baseStats['Strength'].', '
                      . _CLMN_CHR_STAT_AGI_.' = '.$baseStats['Dexterity'].', '
                      . _CLMN_CHR_STAT_VIT_.' = '.$baseStats['Vitality'].', '
                      . _CLMN_CHR_STAT_ENE_.' = '.$baseStats['Energy'].', '
                      . _CLMN_CHR_STAT_CMD_.' = '.$baseStats['Leadership'].', '
                      . _CLMN_CHR_LVLUP_POINT_.' = '.$CodeGifResult['pLevel'].' ';
            } else {
                $set .= _CLMN_CHR_LVL_.'         = '._CLMN_CHR_LVL_.'+'.$CodeGifResult['Niveles'].', '
                      . _CLMN_CHR_RSTS_.'        = '._CLMN_CHR_RSTS_.'+'.$CodeGifResult['Resets'].', '
                      . _CLMN_CHR_GRSTS_.'       = '._CLMN_CHR_GRSTS_.'+'.$CodeGifResult['MResets'].', '
                      . _CLMN_CHR_LVLUP_POINT_.' = '._CLMN_CHR_LVLUP_POINT_.'+'.$CodeGifResult['pLevel'].' ';
            }
            $set .= "WHERE "._CLMN_CHR_NAME_." = ?";
            if(!$this->dB->query($set, [$Character_Name])) throw new Exception('No se pudo actualizar el personaje.');

            /* --- Coins --- */
            if($CodeGifResult['Coins'] > 0) {
                if(!$this->dB->query(
                    "UPDATE CashShopData SET {$CodeGifResult['TypeCoin']} = {$CodeGifResult['TypeCoin']} + ? WHERE AccountID = ?",
                    [$CodeGifResult['Coins'],$Username]
                )) throw new Exception('No se pudieron acreditar las monedas del canje.');
            }

            /* --- VIP --- */
            if($CodeGifResult['VipDays'] > 0) {
                if(!$this->dB->query(
                    "UPDATE "._TBL_MI_." SET "._CLMN_VIP_TYPE_." = ?, "._CLMN_VIP_DATE_." = GETDATE() + ? WHERE "._CLMN_MS_MEMBID_." = ?",
                    [$CodeGifResult['VipType'],$CodeGifResult['VipDays'],$Username]
                )) throw new Exception('No se pudo actualizar el estado VIP.');
            }

            /* --- Items --- */
            if($CodeGifResult['DarItem'] == 1) {
                if($CodeGifResult['TypeWare'] == 1) {
                    $this->SetItemGremoryCase($Username,$Character_Name,$CodeGifResult['iGroup'],$CodeGifResult['iIndex'],$CodeGifResult['iLevel']);
                } else {
                    $this->InsertItemWarehouse(
                        $Username,
                        $CodeGifResult['iLevel'],255,0,0,0,0,0,0,0,255,255,255,255,255,
                        $CodeGifResult['iGroup'],$CodeGifResult['iIndex']
                    );
                }
            }

            if(!$this->dB->commit()) throw new Exception('No se pudo confirmar el canje.');
        } catch(Throwable $ex) {
            if($this->dB->inTransaction()) {
                try { $this->dB->rollBack(); } catch(Throwable $rollbackException) {}
            }
            message('error','No se pudo confirmar el resultado del canje. Revisa el estado antes de intentarlo de nuevo.');
            return;
        }

        /* --- Mensaje final --- */
        $vipName = ['','Bronce','Plata','Oro'][$CodeGifResult['VipType']] ?? '';
        $msg  = "<b>[GIFT Code]</b> Felicidades, has obtenido con éxito las siguientes recompensas:<br>";
        if($CodeGifResult['pLevel']||$CodeGifResult['Resets']||$CodeGifResult['MResets']) $msg .= "<b>[ Personaje ]</b><br>";
        if($CodeGifResult['pLevel']) $msg .= "- Puntos: +".number_format($CodeGifResult['pLevel'])."<br>";
        if($CodeGifResult['Niveles']) $msg .= "- Nivel: +".number_format($CodeGifResult['Niveles'])."<br>";
        if($CodeGifResult['Resets']) $msg .= "- Resets: +".number_format($CodeGifResult['Resets'])."<br>";
        if($CodeGifResult['MResets']) $msg .= "- Master Resets: +".number_format($CodeGifResult['MResets'])."<br>";
        if($CodeGifResult['VipDays']||$CodeGifResult['Coins']) $msg .= "<b>[ Cuenta ]</b><br>";
        if($CodeGifResult['VipDays']) $msg .= "- VIP ".$vipName.": ".$CodeGifResult['VipDays']." días<br>";
        if($CodeGifResult['Coins']) $msg .= "- Coins: +".number_format($CodeGifResult['Coins'])." ".$CodeGifResult['TypeCoin']."<br>";
        if($CodeGifResult['DarItem']) $msg .= "<b>[ Items ]</b><br>- ".$CodeGifResult['iName']."<br>";
        message('success',$msg);
    }
    /* --------------------------------------------------------- */
    /* --------- MÉTODOS DE ITEM / WAREHOUSE (sin cambios) ------ */

    public function SetItemGremoryCase($Username,$Character_Name,$ItemiGroup,$ItemiIndex,$ItemiLevel) {
        throw new LogicException('La entrega de objetos en Gremory Case no está disponible para esta versión.');
    }

    public function GenerarHexItem(/* … */) {
        throw new LogicException('La codificación de objetos del servidor no está disponible para esta versión.');
    }

    public function InsertItemWarehouse(/* … */) {
        throw new LogicException('La entrega de objetos en Warehouse no está disponible para esta versión.');
    }

    public function ObtainItemInfo($Item_Group,$Item_Index) {
        throw new LogicException('La consulta de dimensiones de objetos no está disponible para esta versión.');
    }

    public function SmartSearch($username,$whbin,$itemX,$itemY) {
        throw new LogicException('La búsqueda de espacio en Warehouse no está disponible para esta versión.');
    }

}
?>
