<?php
if(!defined('RUCP')) die("Hacking attempt!");

// The last login comes with the same query
function staff($condition)
{
	global $db;
	return $db->rawQuery("SELECT `m`.`member_id`, `m`.`members_display_name`, `m`.`Admin`, `m`.`Leader`, `m`.`date`, `m`.`Online`, `g`.`prefix`, `g`.`suffix`,
		(SELECT MAX(`time`) FROM `smember_log` WHERE `userid` = `m`.`member_id`) AS `last`
		FROM `members` `m` LEFT JOIN `groups` `g` ON `g`.`g_id` = `m`.`member_group_id` WHERE " . $condition);
}

function staffRow($value, $rank)
{
	return "<tr>
				<td>{$value['member_id']}</td>
				<td>{$value['prefix']}{$value['members_display_name']}{$value['suffix']}</td>
				<td>{$rank}</td>
				<td>" . floor($value['date'] / 3600) . " ч.</td>
				<td>" . ($value['last'] ? date("d.m.Y в H:i", $value['last']) : "-") . "</td>
				<td>" . ($value['Online'] == 1 ? "<span class=\"label label-success\">ONLINE</span>" : "<span class=\"label label-danger\">OFFLINE</span>") . "</td>
			</tr>";
}

$admin = "";
foreach(staff("`m`.`Admin` > 0 ORDER BY `m`.`Admin` DESC") as $value) $admin .= staffRow($value, $value['Admin']);
$lead = "";
foreach(staff("`m`.`Leader` > 0 AND `m`.`Admin` = 0") as $value) $lead .= staffRow($value, Param::frac($value['Leader'], 1));
$online = $db->rawQuery("SELECT COUNT(*) AS `total` FROM `members` WHERE `Online` = 1");
$style->content("{style}", "");
$style->content("{title}", "Главная");
$style->content("{content}", "<div class=\"col-lg-6\">
									<div class=\"ibox float-e-margins\">
										<div class=\"ibox-title\">
											<h5>Администрация</h5>
										</div>
										<div class=\"ibox-content table-responsive\">
											<table class=\"table text-center\">
												<thead>
													<tr>
														<th>№ аккаунта</th>
														<th>Имя Администратора</th>
														<th>Уровень</th>
														<th>Времени провёл на сервере</th>
														<th>Последний вход</th>
														<th>Статус</th>
													</tr>
												</thead>
												<tbody>
													{$admin}
												</tbody>
											</table>
										</div>
									</div>
								</div>
								<div class=\"col-lg-6\">
									<div class=\"ibox float-e-margins\">
										<div class=\"ibox-title\">
											<h5>Лидеры</h5>
										</div>
										<div class=\"ibox-content table-responsive\" style=\"height: 553px; overflow: auto;\">
											<table class=\"table text-center\" width=\"100%\">
												<thead>
													<tr>
														<th>№ аккаунта</th>
														<th>Имя лидера</th>
														<th>Организация</th>
														<th>Времени провёл на сервере</th>
														<th>Последний вход</th>
														<th>Статус</th>
													</tr>
												</thead>
												<tbody>
													{$lead}
												</tbody>
											</table>
										</div>
									</div>
								</div>
								<div class=\"col-lg-12\">
									<h3>Сейчас в игре: {$online[0]['total']}</h3>	
								</div>
								");
$style->content("{script}", "");
