{{-- New and checked biographies --}}
@extends('layouts.main')
@section('title', 'Проверка биографий')
@section('style') @vite('resources/css/panel-tables.css') @endsection
@section('content')
	<x-box>
		<x-data-table :titles="['Номер аккаунта', 'Имя игрока', 'Статус']">
			@foreach($new as $profile)
				<tr><td>{{ $profile->pp_member_id }}</td><td>{{ $profile->member?->name }}</td><td><a href="{{ route('bio.edit', $profile->pp_member_id) }}" class="btn btn-warning">Новая</a></td></tr>
			@endforeach
		</x-data-table>
		<hr>
		<x-data-table :titles="['Номер аккаунта', 'Имя игрока', 'Статус']">
			@foreach($profiles as $profile)
				<tr>
					<td>{{ $profile->pp_member_id }}</td>
					<td>{{ $profile->member?->name }}</td>
					<td><i>{{ $profile::TITLES[$profile->pp_moderators_confirm] ?? '' }}@if($profile->pp_moderators_confirm !== $profile::NEW): {{ $profile->moderator?->styled() }}@endif @if($profile->pp_moderators_confirm > $profile::NEW) Причина: {{ $profile->pp_mod_reason }}@endif</i></td>
				</tr>
			@endforeach
		</x-data-table>
	</x-box>
@endsection
@section('script') @vite('resources/js/panel-tables.js') @endsection
