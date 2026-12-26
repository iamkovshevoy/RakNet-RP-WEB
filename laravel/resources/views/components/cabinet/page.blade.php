{{-- The whole page of the cabinet: the head, the menu and the content. Every page of the cabinet starts with it. --}}
@props(['title'])
@php
	$assets = asset('template/cabinet');
	$menu = fn (string ...$names) => request()->routeIs(...array_map(fn ($name) => "cabinet.{$name}", $names)) ? 'active' : '';
@endphp
<!DOCTYPE html>
<html lang="ru">
	<head>
		<meta charset="utf-8">
		<title>{{ config('raknet.project') }} - {{ $title }}</title>
		<meta name="description" content="SAMP RAKNET RolePlay - популярный проект сетевой игры GTA San Andreas">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="csrf-token" content="{{ csrf_token() }}">
		@include('partials.theme-start')
		@include('partials.fonts')
		@vite(['resources/css/cabinet.css', 'resources/js/cabinet.js'])
		@stack('scripts')
		<link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
	</head>
	<body class="smart-style-2 container menu-on-top">
		<header id="header">
			<div id="logo-group">
				<span id="logo"><img src="{{ $assets }}/img/logo.webp" alt="{{ config('raknet.project') }}"></span>
			</div>
			<div class="float-end">
				<div id="hide-menu" class="btn-header float-end">
					<span><a href="javascript:void(0);" data-action="toggleMenu" title="Меню"><i class="fa fa-reorder"></i></a></span>
				</div>
				@if($player)
					<form action="{{ route('cabinet.logout') }}" method="POST" class="btn-header transparent float-end">
						@csrf
						<span><button type="submit" class="header-exit" title="Выйти"><i class="fa fa-sign-out"></i></button></span>
					</form>
				@endif
				<form action="{{ route('cabinet.search') }}" method="GET" class="header-search float-end">
					<input id="search-fld" type="text" name="name" maxlength="24" placeholder="Поиск игроков">
					<button type="submit" title="Искать"><i class="fa fa-search"></i></button>
					<a href="javascript:void(0);" id="cancel-search-js" title="Закрыть поиск"><i class="fa fa-times"></i></a>
				</form>
				<div id="fullscreen" class="btn-header transparent float-end">
					<span><a href="javascript:void(0);" data-action="launchFullscreen" title="На весь экран"><i class="fa fa-arrows-alt"></i></a></span>
				</div>
				<div class="btn-header transparent float-end">
					<span><a href="#" id="theme-button" title="Тёмная тема"><i class="fa fa-moon-o"></i></a></span>
				</div>
			</div>
		</header>
		<aside id="left-panel">
			<nav>
				<ul>
					<x-cabinet.menu-item :href="route('cabinet.home')" icon="home" :class="$menu('home')">Главная</x-cabinet.menu-item>
					<x-cabinet.menu-item :href="config('raknet.forum_url').'/'" icon="group" target="_blank">Форум</x-cabinet.menu-item>
					@if($player)
						<x-cabinet.menu-item :href="route('cabinet.profile')" icon="user" :class="$menu('profile', 'profile.show')">Профиль</x-cabinet.menu-item>
						<x-cabinet.menu-item :href="route('cabinet.settings')" icon="cog" :class="$menu('settings')">Настройки</x-cabinet.menu-item>
						<x-cabinet.menu-item :href="route('cabinet.pay')" icon="rub" :class="$menu('pay', 'pay.*')">Донат</x-cabinet.menu-item>
						<x-cabinet.menu-item :href="route('cabinet.friends')" icon="group" :class="$menu('friends')">Друзья</x-cabinet.menu-item>
						<li class="{{ $menu('shop', 'codes', 'auction.*') }}">
							<a href="#"><i class="fa fa-lg fa-fw fa-shopping-cart"></i> <span class="menu-item-parent">Магазин</span></a>
							<ul>
								<li><a href="{{ route('cabinet.shop') }}">R-Shop @if(config('raknet.shop_sale'))<span class="badge bg-color-green">-50%</span>@endif</a></li>
								<li><a href="{{ route('cabinet.codes') }}">Донат-коды</a></li>
								<li><a href="{{ route('cabinet.auction.index') }}">Аукцион транспорта</a></li>
								<li><a href="{{ route('cabinet.auction.own') }}">Мои лоты</a></li>
							</ul>
						</li>
					@else
						<x-cabinet.menu-item :href="route('cabinet.login')" icon="sign-in" :class="$menu('login', 'login.code')">Вход</x-cabinet.menu-item>
					@endif
					<x-cabinet.menu-item :href="route('cabinet.bio')" icon="database" :class="$menu('bio', 'bio.show')">Биографии</x-cabinet.menu-item>
					<li class="{{ $menu('top.*') }}">
						<a href="#"><i class="fa fa-lg fa-fw fa-child"></i> <span class="menu-item-parent">ТОП</span></a>
						<ul>
							<li><a href="{{ route('cabinet.top.rich') }}">Богачей</a></li>
							<li><a href="{{ route('cabinet.top.level') }}">Уровень</a></li>
						</ul>
					</li>
					<li class="{{ $menu('monitor', 'online') }}">
						<a href="#"><i class="fa fa-lg fa-fw fa-bar-chart-o"></i> <span class="menu-item-parent">Мониторинг</span></a>
						<ul>
							<li><a href="{{ route('cabinet.monitor', 'fuel') }}">Карта АЗС</a></li>
							<li><a href="{{ route('cabinet.monitor', 'bussines') }}">Карта бизнесов</a></li>
							<li><a href="{{ route('cabinet.monitor', 'house') }}">Карта домов</a></li>
							<li><a href="{{ route('cabinet.online') }}">Игроки онлайн</a></li>
						</ul>
					</li>
				</ul>
			</nav>
		</aside>
		<div id="main" role="main">
			<div id="content">
				<div class="row">
					<article class="col-12">{{ $slot }}</article>
				</div>
			</div>
		</div>
		<div class="page-footer">
			<div class="row">
				<div class="col-12 col-md-6"><span class="txt-color-white">{{ config('raknet.project') }} &copy; {{ config('raknet.since') }} - {{ date('Y') }}</span></div>
			</div>
		</div>
		{{-- Never on the pages with a password or a code: one of the counters records the actions --}}
		@if(config('raknet.counters') && ! request()->routeIs('cabinet.login', 'cabinet.login.code', 'cabinet.settings', 'cabinet.forgot', 'cabinet.confirm'))
			@include('partials.counters')
		@endif
	</body>
</html>
