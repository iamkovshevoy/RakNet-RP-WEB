{{-- The card of a player --}}
@extends('layouts.main')
@section('title', 'Просмотр профиля')
@section('content')
	<x-box>
		@if(! $member)
			Пользователь с таким идентификатором не найден
		@else
			<div class="row">
				<div class="col-xl-5">
					<h4>
						<table class="table">
							<tr><td>На руках/В банке:</td><td>$ {{ number_format($member->Cash) }} / $ {{ number_format($member->Bank) }}</td></tr>
							<tr><td>Баланс телефона:</td><td>$ {{ number_format($member->Mobile) }}</td></tr>
							@if($house)<tr><td>Домашний счет:</td><td>$ {{ number_format($house->hCash) }}</td></tr>@endif
							<tr><td>Общая сумма пополнений:</td><td>{{ number_format($member->DonateMREAL) }} / {{ number_format($member->DonateMOther) }} RUB</td></tr>
							<tr><td>Мобильный тел.:</td><td>{{ $member->Pnumber }}</td></tr>
						</table>
					</h4>
				</div>
			</div>
			<hr>
			<div class="player-cards">
				<div>
					@include('partials.player.inventory')
				</div>
				<div>
					@include('partials.player.languages')
				</div>
				<div>
					@include('partials.player.weapons')
				</div>
				<div>
					@include('partials.player.vehicles')
				</div>
			</div>
		@endif
	</x-box>
@endsection
