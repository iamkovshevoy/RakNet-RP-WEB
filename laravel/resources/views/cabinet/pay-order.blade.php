{{-- What will be paid. The button sends the form to the payment system. --}}
<x-cabinet.page title="Донат">
	<h4>Проверка данных</h4>
	<br>
	<x-cabinet.table :titles="['Игрок', 'Система', 'Вы получите', 'К оплате']">
		<tr>
			<td>{{ $member->name }}</td>
			<td>{{ $system }}</td>
			<td>{{ $money }} руб.</td>
			<td><b>{{ $total }} руб.</b></td>
		</tr>
	</x-cabinet.table>
	<form action="{{ $form }}" method="{{ $method }}">
		@foreach($fields as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
		<button type="submit" class="btn btn-primary">Перейти к оплате</button>
		<a href="{{ route('cabinet.pay') }}" class="btn btn-default">Назад</a>
	</form>
</x-cabinet.page>
