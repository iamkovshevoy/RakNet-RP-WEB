<?php
$paymentId = isset($_GET['paymentId']) && is_string($_GET['paymentId']) ? htmlspecialchars($_GET['paymentId'], ENT_QUOTES, "UTF-8") : "";
header("Content-Type: text/html; charset=UTF-8");
date_default_timezone_set("Europe/Moscow");
echo "
<!DOCTYPE html>
<html>
<head>
	<title>Произошла ошибка</title>
</head>
<body>
	Произошла ошибка при пополнении счета.
	<br />
	Транзакция: #{$paymentId}
	<br />
	Дата: " . date("d.m.Y H:i") . "
</body>
</html>";
