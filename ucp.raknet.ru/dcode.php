<?php
require(__DIR__ . "/system/action.php");

// param: 0 - activate the code, 1 - give it to a friend
function donateCode($member)
{
	global $url;
	$code = Input::post("dcode");
	$gift = Input::post("param") == "1";
	if($code == "") return "<div class=\"alert alert-danger\">Выберите донат код.</div>";

	$id = $member['member_id'];
	if(Attempts::blocked("dcode", $id) || Attempts::blocked("dcode_ip", $_SERVER['REMOTE_ADDR'], 20)) return "<div class=\"alert alert-danger\">Слишком много неверных кодов. Повторите через 15 минут.</div>";

	$get = $gift ? DonateCode::give($id, $code, (int)Input::post("friend")) : DonateCode::activate($id, $code);
	if(!is_array($get))
	{
		// Only a code that is not in the list of the player counts as picking
		if(!DonateCode::isListed($id, $code))
		{
			Attempts::add("dcode", $id);
			Attempts::add("dcode_ip", $_SERVER['REMOTE_ADDR']);
		}
		return "<div class=\"alert alert-danger\">{$get}</div>";
	}
	return "<div class=\"alert alert-success\">Вы успешно " . ($gift ? "подарили" : "активировали") . " донат код на сумму {$get['money']} руб.</div><script type=\"text/javascript\">setTimeout(\"document.location.href='{$url}/pay'\", 2000);</script>";
}

echo donateCode($member);
