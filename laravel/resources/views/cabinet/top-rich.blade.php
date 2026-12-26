{{-- The best players by cash --}}
<x-cabinet.page title="ТОП 20 Богачей">
	<x-cabinet.table :titles="['', 'Имя игрока', 'Сумма', 'Статус']">
		@foreach($members as $member)
			<tr>
				<td>@include('partials.avatar', ['class' => '', 'size' => 35])</td>
				<td><a href="{{ route('cabinet.profile.show', $member->member_id) }}" target="_blank">{{ $member->name }}</a></td>
				<td>{{ number_format($member->Cash) }} <span style="color: green;">$</span></td>
				<td><x-cabinet.status :online="$member->Online" /></td>
			</tr>
		@endforeach
	</x-cabinet.table>
</x-cabinet.page>
