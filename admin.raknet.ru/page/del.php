<?php
if(!defined('RUCP')) die("Hacking attempt!");

require_once("system/models/DeleteModels.php");

function delAlert($type, $text)
{
	return "<div class=\"alert alert-{$type}\">" . Input::html($text) . "</div>";
}

function delRow($title, $value)
{
	return "<tr><td>{$title}</td><td>" . Input::html($value) . "</td></tr>";
}

function delVehicles($vehicles)
{
	require("config/vehicle.php");
	$names = array();
	foreach($vehicles as $value) $names[] = isset($vehiclename[$value['Model']]) ? $vehiclename[$value['Model']] : "модель {$value['Model']}";
	return $names ? count($names) . ": " . implode(", ", $names) : "нет";
}

function delSearch($text)
{
	$return = "<form role=\"form\" class=\"form-inline\" action=\"/param/del\" method=\"POST\">
					<div class=\"form-group\">
						<input type=\"text\" class=\"form-control\" name=\"search\" maxlength=\"24\" placeholder=\"Ник или номер аккаунта\" value=\"" . Input::html($text) . "\" required>
					</div>
					<button class=\"btn btn-white\" type=\"submit\">Искать</button>
				</form>";
	if($text == "") return $return;

	$rows = "";
	foreach(AccountDelete::search($text) as $value)
	{
		$status = $value['Online'] != 0 ? "В игре" : "Не в игре";
		if($value['Admin'] > 0) $status .= ", администратор {$value['Admin']} LVL";
		$rows .= "<tr>
					<td>" . Input::html($value['name']) . "</td>
					<td>{$value['member_id']}</td>
					<td>{$value['Level']}</td>
					<td>{$status}</td>
					<td><a class=\"btn btn-xs btn-danger\" href=\"/param/del/{$value['member_id']}\">Выбрать</a></td>
				</tr>";
	}
	if($rows == "") return $return . "<br />" . delAlert("info", "Никого не нашли");
	return $return . "<br />
				<table class=\"table\">
					<thead><tr><th>Имя игрока</th><th>Номер аккаунта</th><th>Уровень</th><th>Статус</th><th></th></tr></thead>
					<tbody>{$rows}</tbody>
				</table>";
}

function delJournal()
{
	$rows = "";
	foreach(AccountDelete::journal() as $value)
	{
		$rows .= "<tr><td>" . date("d.m.Y H:i", $value['ctime']) . "</td><td>" . Input::html($value['note']) . "</td><td>" . Input::html($value['ip_address']) . "</td></tr>";
	}
	if($rows == "") return "";
	return "<hr>
			<h4>Последние удаления</h4>
			<table class=\"table table-striped\">
				<thead><tr><th>Дата</th><th>Действие</th><th>IP</th></tr></thead>
				<tbody>{$rows}</tbody>
			</table>";
}

