<?php
// Start of an action that a script of the page calls: only for a player who has entered the code, and only from our page
require(__DIR__ . "/start.php");
require(ROOT_DIR . "/config/names.php");
require(ROOT_DIR . "/system/code.php");
require(ROOT_DIR . "/system/models/OtherModels.php");
require(ROOT_DIR . "/system/models/PlayerModels.php");

Token::required();
if(!$member['member_id'] || !SecurityCode::isConfirmed($member))
{
	http_response_code(403);
	exit;
}
$url = UCP_URL;
