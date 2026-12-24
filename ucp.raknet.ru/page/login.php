<?php
if(!defined('RUCP')) die("Hacking attempt!");

$login = "";
$error = isset($_SESSION['login_error']) ? $_SESSION['login_error'] : "";
unset($_SESSION['login_error']);
if(isset($_POST['login_key']))
{
	$login = isset($_POST['login']) && is_string($_POST['login']) ? trim($_POST['login']) : "";
	$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : "";
	if(!isset($_SESSION['login_key']) || $_POST['login_key'] !== $_SESSION['login_key'])
	{
		$error = "Страница устарела. Попробуйте войти ещё раз.";
	}
	else
	{
		// The forum checks the password, counts failed attempts and opens the session shared with the cabinet
		$result = $ipbMemberLoginApi->login($login, $password, isset($_POST['remember']));
		if(empty($result[2]))
		{
			// The security code entered by the previous player must not work for this one
			$_SESSION = array();
			session_regenerate_id(true);
			header("Location: {$url}/user");
			exit;
		}
		switch($result[2])
		{
			case "complete_form": $error = "Введите ник и пароль."; break;
			case "wrong_auth": $error = "Неверный ник или пароль."; break;
			case "bruteforce_account_unlock": $error = "Слишком много неудачных попыток. Повторите через " . (int)$result[3] . " мин."; break;
			case "bruteforce_account_lock": $error = "Аккаунт заблокирован из-за большого числа неудачных попыток. Обратитесь к администрации."; break;
			case "validating_remote": $error = "Аккаунт ещё не подтверждён. Проверьте почту, указанную при регистрации."; break;
			default: $error = "Не удалось войти. Попробуйте позже.";
		}
	}
}
$_SESSION['login_key'] = bin2hex(openssl_random_pseudo_bytes(16));

// Braces are encoded so that the template does not take the entered text for its own tags
$login = str_replace(array("{", "}"), array("&#123;", "&#125;"), htmlspecialchars($login, ENT_QUOTES, "UTF-8"));
if($error != "") $error = "<div class=\"alert alert-danger\">{$error}</div>";

$style->content("{style}", "");
$style->content("{title}", "Вход");
$style->content("{content}", "<div class=\"row\">
									<div class=\"col-xs-12 col-sm-8 col-sm-offset-2 col-md-6 col-md-offset-3 col-lg-4 col-lg-offset-4\">
										<div class=\"well no-padding\">
											<form action=\"{$url}/login\" method=\"POST\" class=\"smart-form client-form\">
												<header>Вход в личный кабинет</header>
												<fieldset>
													{$error}
													<p>Введите ник и пароль, с которыми вы зарегистрировались в игре. Если аккаунта ещё нет, создайте его на сервере.</p>
													<input type=\"hidden\" name=\"login_key\" value=\"{$_SESSION['login_key']}\">
													<section>
														<label class=\"label\" for=\"login\">Игровой ник</label>
														<label class=\"input\">
															<i class=\"icon-append fa fa-user\"></i>
															<input type=\"text\" name=\"login\" id=\"login\" value=\"{$login}\" autocomplete=\"username\" required>
														</label>
													</section>
													<section>
														<label class=\"label\" for=\"password\">Пароль</label>
														<label class=\"input\">
															<i class=\"icon-append fa fa-lock\"></i>
															<input type=\"password\" name=\"password\" id=\"password\" autocomplete=\"current-password\" required>
														</label>
														<div class=\"note\"><a href=\"http://forum.raknet.ru/index.php?app=core&amp;module=global&amp;section=lostpass\">Забыли пароль?</a></div>
													</section>
													<section>
														<label class=\"checkbox\"><input type=\"checkbox\" name=\"remember\" value=\"1\" checked><i></i>Запомнить меня</label>
													</section>
												</fieldset>
												<footer>
													<button type=\"submit\" class=\"btn btn-primary\">Войти</button>
													<a href=\"{$url}/info/start\" class=\"btn btn-default\">Начать игру</a>
												</footer>
											</form>
										</div>
									</div>
								</div>");
$style->content("{script}", "");
