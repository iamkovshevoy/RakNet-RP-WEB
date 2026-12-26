<!DOCTYPE html>
<html>
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>{{ config('raknet.project') }}</title>
		<link href="{{ asset('template/raknet/css/bootstrap.min.css') }}" rel="stylesheet">
		<link href="{{ asset('template/raknet/font-awesome/css/font-awesome.css') }}" rel="stylesheet">
		<link href="{{ asset('template/raknet/css/animate.css') }}" rel="stylesheet">
		<link href="{{ asset('template/raknet/css/style.css') }}" rel="stylesheet">
		<link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
	</head>
	<body class="gray-bg">
		<div class="middle-box text-center loginscreen animated fadeInDown">
			<div>
				@yield('content')
			</div>
		</div>
		<script src="{{ asset('template/raknet/js/jquery-2.1.1.js') }}"></script>
		<script src="{{ asset('template/raknet/js/bootstrap.min.js') }}"></script>
		@yield('script')
	</body>
</html>
