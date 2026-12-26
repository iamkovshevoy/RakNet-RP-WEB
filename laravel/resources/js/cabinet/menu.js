// The menu and the buttons of the header. The styles of the template look at these classes of <body>.
import $ from '../shared/jquery.js';

/** Narrower than this, the menu is hidden behind the button, as in the styles of the template */
const PHONE_WIDTH = 979;

const phone = /iphone|ipad|ipod|android|blackberry|mini|windows\sce|palm/i.test(navigator.userAgent);
$("body").addClass(phone ? "mobile-detected" : "desktop-detected");

const fit = () => $("body").toggleClass("mobile-view-activated", $(window).width() < PHONE_WIDTH);
$(window).on("resize", fit);
fit();

$("[data-action=toggleMenu]").on("click", function(event)
{
	event.preventDefault();
	if($(window).width() >= PHONE_WIDTH) return;
	$("html").toggleClass("hidden-menu-mobile-lock");
	$("body").toggleClass("hidden-menu");
});

$("[data-action=launchFullscreen]").on("click", function(event)
{
	event.preventDefault();
	if(document.fullscreenElement) document.exitFullscreen();
	else document.documentElement.requestFullscreen?.();
});
$(document).on("fullscreenchange", () => $("body").toggleClass("full-screen", !!document.fullscreenElement));
