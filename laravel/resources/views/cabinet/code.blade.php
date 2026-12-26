{{-- Step 2 of the login: the security code --}}
<x-cabinet.page title="Код безопасности">
	<div class="row">
		<div class="col-12 col-md-8 offset-md-2 col-lg-6 offset-lg-3 col-xl-4 offset-xl-4">
			<div class="well no-padding">
				<form action="{{ route('cabinet.login.code') }}" method="POST" class="smart-form client-form">
					@csrf
					<header>Код безопасности</header>
					<fieldset>
						@if(session('error'))<x-alert type="danger">{{ session('error') }}</x-alert>@endif
						<p>{{ $name }}, для вашего аккаунта включён код безопасности. Наберите его кнопками.</p>
						@include('partials.keypad', ['name' => 'code'])
					</fieldset>
					<footer>
						<button type="submit" class="btn btn-light" formaction="{{ route('cabinet.logout') }}">Выйти</button>
						<a href="{{ route('cabinet.forgot') }}" class="btn btn-light">Забыли код?</a>
					</footer>
				</form>
			</div>
		</div>
	</div>
</x-cabinet.page>
