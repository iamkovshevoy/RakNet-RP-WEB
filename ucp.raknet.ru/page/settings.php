<?php
if(!defined('RUCP')) die("Hacking attempt!");

$style->content("{style}", "");

// Shows the result and returns to the settings
function settingsResult($type, $text)
{
	global $style, $url;
	$style->content("{title}", "Настройки");
	$style->content("{content}", Setting::alert($type, $text));
	$style->content("{script}", "<script type=\"text/javascript\">setTimeout(\"document.location.href='{$url}/settings'\", 2000);</script>");
}

function settingsPassword($member)
{
	// The forum cleans the password in the same way when the player signs in
	$old = IPSText::parseCleanValue(Input::post("oldpassword"));
	$new = Input::post("newpassword");
	if($old == "" || $new == "" || Input::post("newpasswordtwo") == "") return settingsResult("danger", "Заполните все поля!");
	if(Attempts::blocked("password", $member['member_id'])) return settingsResult("danger", "Слишком много неверных паролей. Повторите через 15 минут.");
	if(!IPSMember::authenticateMember($member['member_id'], md5($old)))
	{
		Attempts::add("password", $member['member_id']);
		return settingsResult("danger", "Неверно введён текущий пароль!");
	}
	if($old === $new) return settingsResult("danger", "Старый и новый пароль не должны совпадать!");
	if($new !== Input::post("newpasswordtwo")) return settingsResult("danger", "Поле новый пароль и повтор не совпадают!");
	if(!Param::isPasswordValid($new)) return settingsResult("danger", "Пароль должен быть от 6 до 24 символов: латинские буквы, цифры и знаки, кроме пробела и &amp; &lt; &gt; &quot; ' &#36; ! &#92;");

	global $ipbMemberLoginApi;
	IPSMember::updatePassword($member['member_id'], md5($new));
	Setting::closeSessions($member['member_id']);
	// This device stays signed in with the new password
	$ipbMemberLoginApi->login($member['name'], $new, true);
	Letter::send($member['email'], "Смена пароля", "Привет {$member['name']}.<br />Вы сменили пароль на нашем сервере. На других устройствах нужно войти заново.");
	settingsResult("success", "Вы успешно сменили пароль!");
}

function settingsCodeOff($member)
{
	global $db, $url, $ipbMemberLoginApi;
	if(!Attempts::blocked("code", $member['member_id']) && hash_equals((string)$member['code'], Input::post("offcode")))
	{
		$db->where("member_id", $member['member_id']);
		$db->update("members", array("code" => ""));
		unset($_SESSION['code']);
		return settingsResult("success", "Код безопасности выключен");
	}
	Attempts::add("code", $member['member_id']);
	$ipbMemberLoginApi->logout();
	$_SESSION = array("login_error" => "Неверный код безопасности. Войдите ещё раз.");
	session_regenerate_id(true);
	header("Location: {$url}/login");
	exit;
}

function settingsPrivacy($member)
{
	global $db;
	$select = Input::post("select");
	if($select != "1" && $select != "2") return settingsResult("danger", "Вы не выбрали параметр");
	$db->where("member_id", $member['member_id']);
	$db->update("members", array("profile_setup" => (int)$select));
	settingsResult("success", $select == "1" ? "Вы разрешили просматривать ваш профиль другим пользователям." : "Вы запретили просматривать ваш профиль пользователям.");
}

