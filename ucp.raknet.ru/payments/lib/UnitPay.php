<?php

class UnitPay
{
	public function getResult()
	{
		$method = Input::get('method');
		$params = isset($_GET['params']) && is_array($_GET['params']) ? $_GET['params'] : array();
		foreach(array('sign', 'unitpayId', 'account', 'sum') as $key)
		{
			if(!isset($params[$key])) return $this->getResponseError('Invalid request');
		}
		foreach($params as $value)
		{
			if(!is_string($value)) return $this->getResponseError('Invalid request');
		}
		if(!hash_equals($this->getMd5Sign($params, Config::SECRET_KEY), $params['sign'])) return $this->getResponseError('Incorrect digital signature');

		if($method != 'check' && $method != 'pay') return $this->getResponseError('Method is not supported');
		if(!is_numeric($params['sum'])) return $this->getResponseError('Wrong sum');

		$payment = $this->open($params);
		if(is_string($payment)) return $this->getResponseError($payment);
		if($method == 'check') return $this->getResponseSuccess('CHECK is successful');
		return $this->pay($payment);
	}

	// Finds the payment or writes a new one. Returns its row or a text of the error.
	private function open($params)
	{
		global $db;
		$member = $db->rawQuery("SELECT `member_id`, `DonateMOther` FROM `members` WHERE `member_id` = ? LIMIT 1", array($params['account']));
		if(!$member || (string)$member[0]['member_id'] !== $params['account']) return 'Character not found';

		// The player pays the price minus the discount card and gets the full number of items
		$items = (int)floor(round($params['sum'] * 100 / (100 - Param::discount($member[0]['DonateMOther'])) / Config::ITEM_PRICE, 1));
		if($items <= 0) return 'The sum is too small';

		// The number of the payment is unique, so a repeated request changes nothing
		$db->rawQuery("INSERT IGNORE INTO `unitpay_payments` (`unitpayId`, `account`, `sum`, `itemsCount`, `dateCreate`, `status`) VALUES (?, ?, ?, ?, NOW(), 0)", array($params['unitpayId'], $params['account'], $params['sum'], $items));
		$rows = $db->rawQuery("SELECT * FROM `unitpay_payments` WHERE `unitpayId` = ? LIMIT 1", array($params['unitpayId']));
		if(!$rows) return 'Unable to create payment';
		if($rows[0]['account'] !== $params['account'] || abs($rows[0]['sum'] - $params['sum']) > 0.01) return 'The payment has other data';
		return $rows[0];
	}

	// The payment is locked, and the code is given out in the same transaction with its status:
	// two notifications cannot give two codes, and a failure leaves the payment for the next try
	private function pay($payment)
	{
		global $db;
		$db->startTransaction();
		$db->rawQuery("UPDATE `unitpay_payments` SET `status` = 1, `dateComplete` = NOW() WHERE `id` = ? AND `status` = 0", array($payment['id']));
		if($db->count < 1)
		{
			$db->rollback();
			return $this->getResponseSuccess('Payment has already been paid');
		}
		DonateCode::issue($payment['account'], $payment['itemsCount']);
		$db->commit();
		return $this->getResponseSuccess('PAY is successful');
	}

	private function getResponseSuccess($message)
	{
		return json_encode(array("jsonrpc" => "2.0", "result" => array("message" => $message), 'id' => 1));
	}

	private function getResponseError($message)
	{
		return json_encode(array("jsonrpc" => "2.0", "error" => array("code" => -32000, "message" => $message), 'id' => 1));
	}

	private function getMd5Sign($params, $secretKey)
	{
		ksort($params);
		unset($params['sign']);
		return md5(implode('', $params) . $secretKey);
	}
}
