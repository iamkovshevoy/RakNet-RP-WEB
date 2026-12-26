<?php
if(!defined('RUCP')) die("Hacking attempt!");

// The entrance to the panel: the code from the letter and the security code. It belongs to one account
// and is void after a pause, after a change of the security code or when the forum account is another one.
class AdminAuth
{
	const PAUSE = 1800;
	const LONGEST = 28800;
	const LETTER_TIME = 600;

	static private function mark($member)
	{
		return hash("sha256", (int)$member['member_id'] . ":" . $member['code'] . ":" . $member['member_login_key']);
	}

	static public function check($member)
	{
		if(!$member['member_id'] || $member['Admin'] <= 0 || empty($_SESSION['admin'])) return false;
		$auth = $_SESSION['admin'];
		if(!hash_equals(self::mark($member), $auth['mark']) || time() - $auth['last'] > self::PAUSE || time() - $auth['start'] > self::LONGEST)
		{
			unset($_SESSION['admin']);
			return false;
		}
		$_SESSION['admin']['last'] = time();
		return true;
	}

	static public function allowed($member, $section)
	{
		return isset(SECTION_LEVELS[$section]) && $member['Admin'] >= SECTION_LEVELS[$section];
	}

	// Returns an empty string or the reason why the letter was not sent
	static public function sendLetter($member)
	{
		$id = $member['member_id'];
		if(Attempts::blocked("admin_letter", $id, 1, 60)) return "Письмо с кодом уже отправлено. Обновите страницу через минуту, чтобы получить новое";
		if(Attempts::blocked("admin_letter", $id, 10, 3600)) return "Слишком много писем. Повторите через час";
		Attempts::add("admin_letter", $id);
		$code = Letter::code(6);
		$_SESSION['letter'] = array("id" => (int)$id, "code" => $code, "time" => time());
		Letter::send($member['email'], "Вход в админ-панель", "Код доступа: {$code}<br />Код действует 10 минут.");
		return "";
	}

	static public function hasLetter($member)
	{
		return isset($_SESSION['letter']) && $_SESSION['letter']['id'] === (int)$member['member_id'] && time() - $_SESSION['letter']['time'] <= self::LETTER_TIME;
	}

	static public function enter($member, $letter, $code)
	{
		$valid = self::hasLetter($member) && hash_equals($_SESSION['letter']['code'], $letter);
		$valid = hash_equals((string)$member['code'], $code) && (string)$member['code'] !== "" && $valid;
		unset($_SESSION['letter']);
		if(!$valid)
		{
			Attempts::add("admin", $member['member_id']);
			return false;
		}
		session_regenerate_id(true);
		$_SESSION['admin'] = array("mark" => self::mark($member), "start" => time(), "last" => time());
		Attempts::clear("admin", $member['member_id']);
		self::log($member, "panel_login", $member['name'] . " вошёл в админ-панель");
		return true;
	}

	// The journal of the panel is kept together with the journal of the forum. Returns the number of the record.
	static public function log($admin, $do, $note)
	{
		global $db;
		return $db->insert("admin_logs", array(
			"member_id" => $admin['member_id'],
			"ctime" => time(),
			"note" => $note,
			"ip_address" => $_SERVER['REMOTE_ADDR'],
			"appcomponent" => "members",
			"module" => "members",
			"section" => "members",
			"do" => $do
		));
	}
}