function delCard($admin, $id, $error)
{
	$target = AccountDelete::load($id);
	$refusal = AccountDelete::refusal($admin, $target);
	$back = "<a href=\"/param/del\" class=\"btn btn-white\">К поиску</a>";
	$return = $error == "" || $error == $refusal ? "" : delAlert("danger", $error);
	if(!$target) return $return . delAlert("danger", $refusal) . $back;

	$property = AccountDelete::property($id);
	$return .= "<h3>" . Input::html($target['name']) . " <small>№ {$target['member_id']}</small></h3>
				<table class=\"table\">
					" . delRow("Уровень", $target['Level']) . "
					" . delRow("Регистрация", $target['joined'] ? date("d.m.Y", $target['joined']) : "неизвестно") . "
					" . delRow("На руках / в банке", "$ " . number_format($target['Cash']) . " / $ " . number_format($target['Bank'])) . "
					" . delRow("Донат на счёте", number_format($target['DonateMREAL']) . " руб.") . "
					" . delRow("Неактивированные донат-коды", number_format($property['codes']) . " руб.") . "
					" . delRow("Дома, ID", AccountDelete::numbers($property['house'])) . "
					" . delRow("Бизнесы, ID", AccountDelete::numbers($property['bizzes'])) . "
					" . delRow("АЗС, ID", AccountDelete::numbers($property['azs'])) . "
					" . delRow("Транспорт", delVehicles($property['vehicles'])) . "
					" . delRow("Лоты на аукционе", delVehicles($property['lots'])) . "
					" . delRow("Ставки на чужие лоты", delVehicles($property['bids'])) . "
					" . delRow("Не забрано с аукциона", "$ " . number_format($property['cash_back'])) . "
					" . delRow("Сообщений на форуме", $target['posts']) . "
				</table>";
	if($refusal != "") return $return . delAlert("danger", $refusal) . $back;

	if($property['ban'] > time()) $return .= delAlert("warning", "Аккаунт заблокирован до " . date("d.m.Y H:i", $property['ban']) . ". После удаления блокировка аккаунта перестанет действовать, и этот ник можно будет зарегистрировать снова.");
	if($property['house'] || $property['bizzes'] || $property['azs']) $return .= delAlert("warning", "Если игровой сервер запущен, дома, бизнесы и АЗС останутся в игре занятыми до ежедневной перезагрузки (" . AccountDelete::RESTART_TIME . " по времени сервера). После неё сервер сам освободит их.");
	$key = AccountDelete::newKey($id);
	return $return . "<div class=\"alert alert-danger\">
					<b>Удаление нельзя отменить.</b><br />
					Будут стёрты аккаунт, вход на форум и в кабинет, деньги, донат, донат-коды и транспорт. Дома, бизнесы и АЗС вернутся государству. Лоты игрока снимутся, ставки на них вернутся другим игрокам. Ставки игрока на чужие лоты сбросятся.<br />
					Останутся темы и сообщения форума под ником игрока, история блокировок, переводов, покупок и платежей.
				</div>
				<form role=\"form\" action=\"/param/del/{$target['member_id']}\" method=\"POST\" autocomplete=\"off\">
					<input type=\"hidden\" name=\"key\" value=\"{$key}\">
					<div class=\"form-group\">
						<label for=\"confirm\">Для подтверждения введите ник: " . Input::html($target['name']) . "</label>
						<input type=\"text\" class=\"form-control\" id=\"confirm\" name=\"confirm\" maxlength=\"255\" required>
					</div>
					<div class=\"form-group\">
						<label for=\"code\">Ваш код безопасности</label>
						<input type=\"password\" class=\"form-control\" id=\"code\" name=\"code\" maxlength=\"10\" autocomplete=\"off\" required>
					</div>
					<button class=\"btn btn-danger\" type=\"submit\">Удалить навсегда</button>
					{$back}
				</form>";
}

function delPage($admin, $id)
{
	if($admin['Admin'] < AccountDelete::ADMIN_LEVEL) return delAlert("danger", AccountDelete::refusal($admin, null));

	$post = $_SERVER['REQUEST_METHOD'] == "POST";
	if($id <= 0)
	{
		$text = $post && isset($_POST['search']) && is_string($_POST['search']) ? trim($_POST['search']) : "";
		return delSearch($text) . delJournal();
	}
	if(!$post) return delCard($admin, $id, "");

	if(!AccountDelete::useKey($id, isset($_POST['key']) ? $_POST['key'] : "")) return delCard($admin, $id, "Форма устарела или уже отправлена. Проверьте данные и подтвердите ещё раз");
	$target = AccountDelete::load($id);
	$confirm = isset($_POST['confirm']) && is_string($_POST['confirm']) ? trim($_POST['confirm']) : "";
	if($target && $confirm !== $target['name']) return delCard($admin, $id, "Ник введён неверно, аккаунт не удалён");

	if(Attempts::blocked("admin", $admin['member_id'])) return delCard($admin, $id, "Слишком много неверных кодов. Повторите через 15 минут");
	if((string)$admin['code'] === "" || !hash_equals((string)$admin['code'], Input::post("code")))
	{
		Attempts::add("admin", $admin['member_id']);
		return delCard($admin, $id, "Код безопасности введён неверно, аккаунт не удалён");
	}

	$error = AccountDelete::remove($admin, $id);
	if($error != "") return delCard($admin, $id, $error);
	return delAlert("success", "Аккаунт {$target['name']} (№ {$id}) удалён") . "<a href=\"/param/del\" class=\"btn btn-white\">К поиску</a>" . delJournal();
}

$style->content("{title}", "Удаление аккаунтов");
$style->content("{style}", "");
$style->content("{script}", "");
$style->content("{content}", "<div class=\"col-lg-12\">
								<div class=\"ibox float-e-margins\">
									<div class=\"ibox-content table-responsive\">
										" . delPage($member, isset($page[2]) ? (int)$page[2] : 0) . "
									</div>
								</div>
							</div>");
