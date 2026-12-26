{{-- The main page: administrators and leaders --}}
@extends('layouts.main')
@section('title', 'Главная')
@section('content')
	@foreach([['Администрация', 'Имя Администратора', 'Уровень', $admins, ''], ['Лидеры', 'Имя лидера', 'Организация', $leaders, 'height: 553px; overflow: auto;']] as [$title, $name, $rank, $members, $style])
		<div class="col-xl-6">
			<div class="ibox float-e-margins">
				<div class="ibox-title"><h5>{{ $title }}</h5></div>
				<div class="ibox-content table-responsive" style="{{ $style }}">
					<table class="table text-center" width="100%">
						<thead>
							<tr><th>№ аккаунта</th><th>{{ $name }}</th><th>{{ $rank }}</th><th>Времени провёл на сервере</th><th>Последний вход</th><th>Статус</th></tr>
						</thead>
						<tbody>
							@foreach($members as $member)
								<tr>
									<td>{{ $member->member_id }}</td>
									<td>{{ $member->styled($member->members_display_name) }}</td>
									<td>{{ $member->Admin > 0 ? $member->Admin : \App\Support\GameData::faction($member->Leader) }}</td>
									<td>{{ intdiv($member->date, 3600) }} ч.</td>
									<td>{{ $member->last_login ? date('d.m.Y в H:i', $member->last_login) : '-' }}</td>
									<td>@if($member->Online === 1)<span class="badge badge-online">ONLINE</span>@else<span class="badge badge-offline">OFFLINE</span>@endif</td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			</div>
		</div>
	@endforeach
	<div class="col-xl-12">
		<h3>Сейчас в игре: {{ $online }}</h3>
	</div>
@endsection
