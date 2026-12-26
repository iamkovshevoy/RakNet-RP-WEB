<?php
// Handler of UnitPay: the methods "check" (before the payment) and "pay" (after it)
require(dirname(__DIR__) . "/system/base.php");
require(__DIR__ . "/config.php");
require(__DIR__ . "/lib/UnitPay.php");
require(ROOT_DIR . "/system/models/OtherModels.php");
require(ROOT_DIR . "/system/models/PlayerModels.php");
header("Content-Type: application/json; charset=UTF-8");

$payment = new UnitPay();
echo $payment->getResult();
