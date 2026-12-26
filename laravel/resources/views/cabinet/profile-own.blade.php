@php
	use App\Support\GameData;
@endphp
<x-cabinet.page :title="'Просмотр профиля '.$member->name">
	@if($refusal)<x-alert type="warning">{{ $refusal }}</x-alert>@endif
	<div class="row">
		<div class="col-xs-12 col-md-3">@include('partials.player.photo')</div>
		<div class="col-xs-12 col-md-4">
			<h4>
				<table class="table">
					<tr><td>Имя:</td><td>{{ $member->name }}</td></tr>
					<tr><td>Уровень:</td><td>{{ $member->Level }} ({{ $member->Exp }}/{{ ($member->Level + 1) * 4 }} EXP)</td></tr>
					<tr><td>Пол:</td><td>{{ $member->Sex ? 'Мужской' : 'Женский' }}</td></tr>
					<tr><td>Работа:</td><td>{{ GameData::job($member->Job) }}</td></tr>
					<tr><td>Организация:</td><td>{{ GameData::faction($member->Member) }} {{ GameData::rank($member->Member, $member->Rank) }}</td></tr>
				</table>
			</h4>
		</div>
		<div class="col-xs-12 col-md-5">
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
	<div class="row">
		<div class="col-xs-12 col-md-5 inventory">@include('partials.player.inventory')</div>
		<div class="col-xs-12 col-md-4">@include('partials.player.languages')</div>
		<div class="col-xs-12 col-md-3">@include('partials.player.weapons')</div>
		<div class="col-xs-12 col-md-7">@include('partials.player.vehicles')</div>
	</div>
	@if($biography !== '')
		<hr>
		<h4>Биография персонажа {{ $member->name }}</h4>
		@include('partials.player.biography', ['text' => $biography])
	@endif
	<x-slot:script>
		<script>$("#photos").carousel({interval: 4000});</script>
		@include('partials.biography-script')
	</x-slot:script>
</x-cabinet.page>
