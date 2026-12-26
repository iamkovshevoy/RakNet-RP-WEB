@use('App\Support\GameData')
@use('App\Services\Auction')
<x-cabinet.page title="Аукцион транспорта">
	@if(session('result'))<x-alert :type="session('result')[0]">{{ session('result')[1] }}</x-alert>@endif
	<p>Наличные вашего персонажа: <b>{{ number_format($member->Cash) }}$</b>. Свои лоты можно снять или продать в разделе <a href="{{ route('cabinet.auction.own') }}">«Мои лоты»</a>.</p>
	<h4>Выставить на продажу</h4>
	<br>
	@if($vehicles->isEmpty())
		<p>У вас нет транспорта.</p>
	@else
		<form action="{{ route('cabinet.auction.open') }}" method="POST" class="search-form purchase">
			@csrf
			<select name="vehicle" class="form-control" aria-label="Транспорт" required>
				<option value="">Выберите транспорт</option>
				@foreach($vehicles as $vehicle)<option value="{{ $vehicle->ID }}">{{ GameData::vehicleName($vehicle->Model) }}, {{ floor($vehicle->Probeg) }} км</option>@endforeach
			</select>
			<input type="text" name="start" class="form-control" placeholder="Начальная ставка, $" title="От {{ number_format(Auction::START_MIN) }}$ до {{ number_format(Auction::START_MAX) }}$" maxlength="12" inputmode="numeric" autocomplete="off" required>
			<button type="submit" class="btn btn-success">Выставить</button>
		</form>
	@endif
	<h4>Лоты</h4>
	<br>
	<x-cabinet.table class="data-table" :titles="['Лот №', 'Транспорт', 'Тип', 'Пробег', 'Год выпуска', 'Владелец', 'Начальная ставка', 'Последняя ставка', 'Действие']">
		@foreach($lots as $lot)
			<tr>
				<td>{{ $lot->ID }}</td>
				<td>{{ GameData::vehicleName($lot->Model) }}</td>
				<td>{{ GameData::vehicleType($lot->Model) }}</td>
				<td data-order="{{ $lot->Probeg }}">{{ floor($lot->Probeg) }} км</td>
				<td>{{ date('Y', $lot->vDate) }}</td>
				<td>{{ $lot->owner }}</td>
				<td data-order="{{ $lot->auc_start }}">{{ number_format($lot->auc_start) }}$</td>
				<td data-order="{{ $lot->auc_price }}">{{ $lot->auc_member_id ? $lot->bidder.' - '.number_format($lot->auc_price).'$' : 'Ставок не было' }}</td>
				<td>
					@if($lot->Owned === $member->member_id)
						Ваш лот
					@elseif($lot->auc_member_id === $member->member_id)
						Ваша ставка
					@else
						<button type="button" class="btn btn-sm btn-primary bid" data-lot="{{ $lot->ID }}" data-name="{{ GameData::vehicleName($lot->Model) }}" data-price="{{ number_format($lot->price()) }}">Повысить</button>
					@endif
				</td>
			</tr>
		@endforeach
	</x-cabinet.table>
	<x-cabinet.modal id="auction-bid" title="Повысить ставку">
		<form action="{{ route('cabinet.auction.bid') }}" method="POST" class="smart-form purchase">
			@csrf
			<input type="hidden" name="lot" id="bid-lot">
			<section>
				<label class="label" for="bid-price" id="bid-name"></label>
				<label class="input"><input type="text" name="price" id="bid-price" maxlength="14" inputmode="numeric" autocomplete="off" required></label>
				<div class="note" id="bid-note"></div>
			</section>
			<p>Деньги спишутся сразу. Если вашу ставку перебьют или лот снимут, их можно будет забрать в банкомате в игре.</p>
			<br>
			<button type="submit" class="btn btn-sm btn-primary">Повысить ставку</button>
		</form>
	</x-cabinet.modal>
	<x-slot:script>
		@include('partials.cabinet-table')
		<script>
			$(document).on("click", ".bid", function()
			{
				var lot = $(this).data();
				$("#bid-lot").val(lot.lot);
				$("#bid-name").text(lot.name + ", ваша ставка");
				$("#bid-note").text("Больше " + lot.price + "$");
				$("#bid-price").val("");
				$("#auction-bid").modal("show");
			});
		</script>
		@include('partials.once-script')
	</x-slot:script>
</x-cabinet.page>
