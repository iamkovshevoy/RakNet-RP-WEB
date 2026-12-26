<?php
require(__DIR__ . "/script.php");

$player = $db->rawQuery("SELECT `member_id`, `name`, `Level`, `Char`, `Job`, `Member`, `Rank` FROM `members` WHERE `Online` = ?", array(1));
save_file("online.json", json_encode($player) . "\n");
