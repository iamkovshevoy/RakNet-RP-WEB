@extends('layouts.main')
@section('title', 'Мои блокировки')
@section('style') @include('partials.table-style') @endsection
@section('content')
	<x-box>
		<x-data-table :titles="['Номер блокировки', 'Имя игрока - Номер аккаунта', 'Дата блокировки', 'Дата разблокировки', 'IP', 'Причина']">
			@foreach($bans as $ban)
				<tr>
					<td>{{ $ban->id }}</td>
					<td>{{ $ban->player?->name ?? 'DELETED' }} - {{ $ban->tid }}</td>
					<td>{{ date('Y-m-d в H:i', $ban->bdate) }}</td>
					<td>{{ date('Y-m-d в H:i', $ban->udate) }}</td>
					<td>{{ $ban->ip }}</td>
					<td>{{ $ban->reason }}</td>
				</tr>
			@endforeach
		</x-data-table>
	</x-box>
@endsection
@section('script') @include('partials.table-script') @endsection
