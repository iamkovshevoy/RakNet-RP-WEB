<?php
if(!isset($namebiz)) die("Hacking attempt!");
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta charset="utf-8">
		<title>RAKNET ROLE PLAY :: ONLINE MAP</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
		<style type="text/css">
			html, body, #map { height: 100%; margin: 0; padding: 0; }
			#map { position: relative; overflow: hidden; font: 13px/1.5 Arial, sans-serif; color: #333; cursor: grab; touch-action: none; -webkit-user-select: none; user-select: none; }
			#map:active { cursor: grabbing; }
			.map-canvas { position: absolute; left: 0; top: 0; width: 100%; height: 100%; }
			.map-layer { position: absolute; left: 0; top: 0; }
			.map-marker { position: absolute; left: 0; top: 0; cursor: pointer; }
			.map-popup { display: none; position: absolute; left: 0; top: 0; z-index: 2; width: 230px; padding: 12px 28px 12px 14px; background: #fff; border-radius: 4px; box-shadow: 0 2px 10px rgba(0,0,0,0.35); cursor: auto; -webkit-user-select: text; user-select: text; }
			.map-popup h3 { margin: 0 0 6px; font-size: 15px; }
			.map-close { position: absolute; right: 4px; top: 2px; border: 0; background: none; font-size: 20px; line-height: 24px; color: #666; cursor: pointer; }
			.map-controls { position: absolute; right: 12px; top: 12px; z-index: 3; }
			.map-controls button { display: block; width: 36px; height: 36px; margin-bottom: 4px; border: 0; border-radius: 4px; background: #2c3742; color: #fff; font-size: 20px; cursor: pointer; }
		</style>
		<link rel="stylesheet" href="<?php echo $url . "/" . template;?>css/theme.css?v=3">
		<script src="<?php echo $url . "/" . template;?>js/theme.js?v=2"></script>
	</head>
	<body>
		<div id="map"></div>
		<script src="<?php echo $url . "/" . template;?>js/worldmap.js"></script>
		<script>
			var worldMap = new WorldMap(document.getElementById("map"), "<?php echo $url . "/" . template;?>img/map.jpg");
			function AddLocation(icon, x, y, description)
			{
				worldMap.addMarker(icon, x, y, description);
			}
			<?php echo $namebiz; ?>
			worldMap.draw();
		</script>
	</body>
</html>
