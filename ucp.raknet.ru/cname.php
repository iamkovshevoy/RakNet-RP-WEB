<?php
require(__DIR__ . "/system/action.php");

const NAME_PRICE = 30; // the first change is free

// Answers: 1 - the player is in the game, 2 - empty fields, 3 - the same nick, 4 - wrong current nick, 5 - taken,
// 6 - wrong length, 7 - wrong symbols, 8 - not enough money, 9 - changed
function changeName($member)
{
	global $db;
	$old = Input::post("oname");
	$name = Input::post("name");
	if($member['Online'] > 0) return "1";
	if($old == "" || $name == "") return "2";
	if($old === $name) return "3";
	if($old !== $member['name']) return "4";
	if(strlen($name) < 6 || strlen($name) > 24) return "6";
	if(!preg_match("/^[a-z]+_[a-z]+$/iD", $name)) return "7";

	// The sites do not see the difference between Ivan_Petrov and ivan_petrov, so both are the same nick
	$lower = strtolower($name);
	if(!Player::lock("name")) return "5";
	if($db->rawQuery("SELECT `member_id` FROM `members` WHERE (`members_l_username` = ? OR `members_l_display_name` = ?) AND `member_id` != ? LIMIT 1", array($lower, $lower, $member['member_id']))) return "5";

	$player = Player::begin($member['member_id']);
	if(!$player) return "1";
	if($player['cname'] == 1 && !Player::spend($member['member_id'], NAME_PRICE))
	{
		$db->rollback();
		return "8";
	}
	$db->where("member_id", $member['member_id']);
	$db->update("members", array(
		"name" => $name,
		"members_display_name" => $name,
		"members_seo_name" => str_replace("_", "-", $lower),
		"members_l_display_name" => $lower,
		"members_l_username" => $lower,
		"cname" => 1
	));
	$db->insert("name", array("userid" => $member['member_id'], "Newname" => $name, "Oldname" => $old, "Email" => $member['email'], "vremya" => time()));
	$db->commit();
	Letter::send($member['email'], "Смена игрового имени", "Привет {$name}.<br />Вы сменили игровое имя:<br />Старое имя: {$old}<br />Новое имя: {$name}");
	return "9";
}

echo changeName($member);
Player::unlock("name");
