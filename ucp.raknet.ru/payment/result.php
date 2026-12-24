<?php
// ResultURL: Robokassa calls it after a payment and expects "OK<InvId>" in reply, with nothing before it.
// The only place that gives out a code for a Robokassa payment.
error_reporting(0);
header('Content-Type: text/plain; charset=UTF-8');

require_once(dirname(__FILE__) . '/robokassa.php');
require_once(dirname(__FILE__) . '/../system/mysql/mysql.php');

if(!Robokassa::isSigned($_REQUEST, Robokassa::PASSWORD2)) exit('bad sign');

$order = $_REQUEST['InvId'];
$tid = Robokassa::formSignature($_REQUEST['OutSum'], $order, $_REQUEST['Shp_item']);

file_put_contents(dirname(__FILE__) . '/order.txt', "order_num :{$order};Summ :{$_REQUEST['OutSum']};Date :" . gmdate('Y-n-j G:i:s', time() + 9*3600) . "\r\n", FILE_APPEND | LOCK_EX);

$db = new MysqliDb('127.0.0.1', 'DB_USER', 'DB_PASSWORD', 'DB_NAME');

$db->where('id_order', $order);
$db->where('tid', $tid);
$payment = $db->getOne('robokassa');
if(!$payment) exit('order not found or wrong amount');
if($payment['status1'] == 1) exit("OK{$order}");

$db->where('member_id', $payment['userid']);
if(!$db->getOne('members', 'member_id')) exit('account not found');

// status: a notification is being processed, status1: the code has been given out.
// Of several simultaneous notifications only one changes the row, and only that one gives out the code.
$db->where('id_order', $order);
$db->where('tid', $tid);
$db->where('status', 0);
$db->update('robokassa', array('status' => 1));
if($db->count < 1) exit('already in progress');

$issued = false;
set_error_handler(function($type, $message) { throw new Exception($message); }, E_USER_ERROR); // MysqliDb reports a failed query this way
try
{
	do
	{
		$digits = array('2','1','3','4','5','6','7','8','9');
		shuffle($digits);
		$code = join('', array_slice($digits, 0, mt_rand(5, 9)));
		$db->where('code', $code);
	}
	while($db->getOne('dcode', 'id'));
	
	$issued = (bool)$db->insert('dcode', array('member' => $payment['userid'], 'money' => $payment['money'], 'code' => $code, 'to_id' => 0, 'give' => 0));
}
catch(Exception $e) {}

// If it failed, Robokassa gets no OK, and the next notification tries again.
// rawQuery: after a failed query $db still holds its conditions.
$db->rawQuery('UPDATE robokassa SET status = ?, status1 = ? WHERE id_order = ? AND tid = ?', array((int)$issued, (int)$issued, $order, $tid));
echo $issued ? "OK{$order}" : 'not credited';
