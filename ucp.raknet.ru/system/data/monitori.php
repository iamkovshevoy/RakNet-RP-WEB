<?php
require(__DIR__ . "/script.php");

// The order on the main page: all, the jobs 1, 4, 3, 2 and the jobs from 50
$rows = $db->rawQuery("SELECT COUNT(*) AS `total`, SUM(`Job` = 1) AS `job1`, SUM(`Job` = 4) AS `job4`, SUM(`Job` = 3) AS `job3`, SUM(`Job` = 2) AS `job2`, SUM(`Job` >= 50) AS `other` FROM `members` WHERE `Online` = 1");
save_file("monitori.txt", json_encode(array_map("intval", array_values($rows[0]))));
