<?php
if(!defined('RUCP')) die("Hacking attempt!");

// Deleting an account for good: the member of the forum, the property in the game, the lots and the bids.
// The history stays: bans, transfers, payments, purchases, logins, topics and posts of the forum.
class AccountDelete
{
	const ADMIN_LEVEL = 6;
	const SEARCH_LIMIT = 50;
	const LOG_LIMIT = 20;
	// A stolen entrance to the panel must not be enough to delete everybody
	const DAY_LIMIT = 10;
	// The game keeps the owner in memory and frees the property of a missing account at the daily restart
	const RESTART_TIME = "05:06";

	// The rules are the same for the page and for the deletion itself. An empty string: may be deleted.
	static public function refusal($admin, $target)
	{
		if($admin['Admin'] < self::ADMIN_LEVEL) return "Удалять аккаунты могут администраторы с " . self::ADMIN_LEVEL . " уровня";
		if(!$target) return "Аккаунт не найден. Возможно, он уже удалён";
		if($target['member_id'] == $admin['member_id']) return "Нельзя удалить собственный аккаунт";
		if($target['Admin'] >= $admin['Admin']) return "Нельзя удалить администратора своего или более высокого уровня";
		if($target['g_access_cp'] && !$admin['g_access_cp']) return "У игрока есть доступ в админку форума. Удалить его может только администратор с таким же доступом";
		if($target['Online'] != 0) return "Игрок сейчас в игре. Дождитесь его выхода и повторите";
		return "";
	}

	static public function load($id)
	{
		global $db;
		$rows = $db->rawQuery("SELECT `m`.`member_id`, `m`.`name`, `m`.`Admin`, `m`.`Online`, `m`.`Level`, `m`.`Cash`, `m`.`Bank`, `m`.`DonateMREAL`, `m`.`posts`, `m`.`joined`, `g`.`g_access_cp` FROM `members` `m` LEFT JOIN `groups` `g` ON `g`.`g_id` = `m`.`member_group_id` WHERE `m`.`member_id` = ? LIMIT 1", array((int)$id));
		return $rows ? $rows[0] : null;
	}

	// The search by the number or by a part of the nick
	static public function search($text)
	{
		global $db;
		$select = "SELECT `member_id`, `name`, `Level`, `Admin`, `Online` FROM `members` WHERE ";
		if(ctype_digit($text)) return $db->rawQuery($select . "`member_id` = ?", array((int)$text));
		$mask = "%" . addcslashes($text, "%_\\") . "%";
		return $db->rawQuery($select . "LOWER(`name`) LIKE LOWER(?) ORDER BY `name` LIMIT " . self::SEARCH_LIMIT, array($mask));
	}

	// What the account has. Read again right before the deletion.
	static public function property($id)
	{
		global $db;
		$id = (int)$id;
		$lots = $db->rawQuery("SELECT `ID`, `Model`, `auc_member_id`, `auc_price` FROM `veh_auction` WHERE `Owned` = ?", array($id));
		$cash = $db->rawQuery("SELECT SUM(`c_cash`) AS `total` FROM `cash_back` WHERE `c_member_id` = ?", array($id));
		$codes = $db->rawQuery("SELECT SUM(`money`) AS `total` FROM `dcode` WHERE (`member` = ? AND `give` = 0) OR (`to_id` = ? AND `give` = 1)", array($id, $id));
		$ban = $db->rawQuery("SELECT MAX(`udate`) AS `until` FROM `banlog` WHERE `tid` = ?", array($id));
		return array(
			'house' => self::ids("SELECT `ID` FROM `house` WHERE `Owned` = ?", $id),
			'bizzes' => self::ids("SELECT `ID` FROM `bizzes` WHERE `Owned` = ?", $id),
			'azs' => self::ids("SELECT `id` AS `ID` FROM `bizzes_zapravki` WHERE `Owned` = ?", $id),
			'vehicles' => $db->rawQuery("SELECT `ID`, `Model` FROM `vehicles_player` WHERE `Owned` = ?", array($id)),
			'lots' => $lots,
			'bids' => $db->rawQuery("SELECT `ID`, `Model`, `auc_price` FROM `veh_auction` WHERE `auc_member_id` = ?", array($id)),
			'cash_back' => (int)$cash[0]['total'],
			'codes' => (int)$codes[0]['total'],
			'ban' => (int)$ban[0]['until']
		);
	}

