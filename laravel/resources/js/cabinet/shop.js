// The window with cars shows the one that is chosen. Its picture is loaded only then.
import $ from '../shared/jquery.js';

$("#car").on("change", function()
{
	const image = $(".shop-car").prop("hidden", true).filter("[data-model='" + this.value + "']").prop("hidden", false).find("img");
	image.attr("src", image.data("src"));
});
