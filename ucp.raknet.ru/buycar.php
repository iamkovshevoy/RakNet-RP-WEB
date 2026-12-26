<?php
require(__DIR__ . "/system/action.php");
require(ROOT_DIR . "/config/vehicle.php");

$car = (int)Input::post("car");
$v = (array)json_decode((string)@file_get_contents(DATA_PATH . (autox == 0 ? "auto.json" : "auto1.json")), true);

for($i = 0; $i < count($v); $i++)
{
	if($v[$i]['model'] == $car)
	{
		if($v[$i]['surfers'] == 0)
		{
			$surfers = "Нет";
		}
		else
		{
			$surfers = "Да";
		}
		echo "<table class=\"table\">
					<tr>
						<td>
							<img src=\"/template/raknet/img/cars/{$v[$i]['model']}.png\">
						</td>
						<td>
							<font color=\"black\">
								Название: {$vehiclename[$v[$i]['model']]}
								<br />
								Максимальная скорость: " . floor($v[$i]['maxspeed']) . " км/ч.
								<br />
								Бак: " . floor($v[$i]['maxfuel']) . " л.
								<br />
								Расход: {$v[$i]['fueldrop']}
								<br />
								Багаж: {$v[$i]['bagaj']} слота.
								<br />
								Езда в кузове: {$surfers}
								<br />
								Цена: {$v[$i]['price']} руб.
							</font>
						</td>
					</tr>
					<tr>
						<td>
						</td>
						<Td>
						</td>
					</tr>
				</table>
				
				<form class=\"smart-form\">
					<input type=\"hidden\" value=\"{$v[$i]['price']}\" id=\"price\">
					<input type=\"hidden\" value=\"{$v[$i]['model']}\" id=\"model\">
					<button type=\"button\" class=\"btn btn-sm btn-primary\" onClick=\"BuyCar('/car.php', $('#price').val(), $('#car').val());\">Купить</button>
				</form>";
	}
}
