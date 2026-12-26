{{-- The inventory of a player. A click on an item opens its description. --}}
@php($images = asset('template/raknet/img'))
<div class="row g-0">
	@foreach($inventory as $slot => ['item' => $item, 'amount' => $amount])
		@if(! $item || $item->realobjekt === 19374)
			<button type="button" class="thumbnail col-2"><img loading="lazy" src="{{ $images }}/shop/0.webp"></button>
		@else
			<button type="button" data-bs-toggle="modal" data-bs-target="#user{{ $slot }}" class="thumbnail col-2"><img loading="lazy" src="{{ $images }}/shop/{{ $item->realobjekt }}.webp" onerror="this.onerror=null;this.src='{{ $images }}/shop/0.webp'"></button>
			<div class="modal" id="user{{ $slot }}" tabindex="-1" aria-hidden="true">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header" style="background: #fff; border-color: #fff;">
							<button type="button" class="close" data-bs-dismiss="modal"><span aria-hidden="true">&times;</span></button>
						</div>
						<div class="modal-body" style="background: #fff; border-color: #fff;">
							<table class="table text-center">
								<tr>
									<td><img loading="lazy" src="{{ $images }}/shop/{{ $item->realobjekt }}.webp" onerror="this.onerror=null;this.src='{{ $images }}/shop/0.webp'"></td>
									<td>{!! nl2br(e($item->descriptionobjekt)) !!}<br>Остаток: {{ $amount }} шт.</td>
								</tr>
							</table>
						</div>
					</div>
				</div>
			</div>
		@endif
	@endforeach
</div>
