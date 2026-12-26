{{-- Languages of the character. One is known when its counter reaches 5000. --}}
<h4>
	<table class="table">
		<tr><td>Владение языками</td><td></td></tr>
		@foreach(['Итальянский' => 'Italy', 'Испанский' => 'Ispan', 'Японский' => 'Japan', 'Русский' => 'Russia', 'Немецкий' => 'Nemec'] as $name => $column)
			<tr><td>{{ $name }}:</td><td>{{ $member->$column === 5000 ? 'Владеет' : 'Не владеет' }}</td></tr>
		@endforeach
	</table>
</h4>
