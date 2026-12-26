{{-- The profile of another player --}}
@php
	use App\Support\GameData;
@endphp
<x-cabinet.page :title="'Просмотр профиля '.$member->name">
	<div class="row">
		<div class="col-12 col-lg-3">@include('partials.player.photo')</div>
		<div class="col-12 col-lg-4">
			<h4>
				<table class="table">
					<tr><td>Имя:</td><td>{{ $member->name }}</td></tr>
					<tr><td>Уровень:</td><td>{{ $member->Level }}</td></tr>
					<tr><td>Пол:</td><td>{{ $member->Sex ? 'Мужской' : 'Женский' }}</td></tr>
					<tr><td>Работа:</td><td>{{ GameData::job($member->Job) }}</td></tr>
					<tr><td>Организация:</td><td>{{ GameData::publicFaction($member->Member) }} {{ GameData::publicRank($member->Member, $member->Rank) }}</td></tr>
					<tr><td>Телефон:</td><td>{{ $member->Pnumber }}</td></tr>
				</table>
			</h4>
		</div>
		<div class="col-12 col-lg-5">@include('partials.player.languages')</div>
	</div>
	<hr>
	@include('partials.player.vehicles')
	@if($biography !== '')
		<hr>
		<h4>Биография персонажа {{ $member->name }}</h4>
		@include('partials.player.biography', ['text' => $biography])
	@endif
</x-cabinet.page>
