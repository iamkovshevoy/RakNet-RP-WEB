<?php
if(!defined('RUCP')) die("Hacking attempt!");

$style->content("{style}", "");
$section = isset($page[1]) ? $page[1] : "";
if($section == "rich")
{
	$style->content("{title}", "ТОП 20 Богачей");
	$topcash = "";
	$query = $db->rawQuery("SELECT `member_id`, `Cash`, `Bank`, `name`, `Char`, `Online` FROM `members` WHERE `Cash` > '0' AND `Admin` = '0' ORDER BY `Cash` DESC LIMIT 20");
	foreach($query as $key => $value)
	{
		$topcash .= "<tr>
						<td>
							<img src=\"{$url}/" . template . "img/avatars/{$value['Char']}.png\" onerror=\"this.onerror=null;this.src='{$url}/" . template . "img/avatars/0.png'\" width=\"35\">
						</td>
						<td>
							<a href=\"{$url}/user/view/{$value['member_id']}\" target=\"_blank\">{$value['name']}</a>
						</td>
						<td>
							" . number_format($value['Cash']) . " <font color=\"green\">$</font>
						</td>
						<td>
							" . Param::online($value['Online']) . "
						</td>
					</tr>";
	}
	$style->content("{content}", "<div class=\"row\">
									<div class=\"col-xs-12 col-sm-12 col-md-12 col-lg-12\">
										<table class=\"table table-bordered text-center\">
											<thead>
												<tr>
													<th style=\"width: 3%\"></th>
													<th>
														Имя игрока
													</th>
													<th>
														Сумма
													</th>
													<th>
														Статус
													</th>
												</tr>
											</thead>
											<tbody>
												{$topcash}
											</tbody>
										</table>
									</div>
								</div>");
}
elseif($section == "level")
{
	$style->content("{title}", "ТОП 20 Уровень");
	$toplevel = "";
	$query = $db->rawQuery("SELECT `member_id`, `name`, `Char`, `Online`, `Level`, (SELECT MAX(`time`) FROM `smember_log` WHERE `userid` = `member_id`) AS `last` FROM `members` WHERE `Level` > '0' AND `Admin` = '0'  ORDER BY `Level` DESC LIMIT 20");
	foreach($query as $key => $value)
	{
		$toplevel .= "<tr>
						<td>
							<img src=\"{$url}/" . template . "img/avatars/{$value['Char']}.png\" onerror=\"this.onerror=null;this.src='{$url}/" . template . "img/avatars/0.png'\" width=\"35\">
						</td>
						<td>
							<a href=\"{$url}/user/view/{$value['member_id']}\" target=\"_blank\">{$value['name']}</a>
						</td>
						<td>
							{$value['Level']}
						</td>
						<td>
							" . Param::online($value['Online']) . "
						</td>
						<td>
							" . ($value['last'] ? date("d.m.Y в H:i", $value['last']) : "-") . "
						</td>
					</tr>";
	}
	
	$style->content("{content}", "<div class=\"row\">
									<div class=\"col-xs-12 col-sm-12 col-md-12 col-lg-12\">
										<table class=\"table table-bordered text-center\">
											<thead>
												<tr>
													<th style=\"width: 3%\"></th>
													<th>
														Имя игрока
													</th>
													<th>
														Уровень
													</th>
													<th>
														Статус
													</th>
													<th>
														Активность
													</th>
												</tr>
											</thead>
											<tbody>
												{$toplevel}
											</tbody>
										</table>
									</div>
								</div>");
}
else
{
	$style->content("{title}", "-");
	$style->content("{content}", "");
}
$style->content("{script}", "");