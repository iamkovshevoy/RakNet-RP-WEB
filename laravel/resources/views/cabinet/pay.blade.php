@use('App\Services\Payments\Robokassa')
@use('App\Services\Payments\UnitPay')
<x-cabinet.page title="Донат">
	@if($result)<x-alert :type="$result[0]">{{ $result[1] }}</x-alert>@endif
	<p>На счёте: <b>{{ number_format($member->DonateMREAL) }} руб.</b> После оплаты вы получите донат-код на полную сумму, его можно активировать или подарить в разделе <a href="{{ route('cabinet.codes') }}">«Донат-коды»</a>.</p>
	@if($discount)<p>Ваша скидка: <b>{{ $discount }}%</b></p>@endif
	<h4>Пополнить счёт</h4>
	<br>
	@if(Robokassa::enabled() || UnitPay::enabled())
		<form action="{{ route(Robokassa::enabled() ? 'cabinet.pay.robokassa' : 'cabinet.pay.unitpay') }}" method="POST" class="search-form">
			@csrf
			<input type="text" name="money" id="money" class="form-control" placeholder="Сумма, руб." maxlength="5" inputmode="numeric" pattern="[1-9][0-9]*" autocomplete="off" required>
			@if(Robokassa::enabled())<button type="submit" class="btn btn-primary">Robokassa</button>@endif
			@if(UnitPay::enabled())<button type="submit" class="btn btn-primary" formaction="{{ route('cabinet.pay.unitpay') }}">UnitPay</button>@endif
		</form>
		<p>К оплате: <b id="total">0</b> руб. В игре это можно обменять на <b id="cash">0</b>$</p>
	@else
		<p>Пополнение сейчас недоступно.</p>
	@endif
	<hr>
	<h4>История пополнений</h4>
	<br>
	<x-cabinet.table class="data-table" :titles="['Система', '№ транзакции', 'Оплачено', 'Получено', 'Дата']">
		@foreach($payments as $payment)
			<tr>
				<td>{{ $payment->system }}</td>
				<td>{{ $payment->number }}</td>
				<td data-order="{{ $payment->sum }}">{{ round($payment->sum, 2) }} руб.</td>
				<td data-order="{{ $payment->money }}">{{ $payment->money }} руб.</td>
				<td data-order="{{ $payment->date?->timestamp }}">{{ $payment->date?->format('d.m.Y H:i') ?? '-' }}</td>
			</tr>
		@endforeach
	</x-cabinet.table>
	<x-slot:script>
		@include('partials.cabinet-table')
		<script>
			$("#money").on("input", function()
			{
				var money = /^[1-9]\d*$/.test(this.value) ? Number(this.value) : 0;
				$("#total").text(Math.round(money * (100 - {{ $discount }})) / 100);
				$("#cash").text((money * {{ App\Services\DonateCodes::CASH_RATE }}).toLocaleString("en-US"));
			});
		</script>
	</x-slot:script>
</x-cabinet.page>
