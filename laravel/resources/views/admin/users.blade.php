@extends('layouts.main')
@section('title', 'Просмотр профиля')
@section('content')
	<x-box>
		<form class="search-form" onsubmit="searchUsers(); return false;">
			<input type="text" placeholder="Ник или его часть" id="name" class="form-control">
			<input type="text" placeholder="Или точный номер аккаунта" id="userid" class="form-control">
			<button class="btn btn-white" type="submit">Искать</button>
		</form>
		<table class="table">
			<thead><tr><th>Имя игрока</th><th>Номер аккаунта</th><th>Уровень</th></tr></thead>
			<tbody id="result"></tbody>
		</table>
	</x-box>
@endsection
@section('script')
	<script>
		function searchUsers()
		{
			$.post("{{ route('users.search') }}", {name: $("#name").val(), userid: $("#userid").val()}, function(rows) { $("#result").html(rows); });
		}
	</script>
@endsection
