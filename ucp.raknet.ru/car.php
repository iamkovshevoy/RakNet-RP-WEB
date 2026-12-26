<?php
require(__DIR__ . "/system/action.php");

// Answers: 1 - no such car, 2 - not enough money, 3 - the player is in the game, 4 - bought, 5 - the price has changed
function buyCar($member)
{
	global $db;
	$model = (int)Input::post("model");
	$rows = $db->rawQuery("SELECT `model`, `price` FROM `" . (autox == 0 ? "veh_rub" : "veh_rubax") . "` WHERE `model` = ? LIMIT 1", array($model));
	if(!$rows) return "1";
	$price = (int)$rows[0]['price'];
	if($price != (int)Input::post("price")) return "5";

	$player = Player::begin($member['member_id']);
	if(!$player) return "3";
	if(!Player::spend($member['member_id'], $price))
	{
		$db->rollback();
		return "2";
	}
	Player::purchase($player, 8, $model);
	$car = array("Model" => $model, "Owned" => $member['member_id'], "Fuel" => 40, "vehicleHealth" => 1000, "vDate" => time());
	foreach(array("vColor1", "vColor2", "KeyBroken", "Locked", "Faction", "vInt", "vVirt", "CurrentPos1", "CurrentPos2", "CurrentPos3", "CurrentPos4", "Price", "auc_member_id", "auc_price", "auc_start") as $column) $car[$column] = 0;
	$db->insert("vehicles_player", $car);
	$db->commit();
	return "4";
}

echo buyCar($member);
