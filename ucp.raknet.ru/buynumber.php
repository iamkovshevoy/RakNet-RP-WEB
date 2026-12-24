<?php
session_start();
error_reporting (-1);
ini_set("display_errors", -1);
header("Content-Type: text/html; charaset=UTF-8");

define("RUCP", true);
define("ROOT_DIR", dirname(__FILE__));
define("FORUM_PATH", "/home/webuser/domains/forum.raknet.ru/");
define("IPS_ENFORCE_ACCESS", true);
require(FORUM_PATH . "admin/api/member/api_member_login.php");
$ipbMemberLoginApi = new apiMemberLogin();
$ipbMemberLoginApi->init();
$member = $ipbMemberLoginApi->getMember();
require(ROOT_DIR . "/system/code.php");

if($member['member_id'] && SecurityCode::isConfirmed($member))
{
	require(ROOT_DIR . "/system/mysql/mysql.php");
	require(ROOT_DIR . "/system/models/OtherModels.php");
	$db = new MysqliDb('127.0.0.1', 'DB_USER', 'DB_PASSWORD', 'DB_NAME');
	
	$number = isset($_POST['number']) ? $_POST['number'] : null;
	$number = (int)$number;
	$number = ltrim($number, '0');
	
	$pnumber = $db->where('Pnumber', $number);
	$pnumber = $db->getOne('members');
	
	$price = Param::numberPrice($number);
	$money = $member['DonateMREAL']-$price;
	if($number == "")
	{
		echo "0";
	}
	elseif(strlen($number) < 4 || strlen($number) > 8)
	{
		echo "1";
	}
	elseif($member['DonateMREAL'] < $price)
	{
		echo "2";
	}
	elseif($member['Online'] > 0)
	{
		echo "3";
	}
	elseif($number == $pnumber['Pnumber'] || Param::isServiceNumber($number))
	{
		echo "4";
	}
	else
	{
		$data = array(
			'Pnumber' => $number,
			'DonateMREAL' => $money
		);
		$update = $db->where('member_id', $member['member_id']);
		$update = $db->update('members', $data);
		$vdata = array(
			'userid' => $member['member_id'],
			'name' => $member['name'],
			'time' => time(),
			'item' => 7
		);
		$insert = $db->insert('rshop', $vdata);
		echo "5";
	}
}