// What the player pays with the discount and how much money of the game it is. Only a hint: the server counts again.
import $ from '../shared/jquery.js';

$("#money").on("input", function()
{
	const money = /^[1-9]\d*$/.test(this.value) ? Number(this.value) : 0;
	$("#total").text(Math.round(money * (100 - this.dataset.discount)) / 100);
	$("#cash").text((money * this.dataset.rate).toLocaleString("en-US"));
});
