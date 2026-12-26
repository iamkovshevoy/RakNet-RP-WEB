<?php
// Start of the cron scripts. They are run from the command line only: the queries are heavy.
if(PHP_SAPI !== "cli")
{
	http_response_code(404);
	exit;
}
require(dirname(__DIR__) . "/base.php");
ini_set("display_errors", "1");

// The map must never read a half of a file: it is written aside and then takes the place of the old one
function save_file($name, $data)
{
	$temporary = $name . ".tmp";
	if(file_put_contents($temporary, $data) === false || !rename($temporary, $name)) throw new RuntimeException("Cannot write " . $name);
}
