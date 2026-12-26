<?php
require(__DIR__ . "/system/action.php");

// Answers: 0 - no number, 1 - wrong length, 2 - not enough money, 3 - the player is in the game, 4 - taken, 5 - bought
function buyNumber($member)
{
	global $db;
	$number = Input::post("number");
	if(!Player::lock("number")) return "4";
	$error = Param::numberError($member, $number);
	if($error != "") return $error;

	$player = Player::begin($member['member_id']);
	if(!$player) return "3";
	if(!Player::spend($member['member_id'], Param::numberPrice($number)))
	{
		$db->rollback();
		return "2";
	}
	$db->rawQuery("UPDATE `members` SET `Pnumber` = ? WHERE `member_id` = ?", array((int)$number, $member['member_id']));
	Player::purchase($player, 7, 0);
	$db->commit();
	return "5";
}

echo buyNumber($member);
Player::unlock("number");
