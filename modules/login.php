<?php
/**
 * WebEngine CMS
 * https://webenginecms.org/
 *
 * @version 1.2.5
 * @author Lautaro Angelico <http://lautaroangelico.com/>
 * @copyright (c) 2013-2026 Lautaro Angelico, All Rights Reserved
 * @modified-by ConfigServerMU <https://configservermu.net/>
 * @copyright (c) 2026 ConfigServerMU, All Rights Reserved
 *
 * Licensed under the MIT license
 * http://opensource.org/licenses/MIT
 */

if(isLoggedIn()) redirect();

echo '<div class="page-title"><span>'.lang('module_titles_txt_2',true).'</span></div>';

try {

	if(!mconfig('active')) throw new Exception(lang('error_47',true));

	// Login Process
if(isset($_POST['webengineLogin_submit'])) {
	try {
		if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'public_auth_csrf_token')) throw new Exception('La sesión del formulario venció. Recarga la página e inténtalo otra vez.');
		$userLogin = new login();
$userLogin->validateLogin($_POST['webengineLogin_user'],$_POST['webengineLogin_pwd']);

// Redirección tras login exitoso
header('Location: ' . __BASE_URL__ . 'usercp/myaccount');
exit;


	} catch (Exception $ex) {
		message('error', $ex->getMessage());
	}
}


	echo '<div class="col-xs-8 col-xs-offset-2" style="margin-top:30px;">';
		echo '<form class="form-horizontal" action="" method="post">';
			echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('public_auth_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
			echo '<div class="form-group">';
				echo '<label for="webengineLogin1" class="col-sm-4 control-label">'.lang('login_txt_1',true).'</label>';
				echo '<div class="col-sm-8">';
					echo '<input type="text" class="form-control" id="webengineLogin1" name="webengineLogin_user" required>';
				echo '</div>';
			echo '</div>';
			echo '<div class="form-group">';
				echo '<label for="webengineLogin2" class="col-sm-4 control-label">'.lang('login_txt_2',true).'</label>';
				echo '<div class="col-sm-8">';
					echo '<input type="password" class="form-control" id="webengineLogin2" name="webengineLogin_pwd" required>';
					echo '<span id="helpBlock" class="help-block"><a href="'.__BASE_URL__.'forgotpassword/">'.lang('login_txt_4',true).'</a></span>';
				echo '</div>';
			echo '</div>';
			echo '<div class="form-group">';
				echo '<div class="col-sm-offset-4 col-sm-8">';
					echo '<button type="submit" name="webengineLogin_submit" value="submit" class="btn btn-primary">'.lang('login_txt_3',true).'</button>';
				echo '</div>';
			echo '</div>';
		echo '</form>';
	echo '</div>';

} catch(Exception $ex) {
	message('error', $ex->getMessage());
}
