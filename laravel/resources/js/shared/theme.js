// Light and dark theme. The first choice is made earlier, in partials/theme-start.blade.php
(function()
{
	var KEY = "theme", root = document.documentElement;

	// The cabinet and the forum share the choice: the cookie is set for the whole site
	function cookieDomain()
	{
		var host = location.hostname;
		return /^[\d.]+$/.test(host) || host.indexOf(".") < 0 ? "" : "; domain=." + host.split(".").slice(-2).join(".");
	}

	// The cookie comes first: the choice may have been made on the other site
	function read()
	{
		var found = document.cookie.match(/(?:^|; )site_theme=(dark|light)/);
		if(found) return found[1];
		try { return localStorage.getItem(KEY); } catch(e) { return null; }
	}

	function save(value)
	{
		document.cookie = "site_theme=" + value + "; path=/; max-age=31536000; samesite=lax" + cookieDomain();
		try { localStorage.setItem(KEY, value); } catch(e) {}
	}

	// The class on <html> switches the colours, see resources/css/shared/dark.css
	function apply(dark)
	{
		root.className = root.className.replace(/\s*\bdark-theme\b/g, "") + (dark ? " dark-theme" : "");
		var button = document.getElementById("theme-button");
		if(!button) return;
		button.title = dark ? "Светлая тема" : "Тёмная тема";
		button.setAttribute("aria-label", button.title);
		button.firstElementChild.className = dark ? "fa fa-sun-o" : "fa fa-moon-o";
	}

	apply(read() == "dark");

	document.addEventListener("DOMContentLoaded", function()
	{
		var button = document.getElementById("theme-button");
		apply(/\bdark-theme\b/.test(root.className));
		if(!button) return;
		button.addEventListener("click", function(event)
		{
			var dark = !/\bdark-theme\b/.test(root.className);
			event.preventDefault();
			save(dark ? "dark" : "light");
			// Without the fading of the template all colours change at once
			root.className += " theme-switch";
			apply(dark);
			root.offsetWidth;
			document.dispatchEvent(new CustomEvent("themechange"));
			setTimeout(function() { root.className = root.className.replace(/\s*\btheme-switch\b/g, ""); }, 50);
		});
	});

	// Coming back to the tab after the theme was changed on the other site
	document.addEventListener("visibilitychange", function()
	{
		if(!document.hidden) apply(read() == "dark");
	});

	// Other tabs and the map inside the page follow the choice
	window.addEventListener("storage", function(event)
	{
		if(event.key == KEY) apply(event.newValue == "dark");
	});
})();
