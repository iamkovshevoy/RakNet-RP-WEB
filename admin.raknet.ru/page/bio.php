<?php
if(!defined('RUCP')) die("Hacking attempt!");


$get = isset($page[2]) ? $page[2] : "";
$get = (int)$get;

if($get == "") $get = 0;

$style->content("{title}", "Проверка биографий");
$style->content("{style}", Table::style());

$style->content("{content}", "<div class=\"col-lg-12\">
								<div class=\"ibox float-e-margins\">
									<div class=\"ibox-content table-responsive\">
										" . User::bio($get) . "
										"  . User::checkbio() . "
									</div>
								</div>
							</div>");