<?php
// Start of the pages and the actions: the session, the account of the forum and the database
require(__DIR__ . "/base.php");

ini_set("session.use_strict_mode", "1");
session_set_cookie_params(array("path" => "/", "httponly" => true, "samesite" => "Lax", "secure" => SITE_SCHEME == "https"));
session_start();

header("Content-Type: text/html; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: same-origin");

define("IPS_ENFORCE_ACCESS", true);
require(FORUM_PATH . "admin/api/member/api_member_login.php");
$ipbMemberLoginApi = new apiMemberLogin();
$ipbMemberLoginApi->init();
$member = $ipbMemberLoginApi->getMember();

// The forum changes both
site_errors();
date_default_timezone_set("Europe/Moscow");
