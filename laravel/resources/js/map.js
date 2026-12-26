// The start of the map page, see views/map.blade.php. The page gives the marks as JSON, WorldMap draws them.
import './shared/theme.js';
import { WorldMap } from './map/worldmap.js';

const root = document.getElementById('map');
const marks = JSON.parse(document.getElementById('map-marks').textContent);
const map = new WorldMap(root, root.dataset.image);

// Names are written by players: they get into the window only as text
function element(tag, text)
{
	const node = document.createElement(tag);
	node.textContent = text;
	return node.outerHTML;
}

for(const mark of marks)
{
	const lines = mark.lines.map((line) => element('b', line[0] + ':') + ' ' + element('span', line[1]) + (line[2] ? ' <span style="color: green;">$</span>' : ''));
	map.addMarker(root.dataset.icons + '/' + mark.icon + '.webp', mark.x, mark.y, element('h3', mark.title) + lines.join('<br>'));
}
map.draw();
