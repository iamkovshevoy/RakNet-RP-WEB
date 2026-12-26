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
$biz = json_decode((string)@file_get_contents(DATA_PATH . "fillbiz.json"), true);
$biz = (array)$biz;

$paramaaa = 0;

for($i = 0; $i < count($biz); $i++)
{
	switch($biz[$i]['Gorod'])
	{
		case 0:	$city = "Los Santos"; break;
		case 1:	$city = "San Fierro"; break;
		case 2:	$city = "Las Venturas"; break;
	}
	$message = str_replace(array("\\", "\r", "\n"), array("&#92;", "", " "), htmlspecialchars($biz[$i]['Message'], ENT_QUOTES, "UTF-8"));
	if($paramaaa == 0)
	{
		if($biz[$i]['name'] == "")
		{
			$namebiz .= "AddLocation('{$url}/" . template . "img/icons/47.png',{$biz[$i]['Fill_X']},{$biz[$i]['Fill_Y']},\"<h3>Бизнес - АЗС - № {$biz[$i]['id']}</h3><br><b>Название:</b> {$message}<br><b>Цена:</b>{$biz[$i]['Cena']}<font color='green'>$</font><br><b>Город:</b>{$city}\");";
		}
		else
		{
			$namebiz .= "AddLocation('{$url}/" . template . "img/icons/47.png',{$biz[$i]['Fill_X']},{$biz[$i]['Fill_Y']},\"<h3>Бизнес - АЗС - № {$biz[$i]['id']}</h3><br><b>Название:</b> {$message}<br><b>Цена за литр:</b> {$biz[$i]['Cena_Fuell_1']}<font color='green'>$</font><br><b>Цена за ввоз бензина:</b> {$biz[$i]['Cenapokupki']}<font color='green'>$</font><br><b>Кол-во топлива на АЗС:</b> {$biz[$i]['b2ObKolicestvo']}<br><b>Город:</b> {$city}\");";
		}
	}
}
require(dirname(__FILE__) . "/view.php");
