// The menu on the left and the line on top while the page is loading. The styles of the template look at these classes of <body>.
import $ from '../shared/jquery.js';
import 'metismenu';
import Pace from 'pace-js';

/** Narrower than this, the menu is hidden and the button opens it */
const PHONE_WIDTH = 769;

const menu = $("#side-menu");

// The page is not shorter than the menu
function fit()
{
	$("body").toggleClass("body-small", $(window).width() < PHONE_WIDTH);
	$("#page-wrapper").css("min-height", Math.max($(".navbar-static-side").height(), $(window).height()) + "px");
}

// The login has no menu
if(menu.length)
{
	Pace.start();
	menu.metisMenu({collapseInClass: "show"});
	$(window).on("load resize", fit);
	fit();
}

$(".navbar-minimalize").on("click", function(event)
{
	event.preventDefault();
	$("body").toggleClass("mini-navbar");
	// The open menu appears smoothly. The narrow one must not keep the styles of this effect.
	if(!$("body").is(".mini-navbar") || $("body").is(".body-small")) menu.hide().delay(100).fadeIn(500);
	else menu.stop(true).removeAttr("style");
});
