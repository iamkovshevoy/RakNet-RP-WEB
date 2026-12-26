<script>
	$(".biography").each(function()
	{
		var frame = this;
		function fit()
		{
			var page = frame.contentDocument, colors = getComputedStyle(document.body);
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
</script>
