<?php
// Writes the R-Shop catalogue (auto.json with full prices, auto1.json with sale prices) to the current folder,
// like the other scripts here. Run it after a change of prices in veh_rub or veh_rubax.
require(__DIR__ . "/script.php");
require(ROOT_DIR . "/config/shopcars.php");

foreach(array('auto.json' => 'veh_rub', 'auto1.json' => 'veh_rubax') as $file => $table)
{
	$cars = array();
	foreach($db->get($table) as $row)
	{
		if(!isset($shopcars[$row['model']])) continue;
		$cars[] = array('model' => (int)$row['model'], 'klass' => 15, 'price' => (int)$row['price']) + $shopcars[$row['model']];
	}
	save_file($file, json_encode($cars));
}
