<?php
if(!defined('RUCP')) die("Hacking attempt!");

$style->content("{title}", "Сброс кода безопасности");
$style->content("{style}", "");
$style->content("{content}", "<div class=\"row\">
									<div class=\"col-xs-12 col-sm-12 col-md-12 col-lg-12\">
										" . Setting::confirm($member, isset($page[1]) ? $page[1] : "") . "
									</div>
								</div>");
$style->content("{script}", "");
