// One window for bids on all lots: the button of a lot fills it in
import $ from '../shared/jquery.js';
import { openWindow } from '../shared/bootstrap.js';

$(document).on("click", ".bid", function()
{
	const lot = this.dataset;
	$("#bid-lot").val(lot.lot);
	$("#bid-name").text(lot.name + ", ваша ставка");
	$("#bid-note").text("Больше " + lot.price + "$");
	$("#bid-price").val("");
	openWindow("#auction-bid");
});
