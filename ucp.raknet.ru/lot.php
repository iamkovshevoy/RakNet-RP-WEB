<?php
require(__DIR__ . "/system/action.php");

const LOT_MIN = 1000;
const LOT_MAX = 5000000;

// Answers: 1 - no such vehicle, 2 - it belongs to another player, 3 - wrong price, 4 - the player is in the game, 5 - the lot is open
function openLot($member)
{
	global $db;
	$vehicle = (int)Input::post("vehicle");
	$price = (int)Input::post("summ");
	$rows = $db->rawQuery("SELECT `Owned` FROM `vehicles_player` WHERE `ID` = ?", array($vehicle));
	if(!$rows) return "1";
	if($rows[0]['Owned'] != $member['member_id']) return "2";
	if($price < LOT_MIN || $price > LOT_MAX) return "3";

	if(!Player::begin($member['member_id'])) return "4";
	$db->rawQuery("INSERT INTO `veh_auction` SELECT * FROM `vehicles_player` WHERE `ID` = ? AND `Owned` = ?", array($vehicle, $member['member_id']));
	if($db->count != 1)
	{
		$db->rollback();
		return "1";
	}
	$db->rawQuery("UPDATE `veh_auction` SET `auc_start` = ?, `auc_price` = 0, `auc_member_id` = 0 WHERE `ID` = ?", array($price, $vehicle));
	$db->rawQuery("DELETE FROM `vehicles_player` WHERE `ID` = ?", array($vehicle));
	if($db->count != 1)
	{
		$db->rollback();
		return "1";
	}
	$db->commit();
	return "5";
}

echo openLot($member);
