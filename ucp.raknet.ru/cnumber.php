<?php
require(__DIR__ . "/system/action.php");

// Answers: 0 - no number, 1 - wrong length, 2 - not enough money, 3 - the player is in the game, 4 - taken, otherwise the price
$number = Input::post("number");
$error = Param::numberError($member, $number);
echo $error != "" ? $error : Param::numberPrice($number);
