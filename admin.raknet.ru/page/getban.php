<?php
if(!defined('RUCP')) die("Hacking attempt!");

const BANS_ON_PAGE = 500;

function banNick($name)
{
	return $name === null ? "DELETED" : $name;
}

if(isset($page[1]) && $page[1] == "my")
{
	$query = $db->rawQuery("SELECT `b`.*, `m`.`name` FROM `banlog` `b` LEFT JOIN `members` `m` ON `m`.`member_id` = `b`.`tid` WHERE `b`.`aid` = ? ORDER BY `b`.`id` DESC", array($member['member_id']));
	$blocked = array();
	foreach($query as $value)
	{
		$blocked[] = array(
			"id" => (int)$value['id'],
			"tid" => banNick($value['name']),
			"aid" => $member['name'],
			"dblock" => date("Y-m-d", $value['bdate']),
			"ublock" => date("Y-m-d", $value['udate']),
			"ip" => $value['ip'],
			"reason" => $value['reason']
		);
	}
	$blocked = json_encode($blocked, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
	$style->content("{style}", "
		<link href=\"" . template . "css/plugins/jQueryUI/jquery-ui-1.10.4.custom.min.css\" rel=\"stylesheet\">
		<link href=\"" . template . "css/plugins/jqGrid/ui.jqgrid.css\" rel=\"stylesheet\">
	");
	$style->content("{title}", "Мои блокировки");
	$style->content("{content}", "<div class=\"col-lg-12\">
										<div class=\"ibox float-e-margins\">
											<div class=\"ibox-content table-responsive\">
												<div class=\"jqGrid_wrapper\">
													<table id=\"table_list_1\"></table>
													<div id=\"pager_list_1\"></div>
											   </div>
											</div>
										</div>
									</div>");
	$style->content("{script}", "
	<script src=\"" . template . "js/plugins/peity/jquery.peity.min.js\"></script>
	<script src=\"" . template . "js/plugins/jqGrid/i18n/grid.locale-en.js\"></script>
    <script src=\"" . template . "js/plugins/jqGrid/jquery.jqGrid.min.js\"></script>
	<script src=\"" . template . "js/plugins/jquery-ui/jquery-ui.min.js\"></script>
	<script type=\"text/javascript\">
			$(document).ready(function () 
			{
				var mydata = {$blocked};
				$(\"#table_list_1\").jqGrid({
					data: mydata,
					datatype: \"local\",
					autoencode: true,
					height: 600,
					autowidth: true,
					shrinkToFit: true,
					rowNum: 30,
					rowList: [10, 20, 30],
					colNames: ['Номер блокировки', 'Имя игрока', 'Администратор', 'Дата блокировки', 'Дата разблокировки', 'IP - Адрес', 'Причина'],
					colModel: [
						{name: 'id', index: 'id', width: 60, sorttype: \"int\"},
						{name: 'tid', index: 'name', width: 100},
						{name: 'aid', index: 'name', width: 100},
						{name: 'dblock',index:'invdate', editable: true, width:90, sorttype:\"date\", formatter:\"date\"},
						{name: 'ublock',index:'invdate', editable: true, width:90, sorttype:\"date\", formatter:\"date\"},
						{name: 'ip', index: 'name', width: 100},
						{name: 'reason', index: 'name', width: 100}
					],
					pager: \"#pager_list_1\",
					viewrecords: true,
					caption: \"Мои блокировки\",
					hidegrid: false
				});
				$(window).bind('resize', function () {
					var width = $('.jqGrid_wrapper').width();
					$('#table_list_1').setGridWidth(width);
				});
			});
	</script>");
}
else
{
	// The whole history does not fit into the memory of the browser, so it is given by parts
	$nick = isset($page[2]) ? $page[2] : "";
	if(!preg_match("/^[a-z0-9_]{3,24}$/iD", $nick)) $nick = "";
	$number = max(1, isset($page[3]) ? (int)$page[3] : 1);

	$where = $nick == "" ? "" : "WHERE `m`.`members_l_username` LIKE ?";
	$params = $nick == "" ? null : array(Input::mask(strtolower($nick)));
	$query = $db->rawQuery("SELECT `b`.*, `m`.`name`, `a`.`name` AS `admin` FROM `banlog` `b` LEFT JOIN `members` `m` ON `m`.`member_id` = `b`.`tid` LEFT JOIN `members` `a` ON `a`.`member_id` = `b`.`aid`
		{$where} ORDER BY `b`.`id` DESC LIMIT " . (BANS_ON_PAGE + 1) . " OFFSET " . (($number - 1) * BANS_ON_PAGE), $params);
	$more = count($query) > BANS_ON_PAGE;
	$blocked = "";
	foreach(array_slice($query, 0, BANS_ON_PAGE) as $value)
	{
		$blocked .= "<tr>
						<td>{$value['id']}</td>
						<td>" . Input::html(banNick($value['name'])) . " - {$value['tid']}</td>
						<td>" . Input::html(banNick($value['admin'])) . "</td>
						<td>" . date("Y-m-d в H:i", $value['bdate']) . "</td>
						<td>" . date("Y-m-d в H:i", $value['udate']) . "</td>
						<td>" . Input::html($value['ip']) . "</td>
						<td>" . Input::html($value['reason']) . "</td>
					</tr>";
	}
	$link = "/getban/all/" . ($nick == "" ? "-" : $nick) . "/";
	$links = $number > 1 ? "<a class=\"btn btn-white\" href=\"{$link}" . ($number - 1) . "\">Новее</a> " : "";
	if($more) $links .= "<a class=\"btn btn-white\" href=\"{$link}" . ($number + 1) . "\">Старее</a>";

	$style->content("{style}", Table::style());
	$style->content("{title}", "История блокировок");
	$style->content("{content}", Table::box("<form class=\"form-inline\" onsubmit=\"document.location.href='/getban/all/' + encodeURIComponent($('#ban_nick').val() || '-'); return false;\">
								<input type=\"text\" class=\"form-control\" id=\"ban_nick\" maxlength=\"24\" placeholder=\"Ник или его часть, от 3 букв\" value=\"{$nick}\">
								<button class=\"btn btn-white\" type=\"submit\">Искать</button>
							</form>
							<br />
							" . Table::show(array("Номер блокировки", "Имя игрока - Номер аккаунта", "Имя Администратора", "Дата блокировки", "Дата разблокировки", "IP", "Причина"), $blocked) . $links));
	$style->content("{script}", Table::script());
}
