<?php
require(__DIR__ . "/system/action.php");

// Answers: 1 - no such lot, 2 - the lot of the player, 3 - the player is in the game, 4 - the last bid is already theirs,
// 5 - not enough money, 6 - less than the last bid, 7 - equal to it, 8 - accepted
function raiseBid($member)
{
	global $db;
	$cost = (int)Input::post("cost");
	$player = Player::begin($member['member_id']);
	if(!$player) return "3";

	$lot = AuctionLot::lot(Input::post("radio"));
	$price = $lot ? ($lot['auc_member_id'] == 0 ? $lot['auc_start'] : $lot['auc_price']) : 0;
	$error = "";
	if(!$lot) $error = "1";
	elseif($lot['Owned'] == $member['member_id']) $error = "2";
	elseif($lot['auc_member_id'] == $member['member_id']) $error = "4";
	elseif($player['Cash'] < $cost) $error = "5";
	elseif($cost < $price) $error = "6";
	elseif($cost == $price) $error = "7";
	if($error != "")
	{
		$db->rollback();
		return $error;
	}

	$db->rawQuery("UPDATE `members` SET `Cash` = `Cash` - ? WHERE `member_id` = ?", array($cost, $member['member_id']));
	$db->rawQuery("UPDATE `veh_auction` SET `auc_member_id` = ?, `auc_price` = ? WHERE `ID` = ?", array($member['member_id'], $cost, $lot['ID']));
	AuctionLot::giveBack($lot['auc_member_id'], $lot['auc_price']);
	$db->commit();
	return "8";
}

echo raiseBid($member);
