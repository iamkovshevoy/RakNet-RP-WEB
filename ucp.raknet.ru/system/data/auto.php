<?php
// Writes the R-Shop catalogue (auto.json with full prices, auto1.json with sale prices) to the current folder,
// like the other scripts here. Run it after a change of prices in veh_rub or veh_rubax.
define("RUCP", true);
define("MYSQL_PATH", "/home/webuser/domains/ucp.raknet.ru/");
require(MYSQL_PATH . "system/mysql/mysql.php");
require(MYSQL_PATH . "config/shopcars.php");

$db = new MysqliDb('127.0.0.1', 'DB_USER', 'DB_PASSWORD', 'DB_NAME');

foreach(array('auto.json' => 'veh_rub', 'auto1.json' => 'veh_rubax') as $file => $table)
{
	$cars = array();
	foreach($db->get($table) as $row)
	{
		if(!isset($shopcars[$row['model']])) continue;
		$cars[] = array('model' => (int)$row['model'], 'klass' => 15, 'price' => (int)$row['price']) + $shopcars[$row['model']];
	}
	file_put_contents($file, json_encode($cars));
}
