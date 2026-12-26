// The search of new friends: the server answers with a ready table
import $ from '../shared/jquery.js';

$("#friend-search").on("submit", function()
{
	$.post(this.dataset.url, $(this).serialize(), (rows) => $("#result").html(rows));
	return false;
});
