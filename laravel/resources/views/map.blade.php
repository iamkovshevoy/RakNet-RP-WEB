@php($assets = asset('template/cabinet'))
<!DOCTYPE html>
<html lang="ru">
	<head>
		<meta charset="utf-8">
		<title>{{ $title }}</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" href="{{ $assets }}/css/map.css">
		<link rel="stylesheet" href="{{ $assets }}/css/theme.css">
		<script src="{{ $assets }}/js/theme.js"></script>
	</head>
	<body>
		<div id="map"></div>
		<script src="{{ $assets }}/js/worldmap.js"></script>
		<script>
			var worldMap = new WorldMap(document.getElementById("map"), "{{ $assets }}/img/map.jpg");

			// Names are written by players: they get into the window only as text
			function element(tag, text)
			{
				var node = document.createElement(tag);
				node.textContent = text;
				return node.outerHTML;
			}

			{{ Illuminate\Support\Js::from($marks) }}.forEach(function(mark)
			{
				var lines = mark.lines.map(function(line) { return element("b", line[0] + ":") + " " + element("span", line[1]) + (line[2] ? ' <span style="color: green;">$</span>' : ""); });
				worldMap.addMarker("{{ $assets }}/img/icons/" + mark.icon + ".png", mark.x, mark.y, element("h3", mark.title) + lines.join("<br>"));
			});
			worldMap.draw();
		</script>
	</body>
</html>