	static private function ids($query, $id)
	{
		global $db;
		return array_column($db->rawQuery($query, array($id)), 'ID');
	}

	// Every page with the form gives a new key. It works once and only for this account.
	static public function newKey($id)
	{
		$_SESSION['delete_keys'][(int)$id] = bin2hex(random_bytes(32));
		return $_SESSION['delete_keys'][(int)$id];
	}

	static public function useKey($id, $key)
	{
		$saved = isset($_SESSION['delete_keys'][(int)$id]) ? $_SESSION['delete_keys'][(int)$id] : "";
		unset($_SESSION['delete_keys'][(int)$id]);
		return is_string($key) && $saved != "" && hash_equals($saved, $key);
	}

	// Returns an empty string or the reason of the refusal
	static public function remove($admin, $id)
	{
		$id = (int)$id;
		$target = self::load($id);
		$refusal = self::refusal($admin, $target);
		if($refusal != "") return $refusal;

		if(self::deletedToday($admin) >= self::DAY_LIMIT) return "За сутки можно удалить не больше " . self::DAY_LIMIT . " аккаунтов";

		$property = self::property($id);
		// The journal is written outside of the transaction: a trace stays even if the deletion breaks off
		$log = self::logStart($admin, $target, $property);
		if(!$log) return "Не удалось записать удаление в журнал, поэтому аккаунт не удалён";

		$forum = ipsRegistry::DB();
		// By default the forum shows its own page and stops the script on an error of the database
		$die = $forum->return_die;
		$forum->return_die = true;
		$forum->error = "";
		try
		{
			self::run($forum, "START TRANSACTION");
			// The game sets the mark at the entrance: from here the player cannot get into the game unnoticed
			$rows = self::run($forum, "SELECT `Online` FROM `members` WHERE `member_id` = " . $id . " FOR UPDATE", true);
			if(!$rows || $rows[0]['Online'] != 0) throw new Exception("the player is in the game");
			self::releaseProperty($forum, $id);
			self::closeAuction($forum, $id);
			$forum->delete('vehicles_player', "Owned=" . $id);
			$forum->delete('cash_back', "c_member_id=" . $id);
			// A code given to a friend belongs to the friend
			$forum->delete('dcode', "(member=" . $id . " AND give=0) OR (to_id=" . $id . " AND give=1)");
			$forum->delete('confirm_link', "c_id=" . $id);
			$forum->delete('site_emails', "member_id=" . $id);
			$forum->delete('likes', "member_id=" . $id . " OR pp_member_id=" . $id);
			self::check($forum);
			// The members row goes here, so after an error above the deletion can be repeated
			if(!IPSMember::remove($id)) throw new Exception("the forum has refused to delete the member");
			self::check($forum);
			self::run($forum, "COMMIT");
		}
		catch(Throwable $error)
		{
			$forum->error = "";
			$forum->query("ROLLBACK");
			error_log("AccountDelete " . $id . ": " . $error->getMessage());
			return self::load($id) ? "Удаление прервано: игрок вошёл в игру или произошла ошибка. Подробности в журнале ошибок PHP" : "Аккаунт удалён, но чистка форума завершилась с ошибкой. Подробности в журнале ошибок PHP";
		}
		finally
		{
			$forum->return_die = $die;
		}
		self::logFinish($admin, $log, $target, $property);
		if(OWNER_EMAIL != "") Letter::send(OWNER_EMAIL, "Удаление аккаунта", Input::html(self::logNote($admin['name'] . " удалил", $target, $property)));
		return "";
	}

	static private function deletedToday($admin)
	{
		global $db;
		$rows = $db->rawQuery("SELECT COUNT(*) AS `total` FROM `admin_logs` WHERE `do` = 'delete_account' AND `member_id` = ? AND `ctime` > ?", array($admin['member_id'], time() - 86400));
		return $rows[0]['total'];
	}

