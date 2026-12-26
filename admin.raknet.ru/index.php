<?php
require(__DIR__ . "/system/start.php");
require(ROOT_DIR . "/system/auth.php");
require(ROOT_DIR . "/system/template.php");

if(!$member['member_id'] || $member['Admin'] <= 0)
{
	http_response_code(404);
	require("template/raknet/notfound.php");
	exit;
}
$entered = AdminAuth::check($member);
$style = new template($entered ? "template/raknet/main.tpl" : "template/raknet/lock.tpl");
// The first of all: the keys of the template inside of the text of players must not turn into the token
$style->content("{token}", Token::get());
require(ROOT_DIR . "/system/app.php");
new App;
require(ROOT_DIR . "/config/init.php");
$style->content("{url}", ADMIN_URL);
$style->content("{forum}", FORUM_URL);
$style->content("{template}", template);
$style->content("{copyright}", "2012 - " . date("Y"));
$style->content("{project}", project);
$style->content("{key}", keywords);

$style->parse();
