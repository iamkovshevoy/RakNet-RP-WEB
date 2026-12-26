{{-- Vehicles of a player --}}
@php($images = asset('template/raknet/img'))
<h4>Персональные автомобили</h4>
<div class="table-responsive">
	<table class="table">
		<tr>
			@foreach($vehicles as $vehicle)
				<td>
					<p>{{ \App\Support\GameData::vehicleName($vehicle->Model) }}</p>
					<img loading="lazy" src="{{ $images }}/cars/{{ $vehicle->Model }}.webp">
					<p>Тип: {{ \App\Support\GameData::vehicleType($vehicle->Model) }}</p>
					<p>Пробег: {{ floor($vehicle->Probeg) }} км.</p>
					<p>Цвета:
						@foreach([$vehicle->vColor1, $vehicle->vColor2] as $color)
							<span style="background: #{{ \App\Support\GameData::vehicleColor($color) }}; border: 1px solid black; border-bottom: none; padding: 3px; display: inline-block; font-weight: bold; font-size: 90%;">{{ $color }}</span>
						@endforeach
					</p>
					<p>Дата покупки: {{ date('d.m.Y в H:i', $vehicle->vDate) }}</p>
				</td>
			@endforeach
		</tr>
	</table>
</div>
