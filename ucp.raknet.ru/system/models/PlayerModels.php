<?php
if(!defined('RUCP')) die("Hacking attempt!");

// Money, donate and property of a player. Every change is one transaction:
// begin() locks the row of the player, so the next request waits and reads the new balance.
class Player
{
	// The fresh row of the player, or null if the account is in the game: the server keeps its own copy of the money
	static public function begin($member_id)
	{
		global $db;
		$db->startTransaction();
		$rows = $db->rawQuery("SELECT * FROM `members` WHERE `member_id` = ? FOR UPDATE", array((int)$member_id));
		if($rows && $rows[0]['Online'] == 0) return $rows[0];
		$db->rollback();
		return null;
	}

	// Takes the price from the donate balance. False: not enough money or the player has entered the game.
	static public function spend($member_id, $price)
	{
		global $db;
		$db->rawQuery("UPDATE `members` SET `DonateMREAL` = `DonateMREAL` - ? WHERE `member_id` = ? AND `Online` = 0 AND `DonateMREAL` >= ?", array((int)$price, (int)$member_id, (int)$price));
		return $db->count == 1;
	}

	static public function purchase($member, $item, $value)
	{
		global $db;
		$db->insert("rshop", array("userid" => $member['member_id'], "name" => $member['name'], "time" => time(), "item" => $item, "value" => $value));
	}

	// Only one request at a time may check that a nick or a number is free and take it
	static public function lock($name)
	{
		global $db;
		$rows = $db->rawQuery("SELECT GET_LOCK(?, 5) AS `taken`", array("raknet_" . $name));
		return $rows[0]['taken'] == 1;
	}

	static public function unlock($name)
	{
		global $db;
		$db->rawQuery("SELECT RELEASE_LOCK(?) AS `free`", array("raknet_" . $name));
	}
}

class DonateCode
{
	const LENGTH = 12;
	const LETTERS = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789"; // without I, O, 0 and 1

	// Called for a paid order. Both payment systems use it.
	static public function issue($member_id, $money)
	{
		global $db;
		do
		{
			$code = "";
			for($i = 0; $i < self::LENGTH; $i++) $code .= self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)];
		}
		while(self::find($code));
		return (bool)$db->insert("dcode", array("member" => (int)$member_id, "money" => (int)$money, "code" => $code, "to_id" => 0, "give" => 0));
	}

	static public function find($code, $lock = false)
	{
		global $db;
		$rows = $db->rawQuery("SELECT * FROM `dcode` WHERE `code` = ? LIMIT 1" . ($lock ? " FOR UPDATE" : ""), array((string)$code));
		return $rows ? $rows[0] : null;
	}

	// The codes shown on the page of the player: own ones and gifts
	static public function isListed($member_id, $code)
	{
		$get = self::find($code);
		return $get && ($get['member'] == $member_id || ($get['to_id'] == $member_id && $get['give'] == 1));
	}

	// Returns the row of the code or a text of the error
	static public function activate($member_id, $code)
	{
		global $db;
		$player = Player::begin($member_id);
		if(!$player) return "Ваш персонаж находится в игре.";

		$get = self::find($code, true);
		$error = "";
		if(!$get) $error = "Такого кода не существует.";
		// Until it is given to someone, a code works only for its owner; after that for anyone but the owner
		elseif(($get['member'] == $member_id) == ($get['give'] == 1)) $error = "Вы не можете активировать данный донат код.";
		if($error == "")
		{
			$db->rawQuery("DELETE FROM `dcode` WHERE `id` = ?", array($get['id']));
			if($db->count < 1) $error = "Такого кода не существует.";
		}
		if($error != "")
		{
			$db->rollback();
			return $error;
		}
		$rank = max((int)$player['DonateRank'], Param::vipRank($player['DonateMOther'] + $get['money']));
		$db->rawQuery("UPDATE `members` SET `DonateMREAL` = `DonateMREAL` + ?, `DonateMOther` = `DonateMOther` + ?, `DonateRank` = ? WHERE `member_id` = ?", array($get['money'], $get['money'], $rank, (int)$member_id));
		$db->commit();
		return $get;
	}

	static public function give($member_id, $code, $friend)
	{
		global $db;
		$rows = $db->rawQuery("SELECT `m`.`member_id` FROM `profile_friends` `f` INNER JOIN `members` `m` ON `m`.`member_id` = `f`.`friends_friend_id` WHERE `f`.`friends_member_id` = ? AND `f`.`friends_friend_id` = ? LIMIT 1", array((int)$member_id, (int)$friend));
		if(!$rows) return "Выберите друга из списка.";

		$get = self::find($code);
		if(!$get || $get['member'] != $member_id) return "Такого кода не существует.";
		$db->rawQuery("UPDATE `dcode` SET `to_id` = ?, `give` = 1 WHERE `id` = ? AND `member` = ? AND `give` = 0", array((int)$friend, $get['id'], (int)$member_id));
		return $db->count == 1 ? $get : "Вы не можете подарить данный донат код.";
	}
}

class AuctionLot
{
	// Returns a lot to the garage of the owner. The transaction is already open and the lot is locked.
	static public function close($lot, $owner)
	{
		global $db;
		$db->rawQuery("INSERT INTO `vehicles_player` SELECT * FROM `veh_auction` WHERE `ID` = ?", array($lot['ID']));
		if($db->count != 1) throw new RuntimeException("Lot " . $lot['ID'] . " was not returned");
		$db->rawQuery("UPDATE `vehicles_player` SET `Owned` = ?, `auc_member_id` = 0, `auc_price` = 0, `auc_start` = 0 WHERE `ID` = ?", array((int)$owner, $lot['ID']));
		$db->rawQuery("DELETE FROM `veh_auction` WHERE `ID` = ?", array($lot['ID']));
		if($db->count != 1) throw new RuntimeException("Lot " . $lot['ID'] . " was not deleted");
	}

	static public function lot($id)
	{
		global $db;
		$rows = $db->rawQuery("SELECT `ID`, `Owned`, `auc_member_id`, `auc_price`, `auc_start` FROM `veh_auction` WHERE `ID` = ? FOR UPDATE", array((int)$id));
		return $rows ? $rows[0] : null;
	}

	// The bid goes back to the player through the bank in the game
	static public function giveBack($member_id, $cash)
	{
		global $db;
		if($member_id != 0) $db->insert("cash_back", array("c_member_id" => (int)$member_id, "c_cash" => (int)$cash));
	}
}
