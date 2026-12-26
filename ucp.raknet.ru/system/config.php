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
define("DATA_PATH", "/home/webuser/"); // files of the map and the monitoring, the log of the payments: outside of the site

// Sender of the letters
define("MAIL_FROM", "support@raknet.ru");
