<?php
$directory = realpath ( dirname ( __FILE__ ) );
$document_root =  $_SERVER['DOCUMENT_ROOT'];
$base_url = ( isset ( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] == 'on' ? 'https' : 'http' ) . '://' . $_SERVER['HTTP_HOST'];
if( strpos ( $directory , $document_root ) === 0 ) $base_url .= str_replace ( DIRECTORY_SEPARATOR , '/' , substr ( $directory , strlen ( $document_root ) ) );
defined ( "APP_URL" ) ? null : define ( "APP_URL" , str_replace ( "/map" , "" , $base_url ) );
$url = APP_URL;
defined("template") ? null : define("template", "template/raknet/");

define("RUCP", true);
define("ROOT_DIR", dirname(__DIR__));
require(ROOT_DIR . "/system/config.php");
$namebiz = "";
$house = json_decode((string)@file_get_contents(DATA_PATH . "house.json"), true);
$house = (array)$house;

$paramaaa = 0;

for($i = 0; $i < count($house); $i++)
{
	switch($house[$i]['Gorod'])
	{
		case 1:	$city = "Los Santos"; break;
		case 2:	$city = "San Fierro"; break;
		case 3:	$city = "Las Venturas"; break;
	}
	switch($house[$i]['Klass'])
	{
		case 0: $class = "Эконом"; break;
		case 1: $class = "Эконом +"; break;
		case 2: $class = "Средний"; break;
		case 3: $class = "Люкс"; break;
		case 4: $class = "Де люкс"; break;
	}
	switch($house[$i]['Garaj']) 
	{
		case 0: $garage = "<font style='color: #ff2400;'>Отсутствует</font>"; break;
		case 1: $garage = "<font style='color: #3caa3c;'>Есть</font>"; break;
	}
	if($paramaaa == 0)
	{
		if($house[$i]['name'] == "")
		{
			$namebiz .= "AddLocation('{$url}/" . template . "img/icons/31.png',{$house[$i]['Entrancex']},{$house[$i]['Entrancey']},\"<h3><b>Дом продаётся.</b></h3><b>Цена:</b> {$house[$i]['Value']}<font color='green'> $</font><br><b>Класс:</b> {$class}<br><b>Комнат:</b> {$house[$i]['Comnat']}<br><b>Гараж:</b> {$garage}<br><b>Этажей:</b> {$house[$i]['Itajey']}<br><b>Номер дома:</b> {$house[$i]['ID']}<br><b>Город:</b> {$city}\");\n";
		}
		else
		{
			$namebiz .= "AddLocation('{$url}/" . template . "img/icons/32.png',{$house[$i]['Entrancex']},{$house[$i]['Entrancey']},\"<h3><b>Дом занят.</b></h3><b>Класс:</b> {$class}<br><b>Комнат:</b> {$house[$i]['Comnat']}<br><b>Гараж:</b> {$garage}<br><b>Этажей:</b> {$house[$i]['Itajey']}<br><b>Номер дома:</b> {$house[$i]['ID']}<br><b>Город:</b> {$city}\");\n";
		}
	}
}
require(dirname(__FILE__) . "/view.php");
