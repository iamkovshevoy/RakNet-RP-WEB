{{-- Step 1 of the login: the nick and the password --}}
<x-cabinet.page title="Вход">
	<div class="row">
		<div class="col-xs-12 col-sm-8 col-sm-offset-2 col-md-6 col-md-offset-3 col-lg-4 col-lg-offset-4">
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
						<a href="{{ route('cabinet.start') }}" class="btn btn-default">Начать игру</a>
					</footer>
				</form>
			</div>
		</div>
	</div>
</x-cabinet.page>
