<?php
// Settings, database and shared classes. Enough for the payment notifications and the cron scripts;
// the pages and the actions of the cabinet start with start.php.
defined("RUCP") ? null : define("RUCP", true);
define("ROOT_DIR", dirname(__DIR__));
require(ROOT_DIR . "/system/config.php");

function site_errors()
{
	error_reporting(E_ALL);
	ini_set("display_errors", "0");
	ini_set("log_errors", "1");
	set_exception_handler(function($error)
	{
		// The text can hold the query and the settings, so it goes only to the log
		error_log(get_class($error) . ": " . $error->getMessage() . " in " . $error->getFile() . ":" . $error->getLine());
		if(!headers_sent()) http_response_code(500);
		echo "Произошла ошибка. Попробуйте позже.";
	});
}
site_errors();
date_default_timezone_set("Europe/Moscow");

require(ROOT_DIR . "/system/mysql/mysql.php");
require(ROOT_DIR . "/system/security.php");

$db = new MysqliDb(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
