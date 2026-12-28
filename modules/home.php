<?php
/**
 * WebEngine CMS -
 * Modificado por ConfigServerMU.net
 * https://configservermu.net/
 *
 *
 * Basado en WebEngine CMS © Lautaro Angelico (https://webenginecms.org/)
 * Licencia original MIT: http://opensource.org/licenses/MIT
 */
?>
<div class="row">
	<div class="col-xs-8 home-news-block">
		<div class="row home-news-block-header">
			<div class="col-xs-8">
				<h2><?php echo lang('news_txt_4'); ?></h2>
			</div>
			<div class="col-xs-4 text-right">
				<a href="<?php echo __BASE_URL__ . 'news/'; ?>"><?php echo lang('news_txt_5'); ?></a>
			</div>
		</div>
		<div class="row home-news-block-body">
			<div class="col-xs-12">
				<?php
					$News = new News();
					$newsList = loadCache('news.cache');
					if(is_array($newsList)) {
						foreach($newsList as $key => $newsArticle) {

							if($key >= 7) break;

							$News->setId($newsArticle['news_id']);
							$news_title = base64_decode($newsArticle['news_title']);

							if(config('language_switch_active',true)) {
								if(isset($_SESSION['language_display']) && isset($newsArticle['translations']) && is_array($newsArticle['translations']) && array_key_exists($_SESSION['language_display'], $newsArticle['translations'])) {
									$news_title = base64_decode($newsArticle['translations'][$_SESSION['language_display']]);
								}
							}

							$news_url = __BASE_URL__.'news/'.$newsArticle['news_id'].'/';

							echo '<div class="row home-news-block-article">';
								echo '<div class="col-xs-3">';
									echo '<span class="home-news-block-article-type">'.lang('news_txt_6').'</span>';
								echo '</div>';
								echo '<div class="col-xs-6 home-news-block-article-title-container">';
									echo '<span class="home-news-block-article-title"><a href="'.$news_url.'">'.$news_title.'</a></span>';
								echo '</div>';
								echo '<div class="col-xs-3 text-right">';
									echo '<span class="home-news-block-article-date">'.date("Y/m/d", $newsArticle['news_date']).'</span>';
								echo '</div>';
							echo '</div>';

						}
					}
				?>
			</div>
		</div>
	</div>
	<div class="col-xs-4">
		<?php
		if(!isLoggedIn()) {
			echo '<div class="panel panel-sidebar">';
				echo '<div class="panel-heading">';
					echo '<h3 class="panel-title">'.lang('module_titles_txt_2').' <a href="'.__BASE_URL__.'forgotpassword" class="btn btn-primary btn-xs pull-right">'.lang('login_txt_4').'</a></h3>';
				echo '</div>';
				echo '<div class="panel-body">';
					echo '<form action="'.__BASE_URL__.'login" method="post">';
						echo '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken('public_auth_csrf_token'), ENT_QUOTES, 'UTF-8').'">';
						echo '<div class="form-group">';
							echo '<input type="text" class="form-control" id="loginBox1" name="webengineLogin_user" required>';
						echo '</div>';
						echo '<div class="form-group">';
							echo '<input type="password" class="form-control" id="loginBox2" name="webengineLogin_pwd" required>';
						echo '</div>';
						echo '<button type="submit" name="webengineLogin_submit" value="submit" class="btn btn-primary">'.lang('login_txt_3').'</button>';
					echo '</form>';
				echo '</div>';
			echo '</div>';

			echo '<div class="sidebar-banner"><a href="'.__BASE_URL__.'register"><img src="'.__PATH_TEMPLATE_IMG__.'sidebar_banner_join.jpg"/></a></div>';
		} else {
			echo '<div class="panel panel-sidebar panel-usercp">';
				echo '<div class="panel-heading">';
					echo '<h3 class="panel-title">'.lang('usercp_menu_title').'</h3>';
					echo '<form action="'.__BASE_URL__.'logout/" method="post" style="display:inline;"><input type="hidden" name="csrf_token" value="'.htmlspecialchars(webengineCsrfToken(), ENT_QUOTES, 'UTF-8').'"><button type="submit" class="btn btn-primary btn-xs pull-right">'.lang('login_txt_6').'</button></form>';
				echo '</div>';
				echo '<div class="panel-body">';
						templateBuildUsercp();
				echo '</div>';
			echo '</div>';
		}
		?>
	</div>
</div>

