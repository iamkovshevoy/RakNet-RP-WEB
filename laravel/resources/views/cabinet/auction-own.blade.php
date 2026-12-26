@use('App\Support\GameData')
<x-cabinet.page title="Мои лоты">
	@if(session('result'))<x-alert :type="session('result')[0]">{{ session('result')[1] }}</x-alert>@endif
	<p>Выставить транспорт на продажу можно в разделе <a href="{{ route('cabinet.auction.index') }}">«Аукцион транспорта»</a>.</p>
	<div class="table-responsive">
		<x-cabinet.table :titles="['Лот', 'Начальная ставка', 'Предложение', 'Имя предложившего', 'Действие']">
			@forelse($lots as $lot)
				@php($name = GameData::vehicleName($lot->Model))
				<tr>
					<td>{{ $name }}</td>
					<td>{{ number_format($lot->auc_start) }}$</td>
					<td>{{ $lot->auc_member_id ? number_format($lot->auc_price).'$' : '-' }}</td>
					<td>{{ $lot->bidder ?? '-' }}</td>
					<td>
						<form action="{{ route('cabinet.auction.sell') }}" method="POST" class="purchase">
							@csrf
							<input type="hidden" name="lot" value="{{ $lot->ID }}">
							<input type="hidden" name="price" value="{{ $lot->auc_price }}">
							@if($lot->auc_member_id)<button type="submit" class="btn btn-sm btn-success" data-confirm="Продать {{ $name }} за {{ number_format($lot->auc_price) }}$?">Продать</button>@endif
							<button type="submit" class="btn btn-sm btn-primary" formaction="{{ route('cabinet.auction.withdraw') }}" data-confirm="Снять {{ $name }} с аукциона?">Снять</button>
						</form>
					</td>
				</tr>
			@empty
				<tr><td colspan="5">Лотов пока нет.</td></tr>
			@endforelse
		</x-cabinet.table>
	</div>
	<x-slot:script>
		<script>
			$("[data-confirm]").click(function() { return confirm($(this).data("confirm")); });
		</script>
		@include('partials.once-script')
	</x-slot:script>
</x-cabinet.page>
