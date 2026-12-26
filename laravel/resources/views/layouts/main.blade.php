<!DOCTYPE html>
<html>
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>{{ config('raknet.project') }} | Admin</title>
		<link href="{{ asset('template/raknet/css/bootstrap.min.css') }}" rel="stylesheet">
		<link href="{{ asset('template/raknet/font-awesome/css/font-awesome.css') }}" rel="stylesheet">
		<link href="{{ asset('template/raknet/css/animate.css') }}" rel="stylesheet">
		<link href="{{ asset('template/raknet/css/style.css') }}" rel="stylesheet">
		@yield('style')
		<link href="{{ asset('template/raknet/css/panel.css') }}" rel="stylesheet">
		<link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
	</head>
	<body>
		<div id="wrapper">
			<nav class="navbar-default navbar-static-side" role="navigation">
				<div class="sidebar-collapse">
					<ul class="nav" id="side-menu">
						@include('partials.menu')
					</ul>
				</div>
			</nav>
			<div id="page-wrapper" class="gray-bg">
				<div class="row border-bottom">
					<nav class="navbar navbar-static-top" role="navigation" style="margin-bottom: 0">
						<div class="navbar-header">
							<a class="navbar-minimalize minimalize-styl-2 btn btn-primary" href="#"><i class="fa fa-bars"></i> </a>
						</div>
						<form class="navbar-right" action="{{ route('logout') }}" method="POST" style="padding: 14px 25px 0 0">
							@csrf
							<button class="btn btn-white btn-sm" type="submit"><i class="fa fa-sign-out"></i> Выйти</button>
						</form>
					</nav>
				</div>
				<div class="row wrapper border-bottom white-bg page-heading">
					<div class="col-sm-4">
						<h2>@yield('title')</h2>
					</div>
				</div>
				<div class="wrapper wrapper-content animated fadeInRight">
					<div class="row">
						@yield('content')
					</div>
				</div>
				<div class="footer">
					<div>
						<strong>Copyright</strong> {{ config('raknet.project') }} &copy; {{ config('raknet.since') }} - {{ date('Y') }}
					</div>
				</div>
			</div>
		</div>
		<script src="{{ asset('template/raknet/js/jquery-2.1.1.js') }}"></script>
		<script>
			// The key of the session goes with every request to our own site
			$.ajaxPrefilter(function(options, original, request)
			{
				if(!options.crossDomain) request.setRequestHeader("X-CSRF-TOKEN", "{{ csrf_token() }}");
			});
			$(document).ajaxError(function(event, request)
			{
				if(request.status == 403 || request.status == 419) alert("Вход устарел. Обновите страницу.");
				else alert("Произошла ошибка при обработке запроса");
			});
		</script>
		<script src="{{ asset('template/raknet/js/bootstrap.min.js') }}"></script>
		<script src="{{ asset('template/raknet/js/plugins/metisMenu/jquery.metisMenu.js') }}"></script>
		<script src="{{ asset('template/raknet/js/plugins/slimscroll/jquery.slimscroll.min.js') }}"></script>
		<script src="{{ asset('template/raknet/js/inspinia.js') }}"></script>
		<script src="{{ asset('template/raknet/js/plugins/pace/pace.min.js') }}"></script>
		@yield('script')
	</body>
</html>
