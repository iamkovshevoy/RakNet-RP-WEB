@extends('layouts.main')
@section('title', 'История блокировок')
@section('style') @include('partials.table-style') @endsection
@section('content')
	<x-box>
		<form class="search-form" onsubmit="document.location.href='{{ url('/getban/all') }}/' + encodeURIComponent($('#ban_nick').val() || '-'); return false;">
			<input type="text" class="form-control" id="ban_nick" maxlength="24" placeholder="Ник или его часть, от 3 букв" value="{{ $nick }}">
			<button class="btn btn-white" type="submit">Искать</button>
		</form>
		<x-data-table :titles="['Номер блокировки', 'Имя игрока - Номер аккаунта', 'Имя Администратора', 'Дата блокировки', 'Дата разблокировки', 'IP', 'Причина']">
			@foreach($bans as $ban)
				<tr>
					<td>{{ $ban->id }}</td>
					<td>{{ $ban->player?->name ?? 'DELETED' }} - {{ $ban->tid }}</td>
					<td>{{ $ban->getRelation('admin')?->name ?? 'DELETED' }}</td>
					<td>{{ date('Y-m-d в H:i', $ban->bdate) }}</td>
					<td>{{ date('Y-m-d в H:i', $ban->udate) }}</td>
					<td>{{ $ban->ip }}</td>
					<td>{{ $ban->reason }}</td>
				</tr>
			@endforeach
		</x-data-table>
		@if($newer)<a class="btn btn-white" href="{{ route('bans.all', [$nick ?: '-', $newer]) }}">Новее</a>@endif
		@if($older)<a class="btn btn-white" href="{{ route('bans.all', [$nick ?: '-', $older]) }}">Старее</a>@endif
	</x-box>
@endsection
@section('script') @include('partials.table-script') @endsection
