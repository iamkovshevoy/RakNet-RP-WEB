{{-- Results of the search in cabinet/friends. Only a part of the page. --}}
<div class="table-responsive">
	<x-cabinet.table :titles="['', 'Имя игрока', 'Работа', 'Организация', 'Ранг', 'Статус', 'Действие']">
		@forelse($members as $member)
			<tr>
				<td>@include('partials.avatar', ['class' => '', 'size' => 35])</td>
				<td>{{ $member->name }}</td>
				<x-cabinet.work :member="$member" />
				<td><x-cabinet.status :online="$member->Online" /></td>
				<td>@include('partials.friend-link', ['action' => 'add'])</td>
			</tr>
		@empty
			<tr><td colspan="7">Никого не нашли</td></tr>
		@endforelse
	</x-cabinet.table>
</div>