if($member['Online'] == 0)
{
	$generate = "";
	if($_SERVER['REQUEST_METHOD'] == "POST" && !Token::check()) settingsResult("danger", "Страница устарела. Повторите действие.");
	elseif(isset($_POST['oldpassword'])) settingsPassword($member);
	elseif(isset($_POST['offcode'])) settingsCodeOff($member);
	elseif(isset($_POST['generate']))
	{
		// The code that is already on can only be switched off by entering it
		if((string)$member['code'] !== "") settingsResult("danger", "Код безопасности уже включён.");
		else
		{
			SecurityCode::confirm($member['member_id'], Setting::newCode($member, "Вы установили код безопасности"));
			settingsResult("success", "На ваш электронный адрес отправлено сообщение с кодом безопасности.");
		}
	}
	elseif(isset($_POST['select'])) settingsPrivacy($member);
	else
	{
		if($member['code'] != "")
		{
			$generate .= "<div class=\"col-xs-12 col-sm-12 col-md-12 col-lg-12\">
								<form action=\"\" method=\"POST\" class=\"smart-form\">" . Token::field() . "
									<fieldset>
										<div class=\"row\">
											<div class=\"alert alert-info\">Код безопасности</div>
											<section class=\"col-lg-12\">
												<label class=\"input\">
													<input type=\"password\" name=\"offcode\" id=\"code\" value=\"\" readonly=\"readonly\" maxlength=\"10\" autocomplete=\"off\">
												</label>
											</section>
											<section class=\"col-lg-12\">
												<div class=\"row\">
													<div class=\"col-xs-3 col-sm-3 col-md-3 col-lg-3\"></div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('1');\">1</div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('2');\">2</div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('3');\">3</div>
												</div>
												<div class=\"row\">
													<div class=\"col-xs-3 col-sm-3 col-md-3 col-lg-3\"></div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('4');\">4</div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('5');\">5</div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('6');\">6</div>
												</div>
												<div class=\"row\">
													<div class=\"col-xs-3 col-sm-3 col-md-3 col-lg-3\"></div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('7');\">7</div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('8');\">8</div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('9');\">9</div>
												</div>
												<div class=\"row\">
													<div class=\"col-xs-3 col-sm-3 col-md-3 col-lg-3\"></div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-danger\" onClick=\"pinremove();\">X</div>
													<div class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-primary\" onClick=\"pinappend('0');\">0</div>
													<button class=\"col-xs-2 col-sm-2 col-md-2 col-lg-2 btn btn-lg btn-success\" type=\"submit\">OFF</button>
												</div>
											</section>
										</div>
									</fieldset>
								</form>
							</div>";
		}
		else
		{
			$generate .= "<div class=\"col-xs-12 col-sm-12 col-md-12 col-lg-12\">
								<form action=\"\" method=\"POST\" class=\"smart-form\">" . Token::field() . "
									<fieldset>
										<div class=\"row\">
											<div class=\"alert alert-info\">Код безопасности</div>
											<section class=\"col-lg-12\">
												<label class=\"input\">
													<input type=\"hidden\" name=\"generate\" value=\"1\">
													<button type=\"submit\" class=\"btn btn-lg btn-success\">Включить</button>
												</label>
											</section>
										</div>
									</fieldset>
								</form>
							</div>";
		}
		$style->content("{title}", "Настройки");
		$style->content("{content}", "<div class=\"row\">
										<div class=\"col-xs-12 col-sm-12 col-md-4 col-lg-4\">
											<form action=\"\" method=\"POST\" class=\"smart-form\">" . Token::field() . "
												<fieldset>
													<div class=\"row\">
														<div class=\"alert alert-info\">Смена пароля</div>
														<section class=\"col-lg-12\">
															<label class=\"input\">
																<input type=\"password\" name=\"oldpassword\" placeholder=\"Введите текущий пароль\">
															</label>
														</section>
														<section class=\"col-lg-12\">
															<label class=\"input\">
																<input type=\"password\" name=\"newpassword\" placeholder=\"Введите новый пароль\">
															</label>
														</section>
														<section class=\"col-lg-12\">
															<label class=\"input\">
																<input type=\"password\" name=\"newpasswordtwo\" placeholder=\"Введите новый пароль ещё раз\">
															</label>
														</section>
														<section class=\"col-lg-12\">
															<label class=\"input\">
																<button type=\"submit\" class=\"btn btn-sm btn-success\">Сменить</button>
															</label>
														</section>
													</div>
												</fieldset>
											</form>
										</div>
										<div class=\"col-xs-12 col-sm-12 col-md-4 col-lg-4\">
											{$generate}
										</div>
										<div class=\"col-xs-12 col-sm-12 col-md-4 col-lg-4\">
											<form action=\"\" method=\"POST\" class=\"smart-form\">" . Token::field() . "
												<fieldset>
													<div class=\"row\">
														<div class=\"alert alert-info\">Настройки приватности</div>
														<section class=\"col-lg-12\">
															<label class=\"select\">
																<select class=\"select\" name=\"select\">
																	<option value=\"0\">Выберите параметр</option>
																	<option value=\"1\">Разрешить просмотр основной информации всем пользователям</option>
																	<option value=\"2\">Запретить просмотр профиля</option>
																</select>
															</label>
														</section>
														<section class=\"col-lg-12\">
															<label class=\"input\">
																<button type=\"submit\" class=\"btn btn-sm btn-success\">Обновить</button>
															</label>
														</section>
													</div>
												</fieldset>
											</form>
										</div>
										<hr>
										<div class=\"col-xs-12 col-sm-12 col-md-12 col-lg-12\">
											<h4>История авторизаций</h4>
											<div class=\"table-responsive\">
												<table id=\"dt_basic\" class=\"table table-striped table-bordered table-hover text-center\" width=\"100%\">
													<thead>			                
														<tr>
															<th>Номер авторизации</th>
															<th>Имя</th>
															<th>Метод</th>
															<th>IP</th>
															<th>Дата</th>
														</tr>
													</thead>
													<tbody>
													" . User::getip() . "
													</tbody>
												</table>
											</div>
										</div>
									</div>");
		$style->content("{script}", "
		<script type=\"text/javascript\">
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
		</script>
		<script type=\"text/javascript\">
			var pagefunction = function() {
				var responsiveHelper_dt_basic = undefined;
						var breakpointDefinition = {
							tablet : 1024,
							phone : 480
						};
				$('#dt_basic').dataTable({
					\"sDom\": \"<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>\"+
						\"t\"+
						\"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>\",
					\"autoWidth\" : true,
					\"preDrawCallback\" : function() {
						if (!responsiveHelper_dt_basic) {
							responsiveHelper_dt_basic = new ResponsiveDatatablesHelper($('#dt_basic'), breakpointDefinition);
						}
					},
					\"rowCallback\" : function(nRow) {
						responsiveHelper_dt_basic.createExpandIcon(nRow);
					},
					\"drawCallback\" : function(oSettings) {
						responsiveHelper_dt_basic.respond();
					}
				});
			};
			loadScript(\"{$url}/" . template . "js/plugin/datatables/jquery.dataTables.min.js\", function()
			{
				loadScript(\"{$url}/" . template . "js/plugin/datatables/dataTables.colVis.min.js\", function()
				{
					loadScript(\"{$url}/" . template . "js/plugin/datatables/dataTables.tableTools.min.js\", function()
					{
						loadScript(\"{$url}/" . template . "js/plugin/datatables/dataTables.bootstrap.min.js\", function()
						{
							loadScript(\"{$url}/" . template . "js/plugin/datatable-responsive/datatables.responsive.min.js\", pagefunction)
						});
					});
				});
			});
		</script>");
	}
}
else
{
	$style->content("{title}", "Настройки");
	$style->content("{content}", "<div class=\"alert alert-danger\">Ваш персонаж находится на сервере.</div>");
	$style->content("{script}", "");
}