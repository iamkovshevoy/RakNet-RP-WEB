{{-- The last deletions of accounts --}}
@if($journal->isNotEmpty())
	<hr>
	<h4>Последние удаления</h4>
	<table class="table table-striped">
		<thead><tr><th>Дата</th><th>Действие</th><th>IP</th></tr></thead>
		<tbody>
			@foreach($journal as $record)
				<tr><td>{{ date('d.m.Y H:i', $record->ctime) }}</td><td>{{ $record->note }}</td><td>{{ $record->ip_address }}</td></tr>
			@endforeach
		</tbody>
	</table>
@endif
