<?php

error_reporting(0);

//require_once("../lib/init.php");
include 'config.php';
include 'lib/UnitPayModel.php';
include 'lib/UnitPay.php';
include '../system/models/OtherModels.php';

class UnitPayEvent
{
    public function check($params)
    {    
         $unitPayModel = UnitPayModel::getInstance();         
         
         if ($unitPayModel->getAccountByName($params['account']))
         {
            return true;      
         }  
         return 'Character not found';
    }

    public function pay($params)
    {
         $unitPayModel = UnitPayModel::getInstance();
         $countItems = $unitPayModel->countItems($params['account'], $params['sum']);
         $unitPayModel->donateForAccount($params['account'], $countItems);
    }
}

$payment = new UnitPay(
    new UnitPayEvent()
);

echo $payment->getResult();