<?php
if(!defined('RUCP')) die("Hacking attempt!");

define("monitori", "/home/webuser/monitori.txt");
define("VK_GROUP", "50017713");
define("FORUM_LINK", "http://forum.raknet.ru/");
define("TOPICS_COUNT", 8);

// Topics of the forums that a guest can open
function latest_topics($count)
{
	global $db;
	$guest = $db->rawQuery("SELECT `g_perm_id` FROM `groups` WHERE `g_id` = ?", array(2));
	$masks = array_merge(array("*"), explode(",", isset($guest[0]) ? $guest[0]['g_perm_id'] : ""));
	$allowed = array();
	$readable = array();
	$parents = array();
	$forums = $db->rawQuery("SELECT `F`.`id`, `F`.`parent_id`, `F`.`password`, `F`.`min_posts_view`, `F`.`can_view_others`, `P`.`perm_view`, `P`.`perm_2`
		FROM `forums` AS `F` INNER JOIN `permission_index` AS `P` ON `P`.`perm_type_id` = `F`.`id`
		WHERE `P`.`app` = 'forums' AND `P`.`perm_type` = 'forum'");
	foreach($forums as $forum)
	{
		$parents[$forum['id']] = $forum['parent_id'];
		$allowed[$forum['id']] = $forum['password'] == "" && $forum['min_posts_view'] <= 0 && $forum['can_view_others']
			&& array_intersect($masks, array_filter(explode(",", $forum['perm_view']), "strlen"));
		$readable[$forum['id']] = (bool)array_intersect($masks, array_filter(explode(",", $forum['perm_2']), "strlen"));
	}
	$ids = array();
	foreach($parents as $id => $parent)
	{
		$open = $allowed[$id] && $readable[$id];
		for($depth = 0; $open && $parent > 0 && $depth < 20; $depth++)
		{
			$open = !empty($allowed[$parent]);
			$parent = isset($parents[$parent]) ? $parents[$parent] : -1;
		}
		if($open) $ids[] = (int)$id;
	}
	if(!$ids) return array();
	return $db->rawQuery("SELECT `tid`, `title`, `posts`, `last_post` FROM `topics`
		WHERE `forum_id` IN (" . implode(",", $ids) . ") AND `approved` = 1 AND `tdelete_time` = 0 AND `state` != 'link'
		ORDER BY `last_post` DESC LIMIT " . (int)$count);
}

$players = "";
$labels = array("Игроков онлайн", "Водителей автобуса", "Дальнобойщиков", "Механиков", "Таксистов", "Фермеров");
$monitori = is_readable(monitori) ? (array)json_decode(file_get_contents(monitori), true) : array();
foreach($labels as $i => $label)
{
	if(!isset($monitori[$i])) continue;
	$players .= "<tr><td>{$label}</td><td class=\"text-right\"><span class=\"label bg-color-green\">" . (int)$monitori[$i] . "</span></td></tr>";
}
if($players != "") $players = "<h3 class=\"home-title\">Сейчас в игре</h3><table class=\"table\"><tbody>{$players}</tbody></table>";

$topics = "";
foreach(latest_topics(TOPICS_COUNT) as $topic)
{
	$name = htmlspecialchars($topic['title'], ENT_QUOTES, "UTF-8", false);
	$topics .= "<tr>
					<td><a href=\"" . FORUM_LINK . "index.php?showtopic={$topic['tid']}\">{$name}</a></td>
					<td class=\"home-count\"><i class=\"fa fa-comments\"></i> {$topic['posts']}</td>
					<td class=\"home-date\">" . date("d.m.Y H:i", $topic['last_post']) . "</td>
				</tr>";
}
if($topics == "") $topics = "<tr><td>На форуме пока нет тем.</td></tr>";

$slide = "";
for($i = 1; $i < 9; $i++)
{
	$slide .= "<div class=\"item" . ($i == 1 ? " active" : "") . "\"><img src=\"{$url}/" . template . "img/slide/{$i}.webp\" width=\"1100\" height=\"500\" alt=\"\"></div>";
}

$style->content("{style}", "<style>
			#myCarousel .item img {margin: 0 auto; width: 100%; max-width: 1100px; height: auto;}
			.home-title {margin: 0 0 10px;}
			.home-buttons .btn {margin-bottom: 10px;}
			.home-buttons {margin-bottom: 15px;}
			.home-topics td {word-break: break-word;}
			.home-topics .home-count, .home-topics .home-date {width: 1%; white-space: nowrap; word-break: normal; text-align: right;}
			.home-block {margin-bottom: 25px;}
			@media (max-width: 479px) {.home-topics .home-date {display: none;}}
		</style>");
$style->content("{title}", "Главная");
$style->content("{content}", "<div id=\"myCarousel\" class=\"carousel fade\">
								<div class=\"carousel-inner\">{$slide}</div>
							</div>
							<hr>
							<div class=\"row\">
								<div class=\"col-xs-12 col-md-4 col-md-push-8\">
									<div class=\"home-buttons\">
										<a href=\"{$url}/info/start\" class=\"btn btn-lg btn-success btn-block\">Начать игру</a>
										<a href=\"{$url}/pay\" class=\"btn btn-lg btn-success btn-block\">Пополнить счёт</a>
										<a href=\"{$url}/info/online\" class=\"btn btn-lg btn-success btn-block\">Подробный мониторинг</a>
									</div>
									<div class=\"home-block\">{$players}</div>
								</div>
								<div class=\"col-xs-12 col-md-8 col-md-pull-4\">
									<div class=\"home-block\">
										<h3 class=\"home-title\">Последние темы форума</h3>
										<table class=\"table table-hover home-topics\"><tbody>{$topics}</tbody></table>
										<a href=\"" . FORUM_LINK . "\" class=\"btn btn-default\">Перейти на форум</a>
									</div>
									<div class=\"home-block\" id=\"vk_box\"></div>
								</div>
							</div>");
$style->content("{script}", "<script type=\"text/javascript\">
			$(\"#myCarousel\").carousel({interval: 3000});
			// The VK group in the colours of the chosen theme
			function show_vk_group()
			{
				var dark = $(\"html\").hasClass(\"dark-theme\");
				$(\"#vk_box\").html('<div id=\"vk_groups\"></div>');
				VK.Widgets.Group(\"vk_groups\", {mode: 0, width: \"auto\", height: 300, color1: dark ? \"232C35\" : \"FFFFFF\", color2: dark ? \"C9D1D9\" : \"4E4747\", color3: \"96BF48\"}, " . VK_GROUP . ");
			}
			$.ajax({url: \"https://vk.com/js/api/openapi.js\", dataType: \"script\", cache: true}).done(function()
			{
				show_vk_group();
				document.addEventListener(\"themechange\", show_vk_group);
			});
		</script>");
