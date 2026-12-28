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

if(isLoggedIn()) redirect();
if(!headers_sent()) {
	header('Cache-Control: no-store, private');
	header('Referrer-Policy: no-referrer');
}

echo '<div class="page-title"><span>'.lang('module_titles_txt_15', true).'</span></div>';

try {
	if(!mconfig('active')) throw new Exception(lang('error_47', true));
	$recoveryTokenForForm = isset($_POST['recovery_token']) && is_string($_POST['recovery_token']) ? $_POST['recovery_token'] : '';

	if(isset($_POST['webenginePasswordRecovery_submit'])) {
		try {
			if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'password_recovery_csrf_token')) throw new Exception('La sesión del formulario venció. Recarga la página e inténtalo otra vez.');
			$email = isset($_POST['webengineEmail_current']) && is_string($_POST['webengineEmail_current']) ? $_POST['webengineEmail_current'] : '';
			$Account = new Account();
			$Account->passwordRecoveryProcess($email, isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
		} catch (Exception $ex) {
			message('error', $ex->getMessage());
		}
	}

	if(isset($_POST['webenginePasswordReset_submit'])) {
		try {
			if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'password_recovery_csrf_token')) throw new Exception('La sesión del formulario venció. Recarga la página e inténtalo otra vez.');
			$token = isset($_POST['recovery_token']) && is_string($_POST['recovery_token']) ? $_POST['recovery_token'] : '';
			$newPassword = isset($_POST['webenginePassword_new']) && is_string($_POST['webenginePassword_new']) ? $_POST['webenginePassword_new'] : '';
			$confirmPassword = isset($_POST['webenginePassword_confirm']) && is_string($_POST['webenginePassword_confirm']) ? $_POST['webenginePassword_confirm'] : '';
			$Account = new Account();
			$Account->passwordRecoveryVerificationProcess($token, $newPassword, $confirmPassword);
		} catch (Exception $ex) {
			message('error', $ex->getMessage());
		}
	}

	$csrfToken = htmlspecialchars(webengineCsrfToken('password_recovery_csrf_token'), ENT_QUOTES, 'UTF-8');
	$keepRecoveryForm = $recoveryTokenForForm !== '' && PasswordRecoveryStore::isValid($recoveryTokenForForm);
	$requestFormDisplay = $keepRecoveryForm ? 'none' : 'block';
	$recoveryFormDisplay = $keepRecoveryForm ? 'block' : 'none';
	$recoveryTokenValue = $keepRecoveryForm ? htmlspecialchars($recoveryTokenForForm, ENT_QUOTES, 'UTF-8') : '';
	echo '<div id="password-recovery-request" class="col-xs-8 col-xs-offset-2" style="display:'.$requestFormDisplay.'; margin-top:30px;">';
		echo '<form class="form-horizontal" action="" method="post">';
			echo '<input type="hidden" name="csrf_token" value="'.$csrfToken.'">';
			echo '<div class="form-group">';
				echo '<label for="webengineEmail" class="col-sm-4 control-label">'.lang('forgotpass_txt_1', true).'</label>';
				echo '<div class="col-sm-8"><input type="email" class="form-control" id="webengineEmail" name="webengineEmail_current" autocomplete="email" required></div>';
			echo '</div>';
			echo '<div class="form-group"><div class="col-sm-offset-4 col-sm-8">';
				echo '<button type="submit" name="webenginePasswordRecovery_submit" value="submit" class="btn btn-primary">'.lang('forgotpass_txt_2', true).'</button>';
			echo '</div></div>';
		echo '</form>';
	echo '</div>';

	echo '<div id="password-recovery-reset" class="col-xs-8 col-xs-offset-2" style="display:'.$recoveryFormDisplay.'; margin-top:30px;">';
		echo '<form class="form-horizontal" action="" method="post">';
			echo '<input type="hidden" name="csrf_token" value="'.$csrfToken.'">';
			echo '<input type="hidden" id="recovery-token" name="recovery_token" value="'.$recoveryTokenValue.'">';
			echo '<div class="form-group"><label for="recovery-password" class="col-sm-4 control-label">Nueva contraseña</label><div class="col-sm-8"><input type="password" class="form-control" id="recovery-password" name="webenginePassword_new" autocomplete="new-password" required></div></div>';
			echo '<div class="form-group"><label for="recovery-password-confirm" class="col-sm-4 control-label">Confirmar contraseña</label><div class="col-sm-8"><input type="password" class="form-control" id="recovery-password-confirm" name="webenginePassword_confirm" autocomplete="new-password" required></div></div>';
			echo '<div class="form-group"><div class="col-sm-offset-4 col-sm-8"><button type="submit" name="webenginePasswordReset_submit" value="submit" class="btn btn-primary">Actualizar contraseña</button></div></div>';
		echo '</form>';
	echo '</div>';

	echo '<script>(function(){var match=/^#token=([a-f0-9]{64})$/.exec(window.location.hash);if(!match)return;var token=document.getElementById("recovery-token");var request=document.getElementById("password-recovery-request");var reset=document.getElementById("password-recovery-reset");if(!token||!request||!reset)return;token.value=match[1];request.style.display="none";reset.style.display="block";if(window.history&&window.history.replaceState)window.history.replaceState(null,document.title,window.location.pathname+window.location.search);})();</script>';
} catch (Exception $ex) {
	message('error', $ex->getMessage());
}
