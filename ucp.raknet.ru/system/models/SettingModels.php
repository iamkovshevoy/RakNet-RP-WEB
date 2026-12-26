<?php
if(!defined('RUCP')) die("Hacking attempt!");

class Setting
{
	const LINK_TIME = 3600;
	const LETTERS_PER_HOUR = 3;

	// Sends the link for the reset of the security code. Returns the text for the page.
	static public function forgot($member)
	{
		global $db;
		if($member['Online'] != 0) return self::alert("danger", "Ваш персонаж находится в игре.");
		if((string)$member['code'] === "") return self::alert("info", "Код безопасности на вашем аккаунте не включён.");

		$wait = AccountEmail::wait($member);
		if($wait > 0) return self::alert("danger", "Почта аккаунта недавно изменилась. Для защиты аккаунта сброс кода будет доступен " . date("d.m.Y в H:i", time() + $wait) . ".");
		if(Attempts::blocked("forgot", $member['member_id'], self::LETTERS_PER_HOUR, 3600)) return self::alert("danger", "Вы уже запросили несколько писем. Проверьте почту или повторите через час.");
		Attempts::add("forgot", $member['member_id']);

		// The database keeps only the hash: the link cannot be restored from it. A new link replaces the old one.
		$key = bin2hex(random_bytes(32));
		$db->rawQuery("REPLACE INTO `confirm_link` (`c_id`, `c_hash`, `c_ip`, `c_time`) VALUES (?, ?, ?, ?)", array($member['member_id'], hash("sha256", $key), $_SERVER['REMOTE_ADDR'], time()));
		Letter::send($member['email'], "Сброс кода безопасности", "Привет {$member['name']}.<br />Вы сделали запрос на сброс кода безопасности.<br />Ссылка действует один час: <a href=\"" . UCP_URL . "/confirm/{$key}\">сбросить</a><br />Если это были не вы, смените пароль.");
		return self::alert("info", "На ваш электронный адрес отправлено сообщение с ссылкой о подтверждении действия.");
	}

	static public function confirm($member, $key)
	{
		global $db;
		if($member['Online'] != 0) return self::alert("danger", "Ваш персонаж находится в игре.");
		if($key == "") return self::alert("danger", "Неверные параметры.");

		// Only the own code, only once and only with a fresh link
		$db->rawQuery("DELETE FROM `confirm_link` WHERE `c_id` = ? AND `c_hash` = ? AND `c_time` > ?", array($member['member_id'], hash("sha256", $key), time() - self::LINK_TIME));
		if($db->count < 1) return self::alert("danger", "Ссылка неверная или устарела. Запросите новую.");

		self::newCode($member, "Вы сбросили код безопасности");
		return self::alert("success", "На ваш электронный адрес отправлен новый код безопасности.");
	}

	static public function newCode($member, $text)
	{
		global $db;
		$code = Letter::code(8);
		$db->where("member_id", $member['member_id']);
		$db->update("members", array("code" => $code));
		Attempts::clear("code", $member['member_id']);
		AccountEmail::trust($member);
		Letter::send($member['email'], "Смена кода безопасности", "Привет {$member['name']}.<br />{$text}<br />Новый код безопасности: {$code}");
		return $code;
	}

	// All other devices have to sign in again
	static public function closeSessions($member_id)
	{
		IPSMember::save($member_id, array("core" => array("member_login_key" => IPSMember::generateAutoLoginKey())));
		ipsRegistry::DB()->delete("sessions", "member_id=" . (int)$member_id);
	}

	static public function alert($type, $text)
	{
		return "<div class=\"alert alert-{$type}\">{$text}</div>";
	}
}

// The security code protects from those who know the password, but the forum changes the e-mail by the password alone.
// So after a change of the address the code can be reset only after a few days, and the old address gets a letter.
class AccountEmail
{
	const WAIT = 259200;

	static public function trust($member)
	{
		self::write($member, 0);
	}

	// How many seconds are left until the reset
	static public function wait($member)
	{
		global $db;
		$rows = $db->rawQuery("SELECT `email`, `since` FROM `site_emails` WHERE `member_id` = ?", array($member['member_id']));
		if($rows && $rows[0]['email'] === $member['email']) return max(0, $rows[0]['since'] + self::WAIT - time());

		self::write($member, time());
		if($rows) Letter::send($rows[0]['email'], "Почта аккаунта изменилась", "Привет {$member['name']}.<br />На вашем аккаунте сменили почту и попросили сбросить код безопасности.<br />Если это были не вы, срочно смените пароль на форуме и обратитесь к администрации.");
		return self::WAIT;
	}

	static private function write($member, $since)
	{
		global $db;
		$db->rawQuery("REPLACE INTO `site_emails` (`member_id`, `email`, `since`) VALUES (?, ?, ?)", array($member['member_id'], $member['email'], $since));
	}
}
