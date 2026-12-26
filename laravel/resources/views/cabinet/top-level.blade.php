{{-- The best players by level --}}
<x-cabinet.page title="ТОП 20 Уровень">
	<x-cabinet.table :titles="['', 'Имя игрока', 'Уровень', 'Статус', 'Активность']">
		@foreach($members as $member)
			<tr>
				<td>@include('partials.avatar', ['class' => '', 'size' => 35])</td>
				<td><a href="{{ route('cabinet.profile.show', $member->member_id) }}" target="_blank">{{ $member->name }}</a></td>
				<td>{{ $member->Level }}</td>
				<td><x-cabinet.status :online="$member->Online" /></td>
				<td>{{ $member->last_login ? date('d.m.Y в H:i', $member->last_login) : '-' }}</td>
			</tr>
		@endforeach
	</x-cabinet.table>
</x-cabinet.page>
