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
	$db = new MysqliDb('127.0.0.1', 'DB_USER', 'DB_PASSWORD', 'DB_NAME');
	
	$radio = isset($_POST['radio']) ? $_POST['radio'] : false;
	$radio = (int)$radio;
	
	$cost = isset($_POST['cost']) ? $_POST['cost'] : false;
	$cost = (int)$cost;
	
	$query = $db->where('ID', $radio);
	$query = $db->getOne('veh_auction');
	if(!$query)
	{
		echo "1";
	}
	else
	{
		if($query['auc_member_id'] == 0)
		{
			$price = $query['auc_start'];
		}
		else
		{
			$price = $query['auc_price'];
		}
		
		if($query['Owned'] == $member['member_id'])
		{
			echo "2";
		}
		else
		{
			if($member['Online'] > 0)
			{
				echo "3";
			}
			else
			{
				if($query['auc_member_id'] == $member['member_id'])
				{
					echo "4";
				}
				else
				{
					if($member['Cash'] < $cost)
					{
						echo "5";
					}
					else
					{
						if($cost < $price)
						{
							echo "6";
						}
						else
						{
							if($cost == $price)
							{
								echo "7";
							}
							else
							{
								// The balance and the lot are compared once more: another request could have changed them.
								$db->where('member_id', $member['member_id']);
								$db->where('Cash', $member['Cash']);
								$db->where('Online', 0);
								$db->update('members', array('Cash' => $member['Cash']-$cost));
								if($db->count < 1) echo "3";
								else
								{
									$db->where('ID', $query['ID']);
									$db->where('auc_member_id', $query['auc_member_id']);
									$db->where('auc_price', $query['auc_price']);
									$db->update('veh_auction', array('auc_member_id' => $member['member_id'], 'auc_price' => $cost));
									if($db->count < 1)
									{
										$db->insert('cash_back', array('c_member_id' => $member['member_id'], 'c_cash' => $cost));
										echo "1";
									}
									else
									{
										if($query['auc_member_id'] != 0)
										{
											$db->insert('cash_back', array('c_member_id' => $query['auc_member_id'], 'c_cash' => $query['auc_price']));
										}
										echo "8";
									}
								}
							}
						}
					}
				}
			}
		}
	}
}