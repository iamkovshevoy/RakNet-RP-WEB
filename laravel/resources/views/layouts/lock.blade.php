{{-- The page without the menu: the login of the panel and the errors of both sites --}}
<!DOCTYPE html>
<html>
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>{{ config('raknet.project') }}</title>
		@include('partials.fonts')
		@vite(['resources/css/panel.css', 'resources/js/panel.js'])
		<link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
	</head>
	<body class="gray-bg">
		<div class="middle-box text-center loginscreen animated fadeInDown">
			<div>
				@yield('content')
			</div>
		</div>
	</body>
</html>
