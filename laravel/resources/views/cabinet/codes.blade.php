<x-cabinet.page title="Донат-коды">
	@if(session('result'))<x-alert :type="session('result')[0]">{{ session('result')[1] }}</x-alert>@endif
	<p>На счёте: <b>{{ number_format($member->DonateMREAL) }} руб.</b> Код появляется здесь после пополнения счёта в разделе <a href="{{ route('cabinet.pay') }}">«Донат»</a>.</p>
	<h4>Неиспользованные донат-коды</h4>
	<br>
	<form action="{{ route('cabinet.codes.activate') }}" method="POST" class="purchase">
		@csrf
		<x-cabinet.table :titles="['', 'Сумма', 'Код']">
			@forelse($codes as $code)
				<tr>
					<td><input type="radio" name="code" id="code-{{ $code->id }}" value="{{ $code->id }}" required></td>
					<td><label for="code-{{ $code->id }}">{{ $code->money }} руб.</label></td>
					<td>{{ $code->give ? 'Подарок от '.($code->name ?? 'друга') : $code->code }}</td>
				</tr>
			@empty
				<tr><td colspan="3">Кодов пока нет.</td></tr>
			@endforelse
		</x-cabinet.table>
		@if($codes->isNotEmpty())
			<div class="search-form">
				<button type="submit" class="btn btn-primary">Активировать</button>
				@if($friends->isNotEmpty())
					<select name="friend" class="form-control" aria-label="Друг">
						<option value="">Выберите друга</option>
						@foreach($friends as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
					</select>
					<button type="submit" class="btn btn-success" formaction="{{ route('cabinet.codes.give') }}">Подарить другу</button>
				@endif
			</div>
		@endif
	</form>
	<x-slot:script>@include('partials.once-script')</x-slot:script>
</x-cabinet.page>
