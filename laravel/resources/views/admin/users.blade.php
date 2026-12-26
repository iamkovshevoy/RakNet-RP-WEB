{{-- The search of players. The results come without a reload, see users-found. --}}
@extends('layouts.main')
@section('title', 'Просмотр профиля')
@section('content')
	<x-box>
		<form class="search-form" id="user-search" data-url="{{ route('users.search') }}">
			<input type="text" placeholder="Ник или его часть" name="name" class="form-control">
			<input type="text" placeholder="Или точный номер аккаунта" name="userid" class="form-control">
			<button class="btn btn-white" type="submit">Искать</button>
		</form>
		<table class="table">
			<thead><tr><th>Имя игрока</th><th>Номер аккаунта</th><th>Уровень</th></tr></thead>
			<tbody id="result"></tbody>
		</table>
	</x-box>
@endsection
