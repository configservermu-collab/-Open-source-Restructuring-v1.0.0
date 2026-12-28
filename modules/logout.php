<?php
/**
 * WebEngine
 * http://muengine.net/
 *
 * @version 1.0.9
 * @author Lautaro Angelico <http://lautaroangelico.com/>
 * @copyright (c) 2013-2026 Lautaro Angelico, All Rights Reserved
 * @modified-by ConfigServerMU <https://configservermu.net/>
 * @copyright (c) 2026 ConfigServerMU, All Rights Reserved
 *
 * Licensed under the MIT license
 * http://opensource.org/licenses/MIT
 */

if(!isLoggedIn()) { redirect(); }

if($_SERVER['REQUEST_METHOD'] !== 'POST' || !webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
	message('error', 'La solicitud para cerrar sesión no es válida.');
	redirect();
}

// Sign Out Process
logOutUser();

// Redirect to home
redirect();
