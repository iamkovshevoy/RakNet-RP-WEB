<?php
// ResultURL: Robokassa calls it after a payment and expects "OK<InvId>" in reply, with nothing before it.
// The only place that gives out a code for a Robokassa payment.
require(dirname(__DIR__) . "/system/base.php");
require(__DIR__ . "/robokassa.php");
require(ROOT_DIR . "/system/models/PlayerModels.php");
header('Content-Type: text/plain; charset=UTF-8');

if(!Robokassa::isSigned($_REQUEST, Robokassa::PASSWORD2)) exit('bad sign');

$order = $_REQUEST['InvId'];
$tid = Robokassa::formSignature($_REQUEST['OutSum'], $order, $_REQUEST['Shp_item']);

@file_put_contents(DATA_PATH . "robokassa.log", date('Y-m-d H:i:s') . " order: {$order}; sum: {$_REQUEST['OutSum']}\r\n", FILE_APPEND | LOCK_EX);

// The order is locked: a simultaneous notification waits here and then sees that the code has been given out.
// If the script breaks off, the database undoes everything, and the next notification tries again.
$db->startTransaction();
$rows = $db->rawQuery('SELECT * FROM `robokassa` WHERE `id_order` = ? AND `tid` = ? FOR UPDATE', array($order, $tid));
if(!$rows) exit('order not found or wrong amount');
$payment = $rows[0];
if($payment['status1'] == 1) exit("OK{$order}");
if(!$db->rawQuery('SELECT `member_id` FROM `members` WHERE `member_id` = ?', array($payment['userid']))) exit('account not found');

$db->rawQuery('UPDATE `robokassa` SET `status` = 1, `status1` = 1 WHERE `id` = ? AND `status1` = 0', array($payment['id']));
if($db->count < 1) exit('already in progress');
DonateCode::issue($payment['userid'], $payment['money']);
$db->commit();
echo "OK{$order}";
