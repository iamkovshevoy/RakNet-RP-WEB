<?php
// Start of an action that a script of the page calls
require(__DIR__ . "/start.php");
require(ROOT_DIR . "/system/auth.php");
Token::required();

function action_section($section)
{
	global $member;
	if(AdminAuth::check($member) && AdminAuth::allowed($member, $section)) return;
	http_response_code(403);
	exit;
}
