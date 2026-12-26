{{-- The panel after the login: the menu on the left, the line on top and the page in the middle. Pages fill the sections "title" and "content". --}}
<!DOCTYPE html>
<html>
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="csrf-token" content="{{ csrf_token() }}">
		<title>{{ config('raknet.project') }} | Admin</title>
		@include('partials.fonts')
		@vite(['resources/css/panel.css', 'resources/js/panel.js'])
		@stack('scripts')
		<link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
	</head>
	<body>
		<div id="wrapper">
			<nav class="navbar-static-side">
				<div class="sidebar-collapse">
					<ul class="nav" id="side-menu">
						@include('partials.menu')
					</ul>
				</div>
			</nav>
			<div id="page-wrapper" class="gray-bg">
				<div class="top-line border-bottom">
					<nav class="d-flex align-items-start justify-content-md-between">
						<a class="navbar-minimalize btn btn-primary" href="#"><i class="fa fa-bars"></i> </a>
						<form action="{{ route('logout') }}" method="POST">
							@csrf
							<button class="btn btn-light btn-sm" type="submit"><i class="fa fa-sign-out"></i> Выйти</button>
						</form>
					</nav>
				</div>
				<div class="row wrapper border-bottom white-bg page-heading">
					<div class="col-md-4">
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
	</body>
</html>
