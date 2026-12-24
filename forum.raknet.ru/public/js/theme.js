// Light and dark theme of the forum. Loaded in <head>, so that the page is not shown in the wrong theme first
(function()
{
	var KEY = "theme", root = document.documentElement, link = null;
	var MOON = '<svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M20.7 14.6A9 9 0 0 1 9.4 3.3 9 9 0 1 0 20.7 14.6z"/></svg>';
	var SUN = '<svg viewBox="0 0 24 24" width="16" height="16"><circle cx="12" cy="12" r="5" fill="currentColor"/><path stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M12 1v3M12 20v3M1 12h3M20 12h3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/></svg>';

	// The cabinet and the forum share the choice: the cookie is set for the whole site
	function cookieDomain()
	{
		var host = location.hostname;
		return /^[\d.]+$/.test(host) || host.indexOf(".") < 0 ? "" : "; domain=." + host.split(".").slice(-2).join(".");
	}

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

	function isDark()
	{
		return /\bdark-theme\b/.test(root.className);
	}

	// The text field of the editor is a page of its own
	function paintEditor(editor)
	{
		var body = editor.document && editor.document.getBody && editor.document.getBody();
		if(!body) return;
		body.setStyle("background-color", isDark() ? "#161c22" : "");
		body.setStyle("color", isDark() ? "#dfe5ea" : "");
	}

	function paintEditors()
	{
		if(!window.CKEDITOR || !CKEDITOR.instances) return;
		for(var name in CKEDITOR.instances) paintEditor(CKEDITOR.instances[name]);
	}

	// Names of groups and posts have colours of their own: the dark ones are made lighter
	function paintTexts()
	{
		var list = document.querySelectorAll('#ipbwrapper [style*="color"], #ipbwrapper font[color], .popupWrapper [style*="color"]');
		for(var i = 0; i < list.length; i++)
		{
			var node = list[i], own = node.getAttribute("data-light-color");
			if(!isDark())
			{
				if(own !== null)
				{
					node.style.color = own;
					node.removeAttribute("data-light-color");
				}
				continue;
			}
			if(own !== null || node.style.backgroundColor || node.id == "ptColorInput" || !(node.style.color || node.color)) continue;
			var c = getComputedStyle(node).color.match(/[\d.]+/g);
			// Mixed with white until it can be read on a dark block
			for(var step = 0, part = 0; step < 9 && (0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]) * (1 - part) + 255 * part < 130; step++) part += 0.1;
			if(!part) continue;
			node.setAttribute("data-light-color", node.style.color);
			node.style.color = "rgb(" + [0, 1, 2].map(function(n) { return Math.round(c[n] * (1 - part) + 255 * part); }).join(",") + ")";
		}
	}

	function apply(dark)
	{
		root.className = root.className.replace(/\s*\bdark-theme\b/g, "") + (dark ? " dark-theme" : "");
		paintEditors();
		paintTexts();
		if(!link) return;
		link.title = dark ? "Светлая тема" : "Тёмная тема";
		link.setAttribute("aria-label", link.title);
		link.innerHTML = dark ? SUN : MOON;
	}

	apply(read() == "dark");

	document.addEventListener("DOMContentLoaded", function()
	{
		var list = document.querySelector("#user_navigation > ul");
		if(list)
		{
			var item = document.createElement("li");
			link = document.createElement("a");
			link.id = "theme-button";
			link.href = "#";
			link.addEventListener("click", function(event)
			{
				var dark = !isDark();
				event.preventDefault();
				save(dark ? "dark" : "light");
				apply(dark);
			});
			item.appendChild(link);
			list.insertBefore(item, list.firstChild);
			apply(isDark());
		}
		else apply(isDark());

		// Parts of the page loaded later
		var timer = 0;
		new MutationObserver(function()
		{
			clearTimeout(timer);
			timer = setTimeout(paintTexts, 50);
		}).observe(document.body, {childList: true, subtree: true});

		if(window.CKEDITOR) CKEDITOR.on("instanceReady", function(event)
		{
			paintEditor(event.editor);
			event.editor.on("contentDom", function() { paintEditor(event.editor); });
		});
	});

	// Coming back to the tab after the theme was changed on the other site
	document.addEventListener("visibilitychange", function()
	{
		if(!document.hidden) apply(read() == "dark");
	});

	window.addEventListener("storage", function(event)
	{
		if(event.key == KEY) apply(event.newValue == "dark");
	});
})();
