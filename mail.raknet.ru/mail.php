<?php
// Letter with the e-mail confirmation code. The game calls it with a HEAD request:
// mail.php?authkey=CHANGE_ME&email=...&code=...&name=...&ip=...

// Addresses of the game server. Others are refused, or anyone could send letters from here.
$allowed = array('127.0.0.1', $_SERVER['SERVER_ADDR']);

function param($name)
{
	return isset($_GET[$name]) && is_string($_GET[$name]) ? $_GET[$name] : '';
}

$email = param('email');
$code = param('code');
$name = param('name');
$ip = param('ip');

if(!in_array($_SERVER['REMOTE_ADDR'], $allowed, true)
	|| param('authkey') !== 'CHANGE_ME'
	|| !filter_var($email, FILTER_VALIDATE_EMAIL)
	|| !preg_match('/^[0-9]{4,10}$/D', $code)
	|| !preg_match('/^[A-Za-z_]{1,24}$/D', $name)
	|| !filter_var($ip, FILTER_VALIDATE_IP))
{
	header('HTTP/1.1 403 Forbidden');
	exit;
}

date_default_timezone_set('Europe/Moscow');

$subject = '=?UTF-8?B?' . base64_encode('Подтверждение Email') . '?=';
$message = "Привет {$name}.<br />
	Код подтверждения: {$code}<br />
	Введите его в игре.<br />
	Дата: " . date('d.m.Y в H:i') . "<br />
	IP: {$ip}";
$headers = "Content-type: text/html; charset=utf-8\r\nMIME-Version: 1.0\r\nFrom: RakNet Role Play <no-reply@raknet.ru>";

// Nothing is printed before the letter: PHP stops a HEAD request at the first output.
if(!mail($email, $subject, $message, $headers)) header('HTTP/1.1 500 Internal Server Error');
