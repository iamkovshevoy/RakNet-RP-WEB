<x-cabinet.page title="Подробный мониторинг">
	<x-cabinet.table class="data-table" :titles="['', 'Имя игрока', 'Работа', 'Организация', 'Ранг', 'LVL']">
		@foreach($members as $member)
			<tr>
				<td>@include('partials.avatar', ['class' => '', 'size' => 35])</td>
				<td><a href="{{ route('cabinet.profile.show', $member->member_id) }}" target="_blank">{{ $member->name }}</a></td>
				<x-cabinet.work :member="$member" />
				<td>{{ $member->Level }}</td>
			</tr>
		@endforeach
	</x-cabinet.table>
	<x-slot:script>@include('partials.cabinet-table')</x-slot:script>
</x-cabinet.page>
