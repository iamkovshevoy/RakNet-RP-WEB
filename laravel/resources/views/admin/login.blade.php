{{-- Step 1 of the login: the nick and the password --}}
@extends('layouts.lock')
@section('content')
	<h3>{{ config('raknet.project') }}</h3>
	<p>Вход в админ-панель. Введите ник и пароль, с которыми вы играете.</p>
	<form class="m-t" action="{{ route('login') }}" method="POST">
		@csrf
		@if(session('error'))<x-alert type="danger">{{ session('error') }}</x-alert>@endif
		<div class="form-group">
			<input type="text" class="form-control" placeholder="Игровой ник" name="nick" maxlength="255" autocomplete="username" required value="{{ old('nick') }}">
		</div>
		<div class="form-group">
			<input type="password" class="form-control" placeholder="Пароль" name="password" maxlength="255" autocomplete="current-password" required>
		</div>
		<button class="btn btn-lg btn-primary" type="submit">Войти</button>
	</form>
@endsection
