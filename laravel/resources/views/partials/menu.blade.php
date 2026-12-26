{{-- The menu of the panel. A section is shown only if the level of the administrator opens it. --}}
@php
	$items = [
		['index', 'home', [], 'fa-home', 'Главная'],
		['getban', 'bans.my', [], 'fa-database', 'Мои блокировки'],
		['getban', 'bans.all', [], 'fa-database', 'История блокировок'],
		['bio', 'bio', [], 'fa-info', 'Проверка биографий'],
		['user', 'users', [], 'fa-user', 'Просмотр профиля'],
	];
	$can = fn (string $section) => \App\Services\PanelAuth::allowed($admin, $section);
@endphp
<li class="nav-header">
	<div class="dropdown profile-element">
		<span>@include('partials.avatar', ['member' => $admin, 'class' => 'img-circle', 'size' => 48])</span>
		<span class="clear">
			<span class="block m-t-xs"><strong class="font-bold">{{ $admin->styled() }}</strong></span>
			<span class="text-muted text-xs block">Администратор {{ $admin->Admin }} LVL</span>
		</span>
	</div>
	<div class="logo-element">IN+</div>
</li>
@foreach($items as [$section, $route, $parameters, $icon, $name])
	@if($can($section))
		<li><a href="{{ route($route, $parameters) }}"><i class="fa {{ $icon }}"></i> <span class="nav-label">{{ $name }}</span> </a></li>
	@endif
@endforeach
@if($can('getinfo'))
	<li>
		<a href="#"><i class="fa fa-bar-chart-o"></i> <span class="nav-label">Мониторинг</span><span class="fa arrow"></span></a>
		<ul class="nav nav-second-level">
			<li><a href="{{ route('property', 'biz') }}">Бизнесов</a></li>
			<li><a href="{{ route('property', 'azs') }}">АЗС</a></li>
			<li><a href="{{ route('property', 'house') }}">Домов</a></li>
		</ul>
	</li>
@endif
@if($can('param'))
	<li><a href="{{ route('deletion') }}"><i class="fa fa-edit"></i> <span class="nav-label">Удаление аккаунтов</span> </a></li>
@endif
