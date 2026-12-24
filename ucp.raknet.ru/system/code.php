<?php
if(!defined('RUCP')) die("Hacking attempt!");

// The security code is asked once per browser session, after the login
class SecurityCode
{
	static public function isConfirmed($member)
	{
		if((string)$member['code'] === "") return true;
		return isset($_SESSION['code']) && $_SESSION['code'] === self::mark($member['member_id'], $member['code']);
	}

	static public function confirm($member_id, $code)
	{
		$_SESSION['code'] = self::mark($member_id, $code);
	}

	// Another player or a changed code makes the confirmation void
	static private function mark($member_id, $code)
	{
		return sha1((int)$member_id . ":" . $code);
	}
}
