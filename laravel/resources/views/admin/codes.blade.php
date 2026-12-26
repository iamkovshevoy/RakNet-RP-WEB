@extends('layouts.lock')
@section('content')
	<div class="m-b-md">@include('partials.avatar', ['class' => 'img-circle circle-border'])</div>
	<h3>{{ $member->name }}</h3>
	<p>Для того чтобы попасть в админ панель необходимо авторизоваться.</p>
	<form class="m-t" action="{{ route('login.codes') }}" method="POST" autocomplete="off">
		@csrf
		<x-alert :type="$type">{{ $text }}</x-alert>
		<div class="form-group">
			<input type="text" class="form-control" placeholder="Введите код отправленный на почту" name="letter" inputmode="numeric" required>
		</div>
		<div class="form-group">
			<input type="password" class="form-control" placeholder="Код безопасности" readonly maxlength="10" id="code" name="code" required>
		</div>
		<table align="center">
			@foreach([['1', '2', '3'], ['4', '5', '6'], ['7', '8', '9'], ['', '0', '']] as $row)
				<tr>
					@foreach($row as $digit)
						<td>@if($digit !== '')<div class="btn btn-lg btn-primary" onclick="pinAppend('{{ $digit }}');">{{ $digit }}</div>@endif</td>
					@endforeach
				</tr>
			@endforeach
		</table>
		<button class="btn btn-lg btn-primary" type="submit">Войти</button>
	</form>
@endsection
@section('script')
	<script>
		function pinAppend(value)
		{
			var code = document.getElementById("code");
			code.value = (code.value + value).substring(0, 10);
		}
	</script>
@endsection
