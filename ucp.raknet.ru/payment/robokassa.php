<?php
class Robokassa
{
	const LOGIN = 'SHOP_LOGIN';
	const PASSWORD1 = 'CHANGE_ME'; // signs the payment form and the success page
	const PASSWORD2 = 'CHANGE_ME'; // signs the ResultURL notification
	
	// Signature of the payment form. It is stored with the order (robokassa.tid),
	// so the notification can be compared with the exact price, number and account of that order.
	static public function formSignature($total, $order, $name)
	{
		$total = round((float)$total, 2);
		return md5(self::LOGIN . ":{$total}:{$order}:" . self::PASSWORD1 . ":Shp_item={$name}");
	}
	
	// Robokassa signs OutSum exactly as it sends it ("100.000000"), so $request must not be changed before the check.
	static public function isSigned($request, $password)
	{
		foreach(array('OutSum', 'InvId', 'Shp_item', 'SignatureValue') as $key)
		{
			if(!isset($request[$key]) || !is_string($request[$key])) return false;
		}
		// The form signature starts with the login: without this check it would pass for a paid order.
		if(!preg_match('/^\d+(\.\d+)?$/D', $request['OutSum']) || !preg_match('/^\d+$/D', $request['InvId'])) return false;
		
		$signature = md5("{$request['OutSum']}:{$request['InvId']}:{$password}:Shp_item={$request['Shp_item']}");
		return hash_equals($signature, strtolower($request['SignatureValue']));
	}
}
