{{-- Deletion of accounts: the search --}}
@extends('layouts.main')
@section('title', 'Удаление аккаунтов')
@section('content')
	<x-box>
		<form class="search-form" action="{{ route('deletion') }}" method="POST">
			@csrf
			<input type="text" class="form-control" name="search" maxlength="24" placeholder="Ник или номер аккаунта" value="{{ $text }}" required>
			<button class="btn btn-white" type="submit">Искать</button>
		</form>
		@if($found)
			@if($found->isEmpty())
				<x-alert type="info">Никого не нашли</x-alert>
			@else
				<table class="table">
					<thead><tr><th>Имя игрока</th><th>Номер аккаунта</th><th>Уровень</th><th>Статус</th><th></th></tr></thead>
					<tbody>
						@foreach($found as $member)
							<tr>
								<td>{{ $member->name }}</td>
								<td>{{ $member->member_id }}</td>
								<td>{{ $member->Level }}</td>
								<td>{{ $member->Online !== 0 ? 'В игре' : 'Не в игре' }}@if($member->Admin > 0), администратор {{ $member->Admin }} LVL @endif</td>
								<td><a class="btn btn-xs btn-danger" href="{{ route('deletion.show', $member->member_id) }}">Выбрать</a></td>
							</tr>
						@endforeach
					</tbody>
				</table>
			@endif
		@endif
		@include('partials.deletion-journal')
	</x-box>
@endsection
