{{-- The inventory of a player. A click on an item opens its description. --}}
@php($images = asset('template/raknet/img'))
@foreach($inventory as $slot => ['item' => $item, 'amount' => $amount])
	@if(! $item || $item->realobjekt === 19374)
		<button type="button" class="thumbnail col-xs-2 col-md-2"><img src="{{ $images }}/shop/0.png"></button>
	@else
		<button type="button" data-toggle="modal" data-target="#user{{ $slot }}" class="thumbnail col-xs-2 col-md-2"><img src="{{ $images }}/shop/{{ $item->realobjekt }}.png" onerror="this.onerror=null;this.src='{{ $images }}/shop/0.png'"></button>
		<div class="modal" id="user{{ $slot }}" tabindex="-1" role="dialog" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header" style="background: #fff; border-color: #fff;">
						<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
					</div>
					<div class="modal-body" style="background: #fff; border-color: #fff;">
						<table class="table text-center">
							<tr>
								<td><img src="{{ $images }}/shop/{{ $item->realobjekt }}.png" onerror="this.onerror=null;this.src='{{ $images }}/shop/0.png'"></td>
								<td>{!! nl2br(e($item->descriptionobjekt)) !!}<br>Остаток: {{ $amount }} шт.</td>
							</tr>
						</table>
					</div>
				</div>
			</div>
		</div>
	@endif
@endforeach
