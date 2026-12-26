{{-- The map with the marks. It is shown in a frame on pages of the panel and the cabinet. --}}
@php($assets = asset('template/cabinet/img'))
<!DOCTYPE html>
<html lang="ru">
	<head>
		<meta charset="utf-8">
		<title>{{ $title }}</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		@include('partials.theme-start')
		@vite(['resources/css/map.css', 'resources/css/theme.css', 'resources/js/theme.js', 'resources/js/map.js'])
	</head>
	<body>
		<div id="map" data-image="{{ $assets }}/map.jpg" data-icons="{{ $assets }}/icons"></div>
		<script id="map-marks" type="application/json">@json($marks)</script>
	</body>
</html>
