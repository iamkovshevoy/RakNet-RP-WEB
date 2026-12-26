// The searches of the panel
import $ from '../shared/jquery.js';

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
