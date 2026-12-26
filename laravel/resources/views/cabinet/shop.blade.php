@use('App\Services\Shop')
<x-cabinet.page title="R-Shop">
	@if(session('result') && ! session()->has('number'))<x-alert :type="session('result')[0]">{{ session('result')[1] }}</x-alert>@endif
	<p>На счёте: <b>{{ number_format($member->DonateMREAL) }} руб.</b> Пополнить счёт можно в разделе <a href="{{ route('cabinet.pay') }}">«Донат»</a>, полученный код активируется в разделе <a href="{{ route('cabinet.codes') }}">«Донат-коды»</a>.</p>
	<div class="row text-center">
		@foreach([
			['name', 'edit', 'Смена игрового имени', 'Начните свою жизнь с чистого листа.', 'Сменить'],
			['number', 'mobile', 'Покупка короткого номера', 'Выделяйся.', 'Купить'],
			['car', 'car', 'Покупка элитного автомобиля', 'Отличайся от всех.', 'Купить'],
		] as [$id, $icon, $title, $text, $button])
			<div class="col-xs-12 col-md-4">
				<div class="thumbnail">
					<i class="fa fa-4x fa-{{ $icon }}"></i>
					<div class="caption">
						<h3>{{ $title }}</h3>
						<p>{{ $text }}</p>
						<a href="#shop-{{ $id }}" data-toggle="modal" class="btn btn-primary">{{ $button }}</a>
					</div>
				</div>
			</div>
		@endforeach
	</div>
	<x-cabinet.modal id="shop-name" title="Смена игрового имени">
		<form action="{{ route('cabinet.shop.name') }}" method="POST" class="smart-form purchase">
			@csrf
			<p>{{ $member->cname ? 'Стоимость смены игрового имени: '.Shop::NAME_PRICE.' руб.' : 'Первая смена имени бесплатная.' }}</p>
			<br>
			<section>
				<label class="label" for="oname">Текущее имя</label>
				<label class="input"><input type="text" name="oname" id="oname" maxlength="24" autocomplete="off" required></label>
			</section>
			<section>
				<label class="label" for="name">Новое имя</label>
				<label class="input"><input type="text" name="name" id="name" maxlength="24" autocomplete="off" required></label>
				<div class="note">Латинскими буквами в виде Имя_Фамилия, от 6 до 24 символов.</div>
			</section>
			<button type="submit" class="btn btn-sm btn-primary">Сменить</button>
		</form>
	</x-cabinet.modal>
	<x-cabinet.modal id="shop-number" title="Покупка короткого номера">
		{{-- The answer of "Проверить": the window opens again --}}
		@if(session()->has('number'))<x-alert :type="session('result')[0]">{{ session('result')[1] }}</x-alert>@endif
		<form action="{{ route('cabinet.shop.number') }}" method="POST" class="smart-form purchase">
			@csrf
			<section>
				<label class="label" for="number">Предпочитаемый номер телефона</label>
				<label class="input"><input type="text" name="number" id="number" value="{{ session('number') }}" maxlength="8" inputmode="numeric" autocomplete="off" required></label>
				<div class="note">От 4 до 8 цифр. Цена от 40 руб., за каждый повтор цифры сверх двух ещё 10 руб.</div>
			</section>
			<button type="submit" class="btn btn-sm btn-default" formaction="{{ route('cabinet.shop.number.check') }}">Проверить</button>
			<button type="submit" class="btn btn-sm btn-primary">Купить</button>
		</form>
	</x-cabinet.modal>
	<x-cabinet.modal id="shop-car" title="Покупка элитного автомобиля">
		<div class="smart-form">
			<label class="label" for="car">Выберите автомобиль</label>
			<label class="select">
				<select id="car">
					<option value="">Выберите автомобиль</option>
					@foreach($cars as $car)<option value="{{ $car->model }}">{{ $car->name }}, {{ $car->price }} руб.</option>@endforeach
				</select>
				<i></i>
			</label>
		</div>
		@foreach($cars as $car)
			<form action="{{ route('cabinet.shop.car') }}" method="POST" class="purchase shop-car" data-model="{{ $car->model }}" hidden>
				@csrf
				<input type="hidden" name="model" value="{{ $car->model }}">
				<input type="hidden" name="price" value="{{ $car->price }}">
				<img data-src="{{ asset('template/raknet/img/cars/'.$car->model.'.png') }}" alt="{{ $car->name }}">
				<div>
					Название: {{ $car->name }}<br>
					Максимальная скорость: {{ $car->speed }} км/ч<br>
					Бак: {{ $car->tank }} л<br>
					Расход: {{ $car->consumption }}<br>
					Багаж: {{ $car->boot }} слотов<br>
					Езда в кузове: {{ $car->body ? 'Да' : 'Нет' }}<br>
					Цена: {{ $car->price }} руб.<br><br>
					<button type="submit" class="btn btn-sm btn-primary">Купить</button>
				</div>
			</form>
		@endforeach
	</x-cabinet.modal>
	<x-slot:script>
		<script>
			$("#car").change(function()
			{
				var form = $(".shop-car").prop("hidden", true).filter("[data-model='" + this.value + "']").prop("hidden", false), image = form.find("img");
				image.attr("src", image.data("src"));
			});
			@if(session()->has('number')) $("#shop-number").modal("show"); @endif
		</script>
		@include('partials.once-script')
	</x-slot:script>
</x-cabinet.page>
