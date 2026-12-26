// Map of San Andreas for the house, business and petrol station pages. It needs no outside services.

// image is a picture of the whole island, from -3000 to 3000 on both axes
export function WorldMap(root, image)
{
	var WORLD = 6000, HALF = 3000, MAX_SCALE = 0.7;
	var scale = 0, left = 0, top = 0, markers = [], pointers = {}, moved = false, pinch = 0, opened = null;

	// scale: pixels of the screen in one unit of the game, left and top: where the corner of the island is on the screen
	function add(parent, tag, name)
	{
		var node = document.createElement(tag);
		node.className = name;
		parent.appendChild(node);
		return node;
	}

	var canvas = add(root, "canvas", "map-canvas"), layer = add(root, "div", "map-layer"), popup = add(layer, "div", "map-popup");
	var close = add(popup, "button", "map-close"), text = add(popup, "div", "map-text"), controls = add(root, "div", "map-controls");
	var plus = add(controls, "button", ""), minus = add(controls, "button", ""), context = canvas.getContext("2d"), picture = null;
	close.innerHTML = "&times;"; plus.innerHTML = "+"; minus.innerHTML = "&minus;";
	close.title = "Закрыть"; plus.title = "Приблизить"; minus.title = "Отдалить";

	var loading = new Image();
	loading.onload = function() { picture = loading; draw(); };
	loading.src = image;

	// The whole island is on the screen
	function minScale() { return Math.min(root.clientWidth, root.clientHeight) / WORLD; }
	// From the coordinates of the game to the screen. In the game Y grows to the north, on the screen it grows down.
	function screenX(x) { return (x + HALF) * scale + left; }
	function screenY(y) { return (HALF - y) * scale + top; }

	function draw()
	{
		var width = root.clientWidth, height = root.clientHeight, ratio = window.devicePixelRatio || 1;
		canvas.width = width * ratio; canvas.height = height * ratio;
		context.setTransform(ratio, 0, 0, ratio, 0, 0);
		context.fillStyle = "#3b566a";
		context.fillRect(0, 0, width, height);
		if(picture) context.drawImage(picture, left, top, WORLD * scale, WORLD * scale);
		for(var i = 0; i < markers.length; i++)
		{
			markers[i].node.style.transform = "translate(" + screenX(markers[i].x) + "px," + screenY(markers[i].y) + "px) translate(-50%,-50%)";
		}
		if(opened) popup.style.transform = "translate(" + screenX(opened.x) + "px," + (screenY(opened.y) - 14) + "px) translate(-50%,-100%)";
	}

	// The island cannot be dragged away from the screen
	function limit()
	{
		var size = WORLD * scale, width = root.clientWidth, height = root.clientHeight;
		left = size <= width ? (width - size) / 2 : Math.min(0, Math.max(width - size, left));
		top = size <= height ? (height - size) / 2 : Math.min(0, Math.max(height - size, top));
	}

	// The point under the cursor stays in its place
	function zoom(factor, x, y)
	{
		var next = Math.min(MAX_SCALE, Math.max(minScale(), scale * factor));
		left = x - (x - left) * next / scale;
		top = y - (y - top) * next / scale;
		scale = next;
		limit(); draw();
	}

	function zoomCenter(factor) { zoom(factor, root.clientWidth / 2, root.clientHeight / 2); }
	function hide() { opened = null; popup.style.display = "none"; }

	function show(marker)
	{
		opened = marker;
		text.innerHTML = marker.text;
		popup.style.display = "block";
		// The window must fit into the map
		var x = screenX(marker.x), y = screenY(marker.y), half = popup.offsetWidth / 2 + 10, up = popup.offsetHeight + 24;
		if(x < half) left += half - x;
		if(x > root.clientWidth - half) left -= x - root.clientWidth + half;
		if(y < up) top += up - y;
		draw();
	}

	function distance()
	{
		var keys = Object.keys(pointers), a = pointers[keys[0]], b = pointers[keys[1]];
		return Math.sqrt(Math.pow(a.x - b.x, 2) + Math.pow(a.y - b.y, 2));
	}

	root.addEventListener("wheel", function(event)
	{
		var box = root.getBoundingClientRect();
		event.preventDefault();
		zoom(event.deltaY < 0 ? 1.25 : 0.8, event.clientX - box.left, event.clientY - box.top);
	}, {passive: false});
	root.addEventListener("pointerdown", function(event)
	{
		if(popup.contains(event.target) || controls.contains(event.target)) return;
		pointers[event.pointerId] = {x: event.clientX, y: event.clientY, startX: event.clientX, startY: event.clientY};
		if(Object.keys(pointers).length == 1) moved = false;
		else pinch = distance();
	});
	window.addEventListener("pointermove", function(event)
	{
		var point = pointers[event.pointerId];
		if(!point) return;
		if(Math.abs(event.clientX - point.startX) + Math.abs(event.clientY - point.startY) > 4) moved = true;
		var count = Object.keys(pointers).length;
		if(count == 1) { left += event.clientX - point.x; top += event.clientY - point.y; }
		point.x = event.clientX; point.y = event.clientY;
		if(count == 2 && pinch > 0)
		{
			var now = distance(), keys = Object.keys(pointers), box = root.getBoundingClientRect();
			zoom(now / pinch, (pointers[keys[0]].x + pointers[keys[1]].x) / 2 - box.left, (pointers[keys[0]].y + pointers[keys[1]].y) / 2 - box.top);
			pinch = now;
		}
		else if(moved) { limit(); draw(); }
	});
	function release(event) { delete pointers[event.pointerId]; pinch = 0; }
	window.addEventListener("pointerup", release);
	window.addEventListener("pointercancel", release);
	canvas.addEventListener("click", function() { if(!moved) hide(); });
	window.addEventListener("resize", function() { scale = Math.max(scale, minScale()); limit(); draw(); });
	close.addEventListener("click", hide);
	plus.addEventListener("click", function() { zoomCenter(1.5); });
	minus.addEventListener("click", function() { zoomCenter(1 / 1.5); });

	scale = minScale();
	limit(); draw();

	this.addMarker = function(icon, x, y, description)
	{
		var node = add(layer, "img", "map-marker"), marker = {node: node, x: x, y: y, text: description};
		node.src = icon; node.alt = ""; node.draggable = false;
		node.addEventListener("click", function() { if(!moved) show(marker); });
		markers.push(marker);
	};
	this.draw = draw;
}
