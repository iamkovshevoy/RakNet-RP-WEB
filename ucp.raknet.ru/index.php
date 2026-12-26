<?php
require(__DIR__ . "/system/start.php");
require(ROOT_DIR . "/system/template.php");

$style = new template("template/raknet/main.tpl");
// The first of all: the keys of the template inside of the text of players must not turn into the token
$style->content("{token}", Token::get());
require(ROOT_DIR . "/system/app.php");
new App;
require(ROOT_DIR . "/config/init.php");
$style->content("{url}", APP_URL);
$style->content("{forum}", FORUM_URL);
$style->content("{template}", template);
$style->content("{copyright}", "2012 - " . date("Y"));
$style->content("{project}", project);
$style->content("{key}", keywords);

$style->parse();
