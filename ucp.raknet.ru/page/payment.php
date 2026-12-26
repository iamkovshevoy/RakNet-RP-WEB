<?php
if(!defined('RUCP')) die("Hacking attempt!");

$style->content("{style}", "");
$friends = "";
if($_SERVER['REQUEST_METHOD'] == "POST" && (!$member['member_id'] || !Token::check()))
{
	$style->content("{title}", "Донат");
	$style->content("{content}", "<div class=\"alert alert-danger\">" . ($member['member_id'] ? "Страница устарела. Откройте её заново и повторите." : "Чтобы пополнить счёт, войдите в личный кабинет.") . "</div>");
	$style->content("{script}", "");
}
elseif(isset($_POST['summ']))
{
	$sum = (int)Input::post('summ');
	if($sum == "")
	{
		$style->content("{title}", "Донат");
		$style->content("{content}", "<div class=\"alert alert-danger\">Заполните все поля!</div>");
		$style->content("{script}", "");
	}
	elseif($sum > 99999 || $sum <= 0)
	{
		$style->content("{title}", "Донат");
		$style->content("{content}", "<div class=\"alert alert-danger\">Неверная сумма!</div><script type=\"text/javascript\">setTimeout(\"document.location.href='{$url}/pay'\", 2000);</script>");
		$style->content("{script}", "");
	} 
	else
	{
		if(preg_match("/^[1-9]\\d*$/", $sum))
		{
			$total = round($sum*(100-Param::discount($member['DonateMOther']))/100, 2);
			$style->content("{title}", "Донат");
			$style->content("{content}", "<div class=\"row\">
											<div class=\"col-xs-12 col-sm-12 col-md-3 col-lg-3\"></div>
											<div class=\"col-xs-12 col-sm-12 col-md-6 col-lg-6\">
												<div class=\"thumbnail\">
													<form action=\"https://unitpay.ru/pay/PROJECT_ID\" id=\"login-form\" class=\"smart-form client-form\" method=\"POST\">
														<header style=\"background: #fff; border-color: #fff;\">
															<img src=\"https://unitpay.ru/images/f8ede98.png\" height=\"16\">
															<br />
															Проверка данных
														</header>
														<fieldset>
															<section>
																<label class=\"label\">Сумма платежа</label>
																<label class=\"input\"> 
																	<i class=\"icon-append fa fa-rub\"></i>
																	<input type=\"text\" value=\"{$total} RUB\" disabled>
																	<input type=\"hidden\" name=\"sum\" value=\"{$total}\">
																	<input type=\"hidden\" name=\"desc\" value=\"Пополнение счёта игрового аккаунта {$member['name']} #{$member['member_id']}\">
																	<input type=\"hidden\" name=\"account\" value=\"{$member['member_id']}\">
																	<b class=\"tooltip tooltip-top-right\">
																		<i class=\"fa fa-rub txt-color-teal\"></i> Введите сумму платежа
																	</b>
																</label>
															</section>
														</fieldset>
														<footer style=\"background: #fff; border-color: #fff;\">
															<button type=\"submit\" class=\"btn btn-primary\" name=\"submit\">
																Перейти к оплате
															</button>
														</footer>
													</form>
												</div>
											</div>
										</div>");
			$style->content("{script}", "");
		}
	}
}
elseif(isset($_POST['money']))
{
	$money = (int)Input::post('money');
	if($money == "")
	{
		$style->content("{title}", "Донат");
		$style->content("{content}", "<div class=\"alert alert-danger\">Заполните все поля!</div>");
		$style->content("{script}", "");
	}
	elseif($money > 99999 || $money <= 0)
	{
		$style->content("{title}", "Донат");
		$style->content("{content}", "<div class=\"alert alert-danger\">Неверная сумма!</div><script type=\"text/javascript\">setTimeout(\"document.location.href='{$url}/pay'\", 2000);</script>");
		$style->content("{script}", "");
	} 
	else
	{
		if(preg_match("/^[1-9]\\d*$/", $money))
		{
			$total = round($money*(100-Param::discount($member['DonateMOther']))/100, 2);
			$order = $member['member_id']+time();
			// Robokassa accepts an order number only once, and member_id + time can be the same for two players.
			while($db->where('id_order', $order) && $db->getOne('robokassa', 'id')) $order++;
			require(ROOT_DIR . "/payment/robokassa.php");
			$login = Robokassa::LOGIN;
			$desc = "Пополнение счёта игрового аккаунта {$member['name']} ID {$member['member_id']}";
			$in_curr = "";
			$culture = "ru";
			$crc = Robokassa::formSignature($total, $order, $member['name']);
			$data = array("id_order" => $order,
						"userid" => $member['member_id'],
						"Name" => $member['name'],
						"itemsCount" => $total,
						"money" => $money,
						"status" => 0,
						"email" => $member['email'],
						"odate" => date("d.m.Y H:i", time()),
						"tid" => $crc,
						"status1" => 0);
			$db->insert('robokassa', $data);
			$style->content("{title}", "Донат");
			$style->content("{content}", "<div class=\"row\">
											<div class=\"col-xs-12 col-sm-12 col-md-3 col-lg-3\">
											</div>
											<div class=\"col-xs-12 col-sm-12 col-md-6 col-lg-6\"><!--http://test.robokassa.ru/Index.aspx-->
												<div class=\"thumbnail\">
													<form action=\"https://auth.robokassa.ru/Merchant/Index.aspx\" id=\"login-form\" class=\"smart-form client-form\" method=\"POST\">
														<header style=\"background: #fff; border-color: #fff;\">
															<img src=\"https://partner.robokassa.ru/Content/images/robo_main_logo.png\">
															<br />
															Проверка данных
														</header>
														<fieldset>
															<section>
																<label class=\"label\">Сумма платежа</label>
																<label class=\"input\"> 
																	<i class=\"icon-append fa fa-rub\"></i>
																	<input type=\"text\" value=\"{$total} RUB\" disabled>
																	<input type=\"hidden\" name=\"MerchantLogin\" value=\"{$login}\">
																	<input type=\"hidden\" name=\"OutSum\" value=\"{$total}\">
																	<input type=\"hidden\" name=\"InvId\" value=\"{$order}\">
																	<input type=\"hidden\" name=\"Description\" value=\"{$desc}\">
																	<input type=\"hidden\" name=\"SignatureValue\" value=\"{$crc}\">
																	<input type=\"hidden\" name=\"Shp_item\" value=\"{$member['name']}\">
																	<input type=\"hidden\" name=\"IncCurrLabel\" value=\"{$in_curr}\">
																	<input type=\"hidden\" name=\"Culture\" value=\"{$culture}\">
																	<b class=\"tooltip tooltip-top-right\">
																		<i class=\"fa fa-rub txt-color-teal\"></i> Введите сумму платежа
																	</b>
																</label>
															</section>
														</fieldset>
														<footer style=\"background: #fff; border-color: #fff;\">
															<button type=\"submit\" class=\"btn btn-primary\" name=\"submit\">
																Перейти к оплате
															</button>
														</footer>
													</form>
												</div>
											</div>
										</div>");
			$style->content("{script}", "");
		}
	}
}
else
{
	$style->content("{title}", "Донат");
	foreach(User::friends($member['member_id']) as $value) $friends .= "<option value=\"{$value['member_id']}\">{$value['name']}</option>\n";
	$per = Param::discount(isset($member['DonateMOther']) ? $member['DonateMOther'] : 0);
	$style->content("{content}", "<div class=\"row\">
									<div class=\"col-xs-12 col-sm-12 col-md-6 col-lg-6\">
										<div class=\"thumbnail\">
											<form action=\"\" id=\"login-form\" class=\"smart-form client-form\" method=\"POST\">" . Token::field() . "
												<header style=\"background: #fff; border-color: #fff;\">
													<img src=\"https://unitpay.ru/images/f8ede98.png\" height=\"16\">
												</header>
												<fieldset>
													<section>
														<label class=\"label\">Введите сумму платежа</label>
														<label class=\"input\"> 
															<i class=\"icon-append fa fa-rub\"></i>
															<input type=\"text\" name=\"summ\" onkeyup=\"Price();\" id=\"rubunit\" maxlength=\"5\">
															<b class=\"tooltip tooltip-top-right\">
																<i class=\"fa fa-rub txt-color-teal\"></i>
															</b>
														</label>
													</section>
												</fieldset>
												<footer style=\"background: #fff; border-color: #fff;\">
													<button type=\"submit\" class=\"btn btn-primary\" name=\"submit\">
														Продолжить
													</button>
												</footer>
											</form>
										</div>
									</div>
									<div class=\"col-xs-12 col-sm-12 col-md-6 col-lg-6\">
										<div class=\"thumbnail\">
											<form action=\"\" id=\"login-form\" class=\"smart-form client-form\" method=\"POST\">" . Token::field() . "
												<header style=\"background: #fff; border-color: #fff;\">
													<img src=\"https://partner.robokassa.ru/Content/images/robo_main_logo.png\">
												</header>
												<fieldset>
													<section>
														<label class=\"label\">Введите сумму платежа</label>
														<label class=\"input\"> 
															<i class=\"icon-append fa fa-rub\"></i>
															<input type=\"text\" name=\"money\" onkeyup=\"Prices();\" id=\"rubrobo\" maxlength=\"5\">
															<b class=\"tooltip tooltip-top-right\">
																<i class=\"fa fa-rub txt-color-teal\"></i>
															</b>
														</label>
													</section>
												</fieldset>
												<footer style=\"background: #fff; border-color: #fff;\">
													<button type=\"submit\" class=\"btn btn-primary\" name=\"submit\">
														Продолжить
													</button>
												</footer>
											</form>
										</div>
									</div>
									<div class=\"col-xs-12 col-sm-12 col-md-3 col-lg-3\">
									</div>
									<div class=\"col-xs-12 col-sm-12 col-md-6 col-lg-6\">
										<div class=\"thumbnail\">
											<form action=\"\" id=\"login-form\" class=\"smart-form client-form\" method=\"POST\">" . Token::field() . "
													<div class=\"alert alert-info\" align=\"center\">
														Курс обмена игровой валюты
													</div>
													<section>
														<label class=\"label\">Платите с учетом скидки {$per}%</label>
														<label class=\"input\"> 
															<i class=\"icon-append fa fa-rub\"></i>
															<input type=\"text\" maxlength=\"5\"id=\"tots\" disabled>
															<b class=\"tooltip tooltip-top-right\">
																<i class=\"fa fa-rub txt-color-teal\"></i>
															</b>
														</label>
													</section>
													<section>
														<label class=\"label\">Вы получите</label>
														<label class=\"input\"> 
															<i class=\"icon-append fa fa-dollar\"></i>
															<input type=\"text\" maxlength=\"5\" id=\"total\" disabled>
															<b class=\"tooltip tooltip-top-right\">
																<i class=\"fa fa-dollar txt-color-teal\"></i>
															</b>
														</label>
													</section>
												</fieldset>
											</form>
										</div>
									</div>
								<hr>
								<div class=\"col-xs-12 col-sm-12 col-md-12 col-lg-12\">
									<div class=\"alert alert-success\"><h4>Неиспользованные донат коды</h4></div>
									<div class=\"thumbnail\" id=\"result\">
											<table id=\"dt_basic1\" class=\"table table-striped table-bordered table-hover text-center\" width=\"100%\">
												<thead>			                
													<tr>
														<th>Сумма</th>
														<th>Код</th>
														<th>Действие</th>
													</tr>
												</thead>
												<tbody>
													" . User::getcode() . "
													" . User::getfriendcode() . "
												</tbody>
											</table>
											<form class=\"smart-form\">
											<br />
											<button type=\"button\" class=\"btn btn-sm btn-primary\" onClick=\"ActivationCode('/dcode.php', $('input[name=dcode]:checked').val(), 0);\">Активировать</button>
											<br />
											<br />
											<label class=\"select col-xs-2 col-sm-2 col-md-2 col-lg-2\">
												<select class=\"select\" id=\"friend\">
													<option>Выберите друга</option>
													{$friends}
												</select>
											</label>
											<button type=\"button\" class=\"btn btn-sm btn-success\" style=\"height: 32px;\" onclick=\"ActivationCode('/dcode.php', $('input[name=dcode]:checked').val(), 1, $('#friend').val());\">Подарить другу</button>
											</form>
									</div>
									<h4>История пополнений</h4>
									<div class=\"thumbnail\">
										<div class=\"table-responsive\">
											<table id=\"dt_basic\" class=\"table table-striped table-bordered table-hover text-center\" width=\"100%\">
												<thead>			                
													<tr>
														<th>Система</th>
														<th>№ Транзакции</th>
														<th>Сумма</th>
														<th>Рублей</th>
														<th>Дата</th>
													</tr>
												</thead>
												<tbody>
													" . User::getpay() . "
												</tbody>
											</table>
										</div>
									</div>
								</div>
							</div>");
	$style->content("{script}", "<script type=\"text/javascript\">
			function Price() 
			{ 										
				var rur = $('#rubunit').val(); 
				var total = 0;
				if(rur <= 0)
				{
					$('#total').val('0');
					$('#tots').val('0');
				}
				else
				{		
					total = 500 * rur;
					procent = rur/100*{$per};
					obshee = rur-procent;
				}
				$('#total').val(total);
				$('#tots').val(obshee);
			}
			function Prices() 
			{ 										
				var rur = $('#rubrobo').val(); 
				var total = 0;
				if(rur <= 0)
				{
					$('#total').val('0');
					$('#tots').val('0');
				}
				else
				{		
					total = 500 * rur;
					procent = rur/100*{$per};
					obshee = rur-procent;
				}
				$('#total').val(total);
				$('#tots').val(obshee);
			}
			var pagefunction = function() 
			{
				var responsiveHelper_dt_basic = undefined;
				var breakpointDefinition = 
				{
					tablet : 1024,
					phone : 480
				};
				$('#dt_basic').dataTable({
					\"sDom\": \"<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>\"+
						\"t\"+
						\"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>\",
					\"autoWidth\" : true,
					\"preDrawCallback\" : function() 
					{
						if (!responsiveHelper_dt_basic) 
						{
							responsiveHelper_dt_basic = new ResponsiveDatatablesHelper($('#dt_basic'), breakpointDefinition);
						}
					},
					\"rowCallback\" : function(nRow) 
					{
						responsiveHelper_dt_basic.createExpandIcon(nRow);
					},
					\"drawCallback\" : function(oSettings) 
					{
						responsiveHelper_dt_basic.respond();
					}
				});
				$('#dt_basic1').dataTable({
					\"sDom\": \"<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>\"+
						\"t\"+
						\"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>\",
					\"autoWidth\" : true,
					\"preDrawCallback\" : function() 
					{
						if (!responsiveHelper_dt_basic) 
						{
							responsiveHelper_dt_basic = new ResponsiveDatatablesHelper($('#dt_basic1'), breakpointDefinition);
						}
					},
					\"rowCallback\" : function(nRow) 
					{
						responsiveHelper_dt_basic.createExpandIcon(nRow);
					},
					\"drawCallback\" : function(oSettings) 
					{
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