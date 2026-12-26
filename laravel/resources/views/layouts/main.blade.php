{{-- The panel after the login: the menu on the left, the line on top and the page in the middle. Pages fill the sections "title" and "content". --}}
<!DOCTYPE html>
<html>
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="csrf-token" content="{{ csrf_token() }}">
		<title>{{ config('raknet.project') }} | Admin</title>
		@vite('resources/css/panel-libraries.css')
		<link href="{{ asset('template/raknet/css/style.css') }}" rel="stylesheet">
		@yield('style')
		@vite('resources/css/panel.css')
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
		{{-- Scripts with "defer" and scripts of Vite run in this order after the page is read: the theme needs the libraries --}}
		@vite('resources/js/panel.js')
		<script src="{{ asset('template/raknet/js/inspinia.js') }}" defer></script>
		@yield('script')
	</body>
</html>
