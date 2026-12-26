@use('App\Models\Member')
<x-cabinet.page title="Настройки">
	@if(session('result'))<x-alert :type="session('result')[0]">{{ session('result')[1] }}</x-alert>@endif
	<div class="row">
		<div class="col-xs-12 col-md-4">
			<form action="{{ route('cabinet.settings.password') }}" method="POST" class="smart-form">
				@csrf
				<fieldset>
					<x-alert type="info">Смена пароля</x-alert>
					<input type="text" name="nick" value="{{ $member->name }}" autocomplete="username" hidden>
					@foreach(['oldpassword' => 'Введите текущий пароль', 'newpassword' => 'Введите новый пароль', 'newpasswordtwo' => 'Введите новый пароль ещё раз'] as $name => $hint)
						<section>
							<label class="input"><input type="password" name="{{ $name }}" placeholder="{{ $hint }}" aria-label="{{ $hint }}" maxlength="255" autocomplete="{{ $name === 'oldpassword' ? 'current-password' : 'new-password' }}" required></label>
						</section>
					@endforeach
					<div class="note">От 6 до 24 символов: латинские буквы, цифры и знаки, кроме пробела и &amp; &lt; &gt; &quot; ' $ ! \. Пароль сменится и в игре, и на форуме.</div>
					<br>
					<button type="submit" class="btn btn-sm btn-success">Сменить</button>
				</fieldset>
			</form>
		</div>
		<div class="col-xs-12 col-md-4">
			@if((string) $member->code !== '')
				<form action="{{ route('cabinet.settings.code.off') }}" method="POST" class="smart-form">
					@csrf
					<fieldset>
						<x-alert type="info">Код безопасности включён. Чтобы выключить его, наберите код.</x-alert>
						@include('partials.keypad', ['name' => 'offcode'])
						<br>
						<a href="{{ route('cabinet.forgot') }}">Забыли код?</a>
					</fieldset>
				</form>
			@else
				<form action="{{ route('cabinet.settings.code.on') }}" method="POST" class="smart-form">
					@csrf
					<fieldset>
						<x-alert type="info">Код безопасности</x-alert>
						<p>Код спрашивается при входе в кабинет после пароля. Он придёт на почту аккаунта.</p>
						<br>
						<button type="submit" class="btn btn-sm btn-success">Включить</button>
					</fieldset>
				</form>
			@endif
		</div>
		<div class="col-xs-12 col-md-4">
			<form action="{{ route('cabinet.settings.privacy') }}" method="POST" class="smart-form">
				@csrf
				<fieldset>
					<x-alert type="info">Настройки приватности</x-alert>
					<section>
						<label class="select">
							<select name="select" aria-label="Кто видит профиль">
								<option value="{{ Member::PROFILE_OPEN }}">Разрешить просмотр основной информации всем пользователям</option>
								<option value="{{ Member::PROFILE_CLOSED }}" @selected($member->profile_setup === Member::PROFILE_CLOSED)>Запретить просмотр профиля</option>
							</select>
							<i></i>
						</label>
					</section>
					<button type="submit" class="btn btn-sm btn-success">Обновить</button>
				</fieldset>
			</form>
		</div>
	</div>
	<hr>
	<h4>История авторизаций</h4>
	<br>
	<x-cabinet.table class="data-table" :titles="['Номер авторизации', 'Имя', 'Метод', 'IP', 'Дата']">
		@foreach($history as $login)
			<tr>
				<td>#{{ $login->id }}</td>
				<td>{{ $login->name }}</td>
				<td>{{ $login->browser }}</td>
				<td>{{ $login->ip }}</td>
				<td>{{ date('d.m.Y в H:i', $login->time) }}</td>
			</tr>
		@endforeach
	</x-cabinet.table>
	<x-slot:script>
		@include('partials.keypad-script')
		@include('partials.cabinet-table')
	</x-slot:script>
</x-cabinet.page>
