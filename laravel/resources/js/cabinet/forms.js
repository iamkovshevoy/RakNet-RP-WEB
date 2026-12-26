// What forms and windows have in common
import $ from '../shared/jquery.js';
import { openWindow } from '../shared/bootstrap.js';

// A question before the form is sent
$("[data-confirm]").on("click", function() { return confirm(this.dataset.confirm); });

// Forms with the class "purchase" are sent only once: a double click must not buy twice
$(".purchase").on("submit", function(event)
{
	if($(this).data("sent")) event.preventDefault();
	$(this).data("sent", true);
});
// The page can come back from the memory of the browser
$(window).on("pageshow", () => $(".purchase").removeData("sent"));

// A window that is open from the start: <x-cabinet.modal :open="true">
document.querySelectorAll(".modal[data-open]").forEach(openWindow);
