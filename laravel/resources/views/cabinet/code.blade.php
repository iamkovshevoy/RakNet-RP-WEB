<x-cabinet.page title="Код безопасности">
	<div class="row">
		<div class="col-xs-12 col-sm-8 col-sm-offset-2 col-md-6 col-md-offset-3 col-lg-4 col-lg-offset-4">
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
						<button type="submit" class="btn btn-default" formaction="{{ route('cabinet.logout') }}">Выйти</button>
						<a href="{{ route('cabinet.forgot') }}" class="btn btn-default">Забыли код?</a>
					</footer>
				</form>
			</div>
		</div>
	</div>
	<x-slot:script>
		@include('partials.keypad-script')
	</x-slot:script>
</x-cabinet.page>
