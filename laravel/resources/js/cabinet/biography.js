// Biographies are HTML of players, so they are shown in frames, see partials/player/biography
import $ from '../shared/jquery.js';

// The frame takes the height of its text and the colours of the page
$(".biography").each(function()
{
	const frame = this;
	function fit()
	{
		const page = frame.contentDocument, colors = getComputedStyle(document.body);
		if(!page || !page.body) return;
		// Without this the browser paints the frame white in the dark theme
		page.documentElement.style.colorScheme = getComputedStyle(document.documentElement).colorScheme;
		page.body.style.margin = 0;
		page.body.style.font = colors.font;
		page.body.style.color = colors.color;
		page.body.style.overflowWrap = "anywhere";
		frame.style.height = "0";
		frame.style.height = page.documentElement.scrollHeight + 5 + "px";
	}
	frame.addEventListener("load", fit);
	document.addEventListener("themechange", fit);
	window.addEventListener("resize", fit);
	fit();
});

// "I like it" works once, the answer of the server is the new text of the button
$("#like").one("click", function()
{
	const button = $(this);
	$.post(this.dataset.url, (answer) => button.text(answer).removeClass("btn-success").addClass("btn-primary"));
});
