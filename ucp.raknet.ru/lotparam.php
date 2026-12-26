<?php
require(__DIR__ . "/system/action.php");

// param: 0 - take the lot back, 1 - sell it to the last bidder
// Answers: 1 - the player is in the game, 2 - no such lot, 3 - it belongs to another player,
// 4 - taken back or nobody to sell to, 5 - sold
function closeLot($member)
{
	global $db;
	$sell = Input::post("param") == "1";
	if(!Player::begin($member['member_id'])) return "1";

	$lot = AuctionLot::lot(Input::post("model"));
	$error = "";
	if(!$lot) $error = "2";
	elseif($lot['Owned'] != $member['member_id']) $error = "3";
	elseif($sell && $lot['auc_member_id'] == 0) $error = "4";
	if($error != "")
	{
		$db->rollback();
		return $error;
	}

	if($sell)
	{
		AuctionLot::close($lot, $lot['auc_member_id']);
		$db->rawQuery("UPDATE `members` SET `Cash` = `Cash` + ? WHERE `member_id` = ?", array($lot['auc_price'], $member['member_id']));
	}
	else
	{
		AuctionLot::close($lot, $member['member_id']);
		AuctionLot::giveBack($lot['auc_member_id'], $lot['auc_price']);
	}
	$db->commit();
	return $sell ? "5" : "4";
}

echo closeLot($member);
