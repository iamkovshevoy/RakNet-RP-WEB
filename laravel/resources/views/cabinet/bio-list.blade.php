{{-- The list of approved biographies --}}
<x-cabinet.page title="Биографии игроков" tables>
	<x-cabinet.table class="data-table" :titles="['', 'Имя игрока', 'Ссылка на биографию', 'Рейтинг']">
		@foreach($biographies as $member)
			<tr>
				<td>@include('partials.avatar', ['class' => '', 'size' => 35])</td>
				<td><a href="{{ route('cabinet.profile.show', $member->member_id) }}">{{ $member->name }}</a></td>
				<td><a href="{{ route('cabinet.bio.show', $member->member_id) }}" target="_blank">Прочесть</a></td>
				<td><span class="btn btn-primary"><i class="fa fa-thumbs-up"></i> {{ $member->likes }}</span></td>
			</tr>
		@endforeach
	</x-cabinet.table>
</x-cabinet.page>
