<?php
$inv_id = isset($_REQUEST['InvId']) ? (int)$_REQUEST['InvId'] : 0;
echo "Вы отказались от оплаты. Заказ# $inv_id\n";
