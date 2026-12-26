{{-- Step 1 of the login: the nick and the password --}}
<x-cabinet.page title="Вход">
	<div class="row">
		<div class="col-12 col-md-8 offset-md-2 col-lg-6 offset-lg-3 col-xl-4 offset-xl-4">
			<div class="well no-padding">
				<form action="{{ route('cabinet.login') }}" method="POST" class="smart-form client-form">
					@csrf
					<header>Вход в личный кабинет</header>
					<fieldset>
						@if(session('error'))<x-alert type="danger">{{ session('error') }}</x-alert>@endif
						<p>Введите ник и пароль, с которыми вы зарегистрировались в игре. Если аккаунта ещё нет, создайте его на сервере.</p>
						<section>
							<label class="label" for="login">Игровой ник</label>
							<label class="input">
								<i class="icon-append fa fa-user"></i>
								<input type="text" name="login" id="login" value="{{ old('login') }}" maxlength="255" autocomplete="username" required>
							</label>
						</section>
						<section>
							<label class="label" for="password">Пароль</label>
							<label class="input">
								<i class="icon-append fa fa-lock"></i>
								<input type="password" name="password" id="password" maxlength="255" autocomplete="current-password" required>
							</label>
							<div class="note"><a href="{{ config('raknet.forum_url') }}/index.php?app=core&amp;module=global&amp;section=lostpass">Забыли пароль?</a></div>
						</section>
						<section>
							<label class="checkbox"><input type="checkbox" name="remember" value="1" checked><i></i>Запомнить меня</label>
						</section>
					</fieldset>
					<footer>
						<button type="submit" class="btn btn-primary">Войти</button>
						<a href="{{ route('cabinet.start') }}" class="btn btn-light">Начать игру</a>
					</footer>
				</form>
			</div>
		</div>
	</div>
</x-cabinet.page>
