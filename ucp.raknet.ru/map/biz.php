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
$biz = json_decode((string)@file_get_contents(DATA_PATH . "biz.json"), true);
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
	$bizmsg = str_replace(array("\\", "\r", "\n"), array("&#92;", "", " "), htmlspecialchars($biz[$i]['Message'], ENT_QUOTES, "UTF-8"));
	switch($biz[$i]['Klass'])
	{
		case 0:
		{
			$icon = $url . "/" . template . "img/icons/10.png";
			if($paramaaa == 0)
			{
				if($biz[$i]['name'] == "")
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Бургершот - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена: {$biz[$i]['BuyPrice']} <font color='green'>$</font><br />Город: {$city}\");\n";
				}
				else
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Бургершот - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена за вход: {$biz[$i]['EntranceCost']} <font color='green'>$</font><br />Цена закупки продуктов: {$biz[$i]['EnterProdPrice']} <font color='green'>$</font><br /> Продуктов: {$biz[$i]['Products']} / {$biz[$i]['MaxProducts']}<br />Город: {$city}\");\n";
				}
			}
		}
		break;
		case 1:
		{
			$icon = $url . "/" . template . "img/icons/29.png";
			if($paramaaa == 0)
			{
				if($biz[$i]['name'] == "")
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Пиццерия - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена: {$biz[$i]['BuyPrice']} <font color='green'>$</font><br />Город: {$city}\");\n";
				}
				else
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Пиццерия - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена за вход: {$biz[$i]['EntranceCost']} <font color='green'>$</font><br />Цена закупки продуктов: {$biz[$i]['EnterProdPrice']} <font color='green'>$</font><br /> Продуктов: {$biz[$i]['Products']} / {$biz[$i]['MaxProducts']}<br />Город: {$city}\");\n";
				}
			}
		}
		break;
		case 2:
		{
			$icon = $url . "/" . template . "img/icons/50.png";
			if($paramaaa == 0)
			{
				if($biz[$i]['name'] == "")
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Закусочная - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена: {$biz[$i]['BuyPrice']} <font color='green'>$</font><br />Город: {$city}\");\n";
				}
				else
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Закусочная - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена за вход: {$biz[$i]['EntranceCost']} <font color='green'>$</font><br />Цена закупки продуктов: {$biz[$i]['EnterProdPrice']} <font color='green'>$</font><br /> Продуктов: {$biz[$i]['Products']} / {$biz[$i]['MaxProducts']}<br />Город: {$city}\");\n";
				}
			}
		}
		break;
		case 3:
		{
			$icon = $url . "/" . template . "img/icons/38.png";
			if($paramaaa == 0)
			{
				if($biz[$i]['name'] == "")
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Магазин - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена: {$biz[$i]['BuyPrice']} <font color='green'>$</font><br />Город: {$city}\");\n";
				}
				else
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Магазин - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена за вход: {$biz[$i]['EntranceCost']} <font color='green'>$</font><br />Цена закупки продуктов: {$biz[$i]['EnterProdPrice']} <font color='green'>$</font><br /> Продуктов: {$biz[$i]['Products']} / {$biz[$i]['MaxProducts']}<br />Город: {$city}\");\n";
				}
			}
		}
		break;
		case 4:
		{
			$icon = $url . "/" . template . "img/icons/49.png";
			if($paramaaa == 0)
			{
				if($biz[$i]['name'] == "")
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Клуб - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена: {$biz[$i]['BuyPrice']} <font color='green'>$</font><br />Город: {$city}\");\n";
				}
				else
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Клуб - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена за вход: {$biz[$i]['EntranceCost']} <font color='green'>$</font><br />Цена закупки продуктов: {$biz[$i]['EnterProdPrice']} <font color='green'>$</font><br /> Продуктов: {$biz[$i]['Products']} / {$biz[$i]['MaxProducts']}<br />Город: {$city}\");\n";
				}
			}
		}
		break;
		case 5:
		case 6:
		case 7:
		case 8:
		case 9:
		case 10:
		{
			$icon = $url . "/" . template . "img/icons/56.png";
			if($paramaaa == 0)
			{
				if($biz[$i]['name'] == "")
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Ферма - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />Цена: {$biz[$i]['BuyPrice']} <font color='green'>$</font><br />Город: {$city}\");\n";
				}
				else
				{
					$namebiz .= "AddLocation('{$icon}',{$biz[$i]['EntranceX']},{$biz[$i]['EntranceY']},\"<center>Бизнес - Ферма - № {$biz[$i]['ID']}</center><br />Название: {$bizmsg}<br />За 1 ящик урожая: {$biz[$i]['EntranceCost']} <font color='green'>$</font><br />Цена закупки семян: {$biz[$i]['EnterProdPrice']} <font color='green'>$</font><br /> Семян на складе: {$biz[$i]['Products']} / {$biz[$i]['MaxProducts']}<br />Город: {$city}\");\n";
				}
			}
		}
		break;
	}
}
require(dirname(__FILE__) . "/view.php");
