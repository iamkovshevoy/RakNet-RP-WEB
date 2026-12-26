<?php
// All settings that depend on the server
if(!defined('RUCP')) die("Hacking attempt!");

// Database, the same for the game, the forum and the sites
define("DB_HOST", "127.0.0.1");
define("DB_PORT", 3306);
define("DB_USER", "DB_USER");
define("DB_PASS", "DB_PASSWORD");
define("DB_NAME", "DB_NAME");

// Change to "https" when the certificates of all the addresses below are installed
define("SITE_SCHEME", "http");
define("UCP_URL", SITE_SCHEME . "://ucp.raknet.ru");
define("ADMIN_URL", SITE_SCHEME . "://admin.raknet.ru");
define("FORUM_URL", SITE_SCHEME . "://forum.raknet.ru");

// Folders, with a slash at the end
define("FORUM_PATH", "/home/webuser/domains/forum.raknet.ru/");

// Sender of the letters
define("MAIL_FROM", "support@raknet.ru");

// Gets a letter about every deleted account. An empty string: no letters.
define("OWNER_EMAIL", "");

// The lowest level of the administrator for every section
define("SECTION_LEVELS", array(
	"index" => 1,
	"getban" => 1,
	"getinfo" => 1,
	"user" => 1,
	"bio" => 1,
	"param" => 6 // deletion of accounts, not lower than AccountDelete::ADMIN_LEVEL
));
