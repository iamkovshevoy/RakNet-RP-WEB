{{-- Deletion of accounts: what the account has, and the form with the confirmation --}}
@extends('layouts.main')
@section('title', 'Удаление аккаунтов')
@php
	use App\Services\AccountDeletion;
	use App\Support\GameData;
	use App\Support\Text;
@endphp
@section('content')
	<x-box>
		@if($error)<x-alert type="danger">{{ $error }}</x-alert>@endif
		@if($target)
			<h3>{{ $target->name }} <small>№ {{ $target->member_id }}</small></h3>
			<table class="table">
				@foreach([
					'Уровень' => $target->Level,
					'Регистрация' => $target->joined ? date('d.m.Y', $target->joined) : 'неизвестно',
					'На руках / в банке' => '$ '.number_format($target->Cash).' / $ '.number_format($target->Bank),
					'Донат на счёте' => number_format($target->DonateMREAL).' руб.',
					'Неактивированные донат-коды' => number_format($property['codes']).' руб.',
					'Дома, ID' => Text::numbers($property['house']),
					'Бизнесы, ID' => Text::numbers($property['bizzes']),
					'АЗС, ID' => Text::numbers($property['azs']),
					'Транспорт' => GameData::vehicleList($property['vehicles']),
					'Лоты на аукционе' => GameData::vehicleList($property['lots']),
					'Ставки на чужие лоты' => GameData::vehicleList($property['bids']),
					'Не забрано с аукциона' => '$ '.number_format($property['cash_back']),
					'Сообщений на форуме' => $target->posts,
				] as $name => $value)
					<tr><td>{{ $name }}</td><td>{{ $value }}</td></tr>
				@endforeach
			</table>
		@endif
		@if($refusal)
			<x-alert type="danger">{{ $refusal }}</x-alert>
			<a href="{{ route('deletion') }}" class="btn btn-light">К поиску</a>
		@else
			@if($property['ban'] > time())
				<x-alert type="warning">Аккаунт заблокирован до {{ date('d.m.Y H:i', $property['ban']) }}. После удаления блокировка аккаунта перестанет действовать, и этот ник можно будет зарегистрировать снова.</x-alert>
			@endif
			@if($property['house']->isNotEmpty() || $property['bizzes']->isNotEmpty() || $property['azs']->isNotEmpty())
				<x-alert type="warning">Если игровой сервер запущен, дома, бизнесы и АЗС останутся в игре занятыми до ежедневной перезагрузки ({{ AccountDeletion::RESTART_TIME }} по времени сервера). После неё сервер сам освободит их.</x-alert>
			@endif
			<div class="alert alert-danger">
				<b>Удаление нельзя отменить.</b><br>
				Будут стёрты аккаунт, вход на форум и в кабинет, деньги, донат, донат-коды и транспорт. Дома, бизнесы и АЗС вернутся государству. Лоты игрока снимутся, ставки на них вернутся другим игрокам. Ставки игрока на чужие лоты сбросятся.<br>
				Останутся темы и сообщения форума под ником игрока, история блокировок, переводов, покупок и платежей.
			</div>
			<form action="{{ route('deletion.show', $target->member_id) }}" method="POST" autocomplete="off">
				@csrf
				<input type="hidden" name="key" value="{{ $key }}">
				<div class="form-group">
					<label for="confirm">Для подтверждения введите ник: {{ $target->name }}</label>
					<input type="text" class="form-control" id="confirm" name="confirm" maxlength="255" required>
				</div>
				<div class="form-group">
					<label for="code">Ваш код безопасности</label>
					<input type="password" class="form-control" id="code" name="code" maxlength="10" autocomplete="off" required>
				</div>
				<button class="btn btn-danger" type="submit">Удалить навсегда</button>
				<a href="{{ route('deletion') }}" class="btn btn-light">К поиску</a>
			</form>
		@endif
	</x-box>
@endsection
