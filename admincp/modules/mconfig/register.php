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

echo '<h2>Registration Settings</h2>';

function saveChanges() {
	global $_POST;
	$verificationHours = isset($_POST['setting_7']) && is_string($_POST['setting_7']) ? filter_var($_POST['setting_7'], FILTER_VALIDATE_INT) : false;
	if($verificationHours === false || $verificationHours < 1) {
		message('error', 'El plazo de verificación debe ser un número entero de horas mayor que cero.');
		return;
	}
	if(!isset($_POST['setting_2']) || !is_string($_POST['setting_2']) || !in_array($_POST['setting_2'], array('0', '1'), true)) {
		message('error', 'El estado de reCAPTCHA no es válido.');
		return;
	}
	foreach($_POST as $key => $setting) {
		if($key === 'setting_4') continue;
		if(!check_value($setting)) {
			message('error','Missing data (complete all fields).');
			return;
		}
	}
	$xmlPath = __PATH_MODULE_CONFIGS__.'register.xml';
	$xml = simplexml_load_file($xmlPath);
	
	$xml->active = $_POST['setting_1'];
	$xml->register_enable_recaptcha = $_POST['setting_2'];
	$xml->register_recaptcha_site_key = isset($_POST['setting_3']) && is_string($_POST['setting_3']) ? trim($_POST['setting_3']) : '';
	if(isset($_POST['setting_4']) && !is_string($_POST['setting_4'])) {
		message('error', 'La clave privada de reCAPTCHA no es válida.');
		return;
	}
	$recaptchaSecret = isset($_POST['setting_4']) ? trim($_POST['setting_4']) : '';
	if($recaptchaSecret !== '') {
		if(!RegisterSecretStore::set($recaptchaSecret)) {
			message('error', 'No se pudo guardar la clave privada de reCAPTCHA en includes/config/. Revisa los permisos.');
			return;
		}
	} else {
		$recaptchaSecret = RegisterSecretStore::get((string)$xml->register_recaptcha_secret_key);
	}
	if($_POST['setting_2'] === '1' && $recaptchaSecret === '') {
		message('error', 'No se puede activar reCAPTCHA sin una clave privada guardada.');
		return;
	}
	$xml->register_recaptcha_secret_key = '';
	$xml->send_welcome_email = $_POST['setting_6'];
	$xml->verify_email = $_POST['setting_5'];
	$xml->verification_timelimit = $verificationHours;
	$xml->automatic_login = $_POST['setting_8'];
	
	$save = $xml->asXML($xmlPath);
	if($save) {
		message('success','Settings successfully saved.');
	} else {
		message('error','There has been an error while saving changes.');
	}
}

if(isset($_POST['submit_changes'])) {
	saveChanges();
}

loadModuleConfigs('register');
$recaptchaSecretConfigured = RegisterSecretStore::get((string)mconfig('register_recaptcha_secret_key')) !== '';
?>
<form action="" method="post">
	<input type="hidden" name="csrf_token" value="<?=htmlspecialchars(webengineCsrfToken(), ENT_QUOTES, 'UTF-8')?>"/>
	<table class="table table-striped table-bordered table-hover module_config_tables">
		<tr>
			<th>Status<br/><span>Enable/disable the registration module.</span></th>
			<td>
				<?php enabledisableCheckboxes('setting_1',mconfig('active'),'Enabled','Disabled'); ?>
			</td>
		</tr>
		<tr>
			<th>Recaptcha v2<br/><span>Enable/disable Recaptcha validation. <br/><br/> <a href="https://www.google.com/recaptcha/admin" target="_blank">https://www.google.com/recaptcha/admin</a></span></th>
			<td>
				<?php enabledisableCheckboxes('setting_2',mconfig('register_enable_recaptcha'),'Enabled','Disabled'); ?>
			</td>
		</tr>
		<tr>
			<th>Recaptcha Site Key<br/></th>
			<td>
				<input class="input-xxlarge" type="text" name="setting_3" value="<?php echo htmlspecialchars((string)mconfig('register_recaptcha_site_key'), ENT_QUOTES, 'UTF-8'); ?>"/>
			</td>
		</tr>
		<tr>
			<th>Recaptcha Secret Key<br/></th>
			<td>
				<input class="input-xxlarge" type="password" name="setting_4" value="" autocomplete="new-password" maxlength="4096"/>
				<p class="help-block"><?php echo $recaptchaSecretConfigured ? 'Hay una clave privada guardada. Déjala vacía para conservarla.' : 'Guarda aquí la clave privada nueva que generes en Google reCAPTCHA.'; ?></p>
			</td>
		</tr>
		<tr>
			<th>Email Verification<br/><span>If enabled, the user will receive an email with a verification link. The accout will not be created if the email is not verified.</span></th>
			<td>
				<?php enabledisableCheckboxes('setting_5',mconfig('verify_email'),'Enabled','Disabled'); ?>
			</td>
		</tr>
		<tr>
			<th>Send Welcome Email<br/><span>Sends a welcome email after registering a new account.</span></th>
			<td>
				<?php enabledisableCheckboxes('setting_6',mconfig('send_welcome_email'),'Enabled','Disabled'); ?>
			</td>
		</tr>
		<tr>
			<th>Verification Time Limit<br/><span>If <strong>Email Verification</strong> is Enabled. Set the amount of time the user has to verify the account. After the verification time limit passed, the user will have to repeat the registration process.</span></th>
			<td>
				<input class="input-mini" type="text" name="setting_7" value="<?php echo mconfig('verification_timelimit'); ?>"/> Hour(s)
			</td>
		</tr>
		<tr>
			<th>Automatic Log-In<br/><span>Automatic account log-in after registering. This feature only works when email verification is disabled.</span></th>
			<td>
				<?php enabledisableCheckboxes('setting_8', mconfig('automatic_login'), 'Enabled', 'Disabled'); ?>
			</td>
		</tr>
		<tr>
			<td colspan="2"><input type="submit" name="submit_changes" value="Save Changes" class="btn btn-success"/></td>
		</tr>
	</table>
</form>
