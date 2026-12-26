// The start of every page of the panel. The theme, public/template/raknet/js/inspinia.js, runs after it and needs these libraries.
import $ from './jquery.js';
import 'bootstrap';
import 'metismenu';
import 'jquery-slimscroll';
import Pace from 'pace-js';
import { startAjax } from './ajax.js';

// The line on top while the page is loading
Pace.start();

startAjax((status) => status === 403 || status === 419 ? "Вход устарел. Обновите страницу." : "Произошла ошибка при обработке запроса");

// The history of bans: the nick is a part of the address
$("#ban-search").on("submit", function()
{
	location.href = this.dataset.url + "/" + encodeURIComponent($("#ban_nick").val() || "-");
	return false;
});

// The search of players: the server answers with ready rows of the table
$("#user-search").on("submit", function()
{
	$.post(this.dataset.url, $(this).serialize(), (rows) => $("#result").html(rows));
	return false;
});

// The check of a biography: the decision is sent as soon as it is chosen
$("#review").on("submit", () => false);
$("#decision").on("change", function()
{
	const form = $("#review");
	if(this.value !== "") $.post(form.data("url"), form.serialize(), (answer) => alert(answer));
});
