<?php
if(!defined('RUCP')) die("Hacking attempt!");

$style->content("{style}", "");
$style->content("{title}", "Сброс кода безопасности");
if($_SERVER['REQUEST_METHOD'] == "POST" && Token::check()) $style->content("{content}", Setting::forgot($member));
else $style->content("{content}", "<div class=\"alert alert-info\">На почту аккаунта придёт ссылка. После перехода по ней старый код перестанет работать, а новый придёт следующим письмом.</div>
	<form action=\"\" method=\"POST\">
		" . Token::field() . "
		<button type=\"submit\" class=\"btn btn-primary\">Отправить письмо</button>
	</form>");
$style->content("{script}", "");
