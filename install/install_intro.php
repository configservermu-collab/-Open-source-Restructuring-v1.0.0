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

if(!defined('access') or !access or access != 'install') die();

if(isset($_POST['action']) && is_string($_POST['action'])) {
	if($_POST['action'] === 'install') {
		if(!webengineValidateCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '', 'install_csrf_token')) {
			http_response_code(400);
			die('El token de seguridad no es válido.');
		}
		$_SESSION['install_cstep']++;
		header('Location: install.php');
		die();
	}
}
?>
<h4>Primeros pasos</h4><br />
<p>Bienvenido al instalador de WebEngine CMS. Durante la configuración, comprobarás que el servidor web cumple los requisitos mínimos para ejecutar el sitio. Si usas un plan de hosting compartido, confirma con tu proveedor que permite conexiones salientes al puerto de Microsoft SQL Server (MSSQL), normalmente el 1433.</p>

<br />

<h4>Versión estable</h4><br />
<p>Para contar con las correcciones y mejoras disponibles, instala la versión estable más reciente.</p>
<a href="https://github.com/configservermu-collab/-Open-source-Restructuring-v1.0.0" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-default">Proyecto en GitHub</a>

<hr>

<h4>Licencia</h4><br />
<div class="panel panel-default">
	<div class="panel-body" style="font-size:10px;">
		The MIT License (MIT)<br /><br />

		Copyright (c) 2025 Lautaro Angelico<br /><br />

		Permission is hereby granted, free of charge, to any person obtaining a copy of<br />
		this software and associated documentation files (the "Software"), to deal in<br />
		the Software without restriction, including without limitation the rights to<br />
		use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of<br />
		the Software, and to permit persons to whom the Software is furnished to do so,<br />
		subject to the following conditions:<br /><br />

		The above copyright notice and this permission notice shall be included in all<br />
		copies or substantial portions of the Software.<br /><br />

		THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR<br />
		IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS<br />
		FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR<br />
		COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER<br />
		IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN<br />
		CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
	</div>
</div>

<hr>

<h4>Gracias</h4><br />
<p>WebEngine CMS es un proyecto de código abierto. Si quieres apoyar su desarrollo, puedes realizar una donación, compartir el proyecto, enviarnos comentarios o participar en nuestras redes sociales y en Discord.</p>
<br />

<p>Para continuar, pulsa el botón «Iniciar instalación».</p>

<form method="post">
	<input type="hidden" name="action" value="install">
	<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(webengineCsrfToken('install_csrf_token'), ENT_QUOTES, 'UTF-8'); ?>">
	<button type="submit" class="btn btn-lg btn-success">Iniciar instalación</button>
</form>
