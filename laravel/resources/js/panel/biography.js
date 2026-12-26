// The check of a biography: the decision is sent as soon as it is chosen
import $ from '../shared/jquery.js';

$("#review").on("submit", () => false);
$("#decision").on("change", function()
{
	const form = $("#review");
	if(this.value !== "") $.post(form.data("url"), form.serialize(), (answer) => alert(answer));
});
