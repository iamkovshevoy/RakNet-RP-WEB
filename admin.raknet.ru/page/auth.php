<?php
if(!defined('RUCP')) die("Hacking attempt!");

$style->content("{style}", "");
$style->content("{title}", "Главная");

$text = "";
if((string)$member['code'] === "") $text = "<div class=\"alert alert-danger\">Для входа нужен код безопасности. Включите его в настройках личного кабинета.</div>";
elseif(isset($_POST['ecode']))
{
	if(!Token::check() || Input::post("ecode") == "" || Input::post("code") == "") $text = "<div class=\"alert alert-danger\">Заполните все поля</div>";
	elseif(Attempts::blocked("admin", $member['member_id'])) $text = "<div class=\"alert alert-danger\">Слишком много неверных кодов. Повторите через 15 минут</div>";
	elseif(AdminAuth::enter($member, Input::post("ecode"), Input::post("code")))
	{
		header("Location: " . ADMIN_URL);
		exit;
	}
	else
	{
		// One attempt per login
		$ipbMemberLoginApi->logout();
		$_SESSION = array();
		session_regenerate_id(true);
		$text = "<div class=\"alert alert-danger\">Неверный код с почты или код безопасности. Войдите на форум и повторите</div><script type=\"text/javascript\">setTimeout(\"document.location.href='" . FORUM_URL . "'\", 3000);</script>";
	}
}
elseif(!AdminAuth::hasLetter($member))
{
	$error = AdminAuth::sendLetter($member);
	$text = $error != "" ? "<div class=\"alert alert-warning\">{$error}</div>" : "<div class=\"alert alert-info\">Код отправлен на почту аккаунта</div>";
}
$style->content("{content}", "<div class=\"middle-box text-center loginscreen animated fadeInDown\">
									<div>
										<div class=\"m-b-md\">
											<img alt=\"image\" class=\"img-circle circle-border\" src=\"" . UCP_URL . "/template/raknet/img/avatars/{$member['Char']}.png\" onerror=\"this.onerror=null;this.src='" . UCP_URL . "/template/raknet/img/avatars/0.png'\">
										</div>
										<h3>{$member['name']}</h3>
										<p>Для того чтобы попасть в админ панель необходимо авторизоваться.</p>
										<form class=\"m-t\" role=\"form\" action=\"\" method=\"POST\" autocomplete=\"off\">" . Token::field() . "
											{$text}
											<div class=\"form-group\">
												<input type=\"text\" class=\"form-control\" placeholder=\"Введите код отправленный на почту\" name=\"ecode\" required=\"\" value=\"\">
											</div>
											<div class=\"form-group\">
												<input type=\"password\" class=\"form-control\" placeholder=\"Код безопасности\" readonly=\"readonly\" maxlength=\"10\" id=\"code\" name=\"code\" required=\"\" value=\"\">
											</div>
											<table align=\"center\">
												<tr>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('1');\">1</div>
													</td>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('2');\">2</div>
													</td>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('3');\">3</div>
													</td>
												</tr>
												<tr>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('4');\">4</div>
													</td>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('5');\">5</div>
													</td>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('6');\">6</div>
													</td>
												</tr>
												<tr>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('7');\">7</div>
													</td>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('8');\">8</div>
													</td>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('9');\">9</div>
													</td>
												</tr>
												<tr>
													<td>
														
													</td>
													<td>
														<div class=\"btn btn-lg btn-primary\" onClick=\"pinappend('0');\">0</div>
													</td>
													<td>
														
													</td>
												</tr>
											</table>
											<button class=\"btn btn-lg btn-primary\">Войти</button>
										</form>
									</div>
								</div>");
$style->content("{script}", "<script type=\"text/javascript\">
												function pinappend(value) 
												{
													var pincode = document.getElementById(\"code\");
													pincode.value = (pincode.value + value).substring(0, 10);
												};
												function pinremove(value) 
												{
													var pincode = document.getElementById(\"code\");
													pincode.value = pincode.value.substring(0, pincode.value.length - 1);
												};
											</script>");