	// An error of any query before this moment
	static private function check($forum)
	{
		if($forum->error != "") throw new Exception($forum->error);
	}

	static private function run($forum, $query, $read = false)
	{
		$forum->query($query);
		self::check($forum);
		$rows = array();
		while($read && $row = $forum->fetch()) $rows[] = $row;
		return $rows;
	}

	// The same values as in the game: OnHouseOwnerChecked, BusinessRelease, GasStationRelease
	static private function releaseProperty($forum, $id)
	{
		$forum->update('house', array('Owned' => -1, 'hCash' => 100), "Owned=" . $id);
		$forum->update('bizzes', array('Owned' => -1, 'Locked' => 0, 'Cash' => 0, 'Products' => 10, 'MaxProducts' => 100, 'Weed' => 100, 'MaxProducts2' => 1000), "Owned=" . $id);
		$station = array('Owned' => -1, 'Cash' => 0, 'Cenapokupki' => 0);
		for($i = 1; $i <= 6; $i++) $station["Colonca{$i}"] = 1244;
		$forum->update('bizzes_zapravki', $station, "Owned=" . $id);
	}

	static private function closeAuction($forum, $id)
	{
		// The lots are read by the same connection that deletes them and stay locked until the end
		$lots = self::run($forum, "SELECT `ID`, `auc_member_id`, `auc_price` FROM `veh_auction` WHERE `Owned` = " . $id . " FOR UPDATE", true);
		foreach($lots as $lot)
		{
			$forum->delete('veh_auction', "ID=" . (int)$lot['ID'] . " AND Owned=" . $id . " AND auc_member_id=" . (int)$lot['auc_member_id'] . " AND auc_price=" . (int)$lot['auc_price']);
			if($forum->getAffectedRows() < 1) throw new Exception("the lot " . (int)$lot['ID'] . " has changed");
			if($lot['auc_member_id'] != 0) $forum->insert('cash_back', array('c_member_id' => (int)$lot['auc_member_id'], 'c_cash' => (int)$lot['auc_price']));
		}
		// The bids of the player: the lot starts again, the previous bid was given back when it was beaten
		$forum->update('veh_auction', array('auc_member_id' => 0, 'auc_price' => 0), "auc_member_id=" . $id);
	}

	static private function logNote($start, $target, $property)
	{
		return $start . " аккаунт " . $target['name'] . " (№ " . $target['member_id'] . ")."
			. " Дома: " . self::numbers($property['house']) . ". Бизнесы: " . self::numbers($property['bizzes']) . ". АЗС: " . self::numbers($property['azs'])
			. ". Транспорт: " . count($property['vehicles']) . ". Лоты: " . count($property['lots']) . "."
			. " Деньги: " . (int)$target['Cash'] . " / " . (int)$target['Bank'] . ". Донат: " . (int)$target['DonateMREAL'] . ".";
	}

	static public function numbers($ids)
	{
		return $ids ? implode(", ", $ids) : "нет";
	}

	static private function logStart($admin, $target, $property)
	{
		global $db;
		return $db->insert('admin_logs', array(
			'member_id' => $admin['member_id'],
			'ctime' => time(),
			'note' => self::logNote($admin['name'] . " начал удалять", $target, $property),
			'ip_address' => $_SERVER['REMOTE_ADDR'],
			'appcomponent' => 'members',
			'module' => 'members',
			'section' => 'members',
			'do' => 'delete_account'
		));
	}

	static private function logFinish($admin, $log, $target, $property)
	{
		global $db;
		$db->where('id', $log);
		$db->update('admin_logs', array('note' => self::logNote($admin['name'] . " удалил", $target, $property)));
	}

	static public function journal()
	{
		global $db;
		return $db->rawQuery("SELECT `ctime`, `note`, `ip_address` FROM `admin_logs` WHERE `do` = ? ORDER BY `id` DESC LIMIT " . self::LOG_LIMIT, array('delete_account'));
	}
}
