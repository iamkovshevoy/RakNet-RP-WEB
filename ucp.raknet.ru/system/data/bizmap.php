<?php
require(__DIR__ . "/script.php");

$products = $db->join("members m", "b.Owned=m.member_id", "LEFT");
$products = $db->get ("bizzes b", null, "b.ID, b.Owned, m.member_id, m.name, b.Message, b.EnterProdPrice, b.EntranceX, b.EntranceY, b.EntranceZ, b.EntranceCost, b.BuyPrice, b.Products, b.MaxProducts, b.Klass, b.Gorod");

save_file("biz.json", json_encode($products) . "\n");

$products1 = $db->join("members m", "b.Owned=m.member_id", "LEFT");
$products1 = $db->get ("bizzes_zapravki b", null, "b.id, b.Owned, b.Message, b.Fill_X, b.Fill_Y, b.Fill_Z, m.member_id, m.name, b.Cena, b.Cena_Fuell_1, b.Cenapokupki, b.b2ObKolicestvo, b.Gorod");

save_file("fillbiz.json", json_encode($products1) . "\n");

$products2 = $db->join("members m", "h.Owned=m.member_id", "LEFT");
$products2 = $db->get ("house h", null, "h.ID, h.Owned, m.member_id, m.name, h.Entrancex, h.Entrancey, h.Value, h.Klass, h.Comnat, h.Itajey, h.Gorod, h.Garaj");

save_file("house.json", json_encode($products2) . "\n");