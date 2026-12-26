<?php 
if(!defined('RUCP')) die("Hacking attempt!");

if($entered)
{
	$adminnav = AdminAuth::allowed($member, "param") ? "<li>
								<a href=\"/param/del\"><i class=\"fa fa-edit\"></i> <span class=\"nav-label\">Удаление аккаунтов</span> </a>
							</li>" : "";
	$style->content("{nav}", "<li class=\"nav-header\">
										<div class=\"dropdown profile-element\"> 
											<span>
												<img alt=\"image\" class=\"img-circle\" src=\"" . UCP_URL . "/template/raknet/img/avatars/{$member['Char']}.png\" onerror=\"this.onerror=null;this.src='" . UCP_URL . "/template/raknet/img/avatars/0.png'\" width=\"48\" height=\"48\"/>
											</span>
											<a data-toggle=\"dropdown\" class=\"dropdown-toggle\" href=\"#\">
												<span class=\"clear\"> 
													<span class=\"block m-t-xs\"> 
														<strong class=\"font-bold\">{$member['prefix']}{$member['name']}{$member['suffix']}</strong>
													</span> 
													<span class=\"text-muted text-xs block\">Администратор {$member['Admin']} LVL <b class=\"caret\"></b></span> 
												</span> 
											</a>
										</div>
										<div class=\"logo-element\">
											IN+
										</div>
									</li>
									<li>
										<a href=\"\"><i class=\"fa fa-home\"></i> <span class=\"nav-label\">Главная</span> </a>
									</li>
									<li>
										<a href=\"/getban/my\"><i class=\"fa fa-database\"></i> <span class=\"nav-label\">Мои блокировки</span> </a>
									</li>
									<li>
										<a href=\"/getban/all\"><i class=\"fa fa-database\"></i> <span class=\"nav-label\">История блокировок</span> </a>
									</li>
									<li>
										<a href=\"/bio\"><i class=\"fa fa-info\"></i> <span class=\"nav-label\">Проверка биографий</span> </a>
									</li>
									<li>
										<a href=\"/user/view\"><i class=\"fa fa-user\"></i> <span class=\"nav-label\">Просмотр профиля</span> </a>
									</li>
									<li>
										<a href=\"#\"><i class=\"fa fa-bar-chart-o\"></i> <span class=\"nav-label\">Мониторинг</span><span class=\"fa arrow\"></span></a>
										<ul class=\"nav nav-second-level\">
											<li>
												<a href=\"/getinfo/biz\">Бизнесов</a>
											</li>
											<li>
												<a href=\"/getinfo/azs\">АЗС</a>
											</li>
											<li>
												<a href=\"/getinfo/house\">Домов</a>
											</li>
										</ul>
									</li>
									{$adminnav}");
	$section = $page[0] == "" || !isset(SECTION_LEVELS[$page[0]]) ? "index" : $page[0];
	if(AdminAuth::allowed($member, $section)) require_once("page/" . ($section == "param" ? "del" : $section) . ".php");
	else
	{
		$style->content("{title}", "Нет доступа");
		$style->content("{style}", "");
		$style->content("{script}", "");
		$style->content("{content}", "<div class=\"alert alert-danger\">Этот раздел открыт с " . SECTION_LEVELS[$section] . " уровня администратора</div>");
	}
}
else
{
	$style->content("{nav}", "");
	require_once("page/auth.php");
}
