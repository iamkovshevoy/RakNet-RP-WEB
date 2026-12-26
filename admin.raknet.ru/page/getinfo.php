<?php
if(!defined('RUCP')) die("Hacking attempt!");

// Page => title, table, column of the number, column of the name, titles of the table
$lists = array(
	"biz" => array("Владельцы бизнеса", "bizzes", "ID", "Message", array("Номер бизнеса", "Название бизнеса", "Владелец", "Номер аккаунта")),
	"azs" => array("Владельцы АЗС", "bizzes_zapravki", "id", "Message", array("Номер АЗС", "Название АЗС", "Владелец", "Номер аккаунта")),
	"house" => array("Владельцы Дома", "house", "ID", "", array("Номер Дома", "Владелец", "Номер аккаунта"))
);
$section = isset($page[1]) && isset($lists[$page[1]]) ? $page[1] : "biz";
list($title, $table, $id, $text, $titles) = $lists[$section];

$query = $db->rawQuery("SELECT `t`.`{$id}` AS `number`, " . ($text == "" ? "''" : "`t`.`{$text}`") . " AS `text`, `m`.`member_id`, `m`.`name`
	FROM `{$table}` `t` LEFT JOIN `members` `m` ON `m`.`member_id` = `t`.`Owned` WHERE `t`.`{$id}` > 0 ORDER BY `t`.`{$id}`");
$rows = "";
foreach($query as $value)
{
	$cells = array($value['number']);
	if($text != "") $cells[] = Input::html($value['text']);
	$cells[] = $value['member_id'] ? Input::html($value['name']) : "Нет владельца";
	$cells[] = $value['member_id'] ? $value['member_id'] : "Нет владельца";
	$rows .= "<tr>";
	foreach($cells as $cell) $rows .= $value['member_id'] ? "<td>{$cell}</td>" : "<td><font color='red'>{$cell}</font></td>";
	$rows .= "</tr>";
}

$style->content("{style}", Table::style());
$style->content("{title}", $title);
$style->content("{content}", Table::box(Table::show($titles, $rows) . "
							<iframe src=\"" . UCP_URL . "/map/{$section}.php\" frameborder=\"0\" width=\"100%\" height=\"1000\"></iframe>"));
$style->content("{script}", Table::script());
