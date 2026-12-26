<?php
if(!defined('RUCP')) die("Hacking attempt!");

// Values of a request. An array sent instead of a string becomes an empty string.
class Input
{
	static public function post($name)
	{
		return isset($_POST[$name]) && is_string($_POST[$name]) ? $_POST[$name] : "";
	}

	static public function get($name)
	{
		return isset($_GET[$name]) && is_string($_GET[$name]) ? $_GET[$name] : "";
	}

	// Text of a player inside of HTML. Braces are encoded too: the template would take them for its own tags.
	static public function html($text)
	{
		return str_replace(array("{", "}"), array("&#123;", "&#125;"), htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8"));
	}

	// Mask of LIKE for a part of a nick
	static public function mask($text)
	{
		return "%" . addcslashes($text, "%_\\") . "%";
	}
}

// Key of the session. It is sent with every form and script, so another site cannot act for the player.
class Token
{
	static public function get()
	{
		if(empty($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(32));
		return $_SESSION['token'];
	}

	static public function field()
	{
		return "<input type=\"hidden\" name=\"token\" value=\"" . self::get() . "\">";
	}

	static public function check()
	{
		$sent = Input::post("token");
		if($sent == "" && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) $sent = $_SERVER['HTTP_X_CSRF_TOKEN'];
		return $_SERVER['REQUEST_METHOD'] == "POST" && $sent != "" && hash_equals(self::get(), $sent);
	}

	static public function required()
	{
		if(self::check()) return;
		http_response_code(403);
		exit;
	}
}

// Failed attempts are counted in the database: a new session does not reset them
class Attempts
{
	const LIMIT = 5;
	const PERIOD = 900;

	static public function blocked($kind, $who, $limit = self::LIMIT, $period = self::PERIOD)
	{
		global $db;
		$rows = $db->rawQuery("SELECT COUNT(*) AS `total` FROM `site_attempts` WHERE `kind` = ? AND `who` = ? AND `time` > ?", array($kind, (string)$who, time() - $period));
		return $rows[0]['total'] >= $limit;
	}

	static public function add($kind, $who)
	{
		global $db;
		$db->rawQuery("DELETE FROM `site_attempts` WHERE `time` < ?", array(time() - 86400));
		$db->rawQuery("INSERT INTO `site_attempts` (`kind`, `who`, `time`) VALUES (?, ?, ?)", array($kind, (string)$who, time()));
	}

	static public function clear($kind, $who)
	{
		global $db;
		$db->rawQuery("DELETE FROM `site_attempts` WHERE `kind` = ? AND `who` = ?", array($kind, (string)$who));
	}
}

class Letter
{
	static public function send($email, $subject, $message)
	{
		$message .= "<br />Дата: " . date("d.m.Y в H:i") . "<br />IP: " . $_SERVER['REMOTE_ADDR'];
		$headers = "Content-type: text/html; charset=utf-8\r\nMIME-Version: 1.0\r\nFrom: RakNet Role Play <" . MAIL_FROM . ">";
		return mail($email, "=?UTF-8?B?" . base64_encode($subject) . "?=", $message, $headers);
	}

	// Digits of a security code: they are typed with the buttons of the page
	static public function code($length)
	{
		$code = "";
		for($i = 0; $i < $length; $i++) $code .= random_int(0, 9);
		return $code;
	}
}
