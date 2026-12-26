{{-- The scripts of Vite start after the page is read, so the dark theme is switched on here: otherwise the page flashes white --}}
<script>
	(function()
	{
		var found = document.cookie.match(/(?:^|; )site_theme=(dark|light)/), theme = found && found[1];
		if(!theme) try { theme = localStorage.getItem("theme"); } catch(e) {}
		if(theme == "dark") document.documentElement.className += " dark-theme";
	})();
</script>