<div class="col-xs-4">
	<?php
	// Top General
	$generalRankingData = LoadCacheData('rankings_general.cache');
	$topGeneralLimit = 10;
	if(is_array($generalRankingData)) {
		$topGeneral = array_slice($generalRankingData, 0, $topGeneralLimit+1);
		echo '<div class="panel panel-sidebar">';
			echo '<div class="panel-heading">';
				echo '<h3 class="panel-title">Ranking General<a href="'.__BASE_URL__.'rankings/general" class="btn btn-primary btn-xs pull-right" style="text-align:center;width:22px;">+</a></h3>';
			echo '</div>';
			echo '<div class="panel-body" style="min-height:400px;">';
				echo '<table class="table table-condensed">';
					echo '<thead>';
						echo '<tr>';
							echo '<th class="text-center">PJ</th>';
							echo '<th class="text-center">Clase</th>';
							echo '<th class="text-center">Puntos</th>';
						echo '</tr>';
					echo '</thead>';
					echo '<tbody>';
					foreach($topGeneral as $key => $row) {
						if($key == 0) continue;
						echo '<tr>';
							echo '<td class="text-center">'.playerProfile($row[0]).'</td>';
							echo '<td class="text-center">'.getPlayerClass($row[1]).'</td>';
							echo '<td class="text-center">'.number_format($row[2]).'</td>';
						echo '</tr>';
					}
				echo '</tbody>';
				echo '</table>';
			echo '</div>';
		echo '</div>';
	}
	?>
</div>

	<div class="col-xs-4">
		<?php
		// Top Resets
		$resetsRankingData = LoadCacheData('rankings_resets.cache');
		$topResets = array();
		if(is_array($resetsRankingData)) {
			foreach($resetsRankingData as $row) {
				if(!is_array($row) || count($row) < 3) continue;
				$topResets[] = $row;
				if(count($topResets) >= 10) break;
			}
		}
		echo '<div class="panel panel-sidebar">';
			echo '<div class="panel-heading">';
				echo '<h3 class="panel-title">Top Resets<a href="'.__BASE_URL__.'rankings/resets" class="btn btn-primary btn-xs pull-right" style="text-align:center;width:22px;">+</a></h3>';
			echo '</div>';
			echo '<div class="panel-body" style="min-height:400px;">';
				if(!empty($topResets)) {
					echo '<table class="table table-condensed">';
						echo '<thead><tr>';
							echo '<th class="text-center">Personaje</th>';
							echo '<th class="text-center">Resets</th>';
							echo '<th class="text-center">Nivel</th>';
						echo '</tr></thead><tbody>';
						foreach($topResets as $row) {
							echo '<tr>';
								echo '<td class="text-center">'.playerProfile($row[0]).'</td>';
								echo '<td class="text-center">'.number_format((int)$row[2]).'</td>';
								echo '<td class="text-center">'.number_format((int)(isset($row[3]) ? $row[3] : 0)).'</td>';
							echo '</tr>';
						}
					echo '</tbody></table>';
				} else {
					echo '<p class="text-center">No hay datos de resets disponibles.</p>';
				}
			echo '</div>';
		echo '</div>';
		?>
	</div>
	<div class="col-xs-4">
		<?php
		// Event Timers
		echo '<div class="panel panel-sidebar panel-sidebar-events">';
			echo '<div class="panel-heading">';
				echo '<h3 class="panel-title">'.lang('event_schedule').'</h3>';
			echo '</div>';
			echo '<div class="panel-body" style="min-height:400px;">';
				echo '<table class="table table-condensed">';
					echo '<tr>';
						echo '<td><span id="bloodcastle_name"></span><br /><span class="smalltext">'.lang('event_schedule_start').'</span></td>';
						echo '<td class="text-right"><span id="bloodcastle_next"></span><br /><span class="smalltext" id="bloodcastle"></span></td>';
					echo '</tr>';
					echo '<tr>';
						echo '<td><span id="devilsquare_name"></span><br /><span class="smalltext">'.lang('event_schedule_start').'</span></td>';
						echo '<td class="text-right"><span id="devilsquare_next"></span><br /><span class="smalltext" id="devilsquare"></span></td>';
					echo '</tr>';
					echo '<tr>';
						echo '<td><span id="chaoscastle_name"></span><br /><span class="smalltext">'.lang('event_schedule_start').'</span></td>';
						echo '<td class="text-right"><span id="chaoscastle_next"></span><br /><span class="smalltext" id="chaoscastle"></span></td>';
					echo '</tr>';
					echo '<tr>';
						echo '<td><span id="dragoninvasion_name"></span><br /><span class="smalltext">'.lang('event_schedule_start').'</span></td>';
						echo '<td class="text-right"><span id="dragoninvasion_next"></span><br /><span class="smalltext" id="dragoninvasion"></span></td>';
					echo '</tr>';
					echo '<tr>';
						echo '<td><span id="goldeninvasion_name"></span><br /><span class="smalltext">'.lang('event_schedule_start').'</span></td>';
						echo '<td class="text-right"><span id="goldeninvasion_next"></span><br /><span class="smalltext" id="goldeninvasion"></span></td>';
					echo '</tr>';
					echo '<tr>';
						echo '<td><span id="castlesiege_name"></span><br /><span class="smalltext">'.lang('event_schedule_start').'</span></td>';
						echo '<td class="text-right"><span id="castlesiege_next"></span><br /><span class="smalltext" id="castlesiege"></span></td>';
					echo '</tr>';
				echo '</table>';
			echo '</div>';
		echo '</div>';
		?>
	</div>
</div>
