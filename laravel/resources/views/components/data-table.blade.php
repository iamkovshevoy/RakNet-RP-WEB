{{-- A table of the panel with the search and pages, see resources/js/panel/tables.js --}}
@props(['titles'])
@pushOnce('scripts')
	@vite('resources/js/panel/tables.js')
@endPushOnce
<table class="table table-striped table-bordered table-hover dataTables-example">
	<thead><tr>@foreach($titles as $title)<th>{{ $title }}</th>@endforeach</tr></thead>
	<tbody>{{ $slot }}</tbody>
</table>
