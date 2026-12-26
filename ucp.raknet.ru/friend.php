<?php
require(__DIR__ . "/system/action.php");

$name = Input::post("name");
if(strlen($name) < 3) exit("<div class=\"alert alert-info\">Введите не меньше трёх букв ника.</div>");
if(Attempts::blocked("search", $member['member_id'], 30, 60)) exit("<div class=\"alert alert-danger\">Слишком много запросов. Подождите минуту.</div>");
Attempts::add("search", $member['member_id']);
$query = $db->rawQuery("SELECT `member_id`, `name`, `Char`, `Job`, `Member`, `Rank`, `Online` FROM `members` WHERE `members_l_username` LIKE ? ORDER BY `name` LIMIT 50", array(Input::mask(strtolower($name))));
$friend = "";
$k = md5( $member['email'].'&'.$member['member_login_key'].'&'.$member['joined'] );
foreach($query as $key => $value)
{
	$friend .= "<tr>
						<td>
							<img src=\"/template/raknet/img/avatars/{$value['Char']}.png\" onerror=\"this.onerror=null;this.src='/template/raknet/img/avatars/0.png'\" width=\"35\">
						</td>
						<td>
							{$value['name']}
						</td>
						<td>
							" . Param::job($value['Job']) . "
						</td>
						<td>
							" . Param::frac($value['Member'], 0) . "
						</td>
						<td>
							" . Param::rank($value['Member'], $value['Rank'], 1) . "
						</td>
						<td>
							" . Param::Online($value['Online']) . "
						</td>
						<td>
							<a href=\"" . FORUM_URL . "/index.php?app=members&module=profile&section=friends&do=add&member_id={$value['member_id']}&secure_key={$k}\" class=\"btn btn-success\" target=\"_blank\">Добавить</a>
						</td>
					</tr>";
}
echo "<div class=\"row\">
			<div class=\"col-xs-12 col-sm-12 col-md-12 col-lg-12\">
				<table id=\"dt_basic\" class=\"table table-striped table-bordered table-hover text-center\" width=\"100%\">
					<thead>			                
						<tr>
							<th style=\"width: 3%\"></th>
							<th>Имя игрока</th>
							<th>Работа</th>
							<th>Организация</th>
							<th>Ранг</th>
							<th>Статус</th>
							<th>Действие</th>
						</tr>
					</thead>
					<tbody>
						{$friend}
					</tbody>
				</table>
			</div>
		</div>";
