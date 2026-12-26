<?php
if(!defined('RUCP')) die("Hacking attempt!");

// Failed attempts of all sessions together: the code protects from those who know the password
$error = "";
if(isset($_POST['code']) || isset($_POST['leave']))
{
	$entered = Input::post("code");
	$leave = isset($_POST['leave']);
	$blocked = Attempts::blocked("code", $member['member_id']);
	if(!Token::check()) $error = "Страница устарела. Введите код ещё раз.";
	elseif(!$leave && $entered === "") $error = "Введите код безопасности.";
	elseif(!$leave && !$blocked && hash_equals((string)$member['code'], $entered))
	{
		Attempts::clear("code", $member['member_id']);
		session_regenerate_id(true);
		SecurityCode::confirm($member['member_id'], $member['code']);
		AccountEmail::trust($member);
		header("Location: {$url}{$_SERVER['REQUEST_URI']}");
		exit;
	}
	else
	{
		// One attempt per login
		if(!$leave && !$blocked) Attempts::add("code", $member['member_id']);
		$ipbMemberLoginApi->logout();
		$_SESSION = array();
		session_regenerate_id(true);
		if(!$leave) $_SESSION['login_error'] = $blocked ? "Слишком много неверных кодов. Повторите через 15 минут." : "Неверный код безопасности. Войдите ещё раз.";
		header("Location: {$url}/login");
		exit;
	}
	$error = "<div class=\"alert alert-danger\">{$error}</div>";
}

$style->content("{style}", "");
$style->content("{title}", "Код безопасности");
$style->content("{content}", "<div class=\"row\">
								<div class=\"col-xs-12 col-sm-8 col-sm-offset-2 col-md-6 col-md-offset-3 col-lg-4 col-lg-offset-4\">
									<div class=\"well no-padding\">
										<form action=\"\" method=\"POST\" class=\"smart-form client-form\">
											" . Token::field() . "
															<header>Код безопасности</header>
											<fieldset>
												{$error}
												<p>{$member['name']}, для вашего аккаунта включён код безопасности. Наберите его кнопками.</p>
												<section>
													<label class=\"input\">
														<input type=\"password\" name=\"code\" id=\"code\" value=\"\" readonly=\"readonly\" maxlength=\"10\" autocomplete=\"off\" aria-label=\"Код безопасности\">
													</label>
												</section>
											<div class=\"row\">
												<div class=\"col-xs-3\"></div>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('1');\">1</button>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('2');\">2</button>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('3');\">3</button>
											</div>
											<div class=\"row\">
												<div class=\"col-xs-3\"></div>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('4');\">4</button>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('5');\">5</button>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('6');\">6</button>
											</div>
											<div class=\"row\">
												<div class=\"col-xs-3\"></div>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('7');\">7</button>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('8');\">8</button>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('9');\">9</button>
											</div>
											<div class=\"row\">
												<div class=\"col-xs-3\"></div>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-danger\" onclick=\"pinremove();\" title=\"Стереть\">X</button>
												<button type=\"button\" class=\"col-xs-2 btn btn-lg btn-primary\" onclick=\"pinappend('0');\">0</button>
												<button type=\"submit\" class=\"col-xs-2 btn btn-lg btn-success\" title=\"Продолжить\"><i class=\"fa fa-check\"></i></button>
											</div>
											</fieldset>
											<footer>
												<button type=\"submit\" name=\"leave\" value=\"1\" class=\"btn btn-default\">Выйти</button>
												<a href=\"{$url}/forgot\" class=\"btn btn-default\">Забыли код?</a>
											</footer>
										</form>
									</div>
								</div>
							</div>");
$style->content("{script}", "<script type=\"text/javascript\">
								function pinappend(value)
								{
									var pincode = document.getElementById(\"code\");
									pincode.value = (pincode.value + value).substring(0, 10);
								};
								function pinremove()
								{
									var pincode = document.getElementById(\"code\");
									pincode.value = pincode.value.substring(0, pincode.value.length - 1);
								};
							</script>");
