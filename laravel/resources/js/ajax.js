import $ from './jquery.js';

/**
 * The common part of all requests without a reload. The key of the session goes with every request to our own site.
 * describe gets the status of a failed request and returns the text for the player, or nothing.
 */
export function startAjax(describe)
{
	$.ajaxPrefilter(function(options, original, request)
	{
		if(!options.crossDomain) request.setRequestHeader("X-CSRF-TOKEN", $("meta[name=csrf-token]").attr("content"));
	});
	$(document).on("ajaxError", function(event, request)
	{
		const text = describe(request.status);
		if(text) alert(text);
	});
}
