{{-- A table of the cabinet. With the class "data-table" it gets the search and pages, see resources/js/cabinet/tables.js. --}}
@props(['titles'])
@if($attributes->get('class') === 'data-table')
	@pushOnce('scripts')
		@vite('resources/js/cabinet/tables.js')
	@endPushOnce
@endif
<table {{ $attributes->merge(['class' => 'table table-striped table-bordered table-hover text-center', 'width' => '100%']) }}>
	<thead><tr>@foreach($titles as $title)<th @if($title === '') style="width: 3%" @endif>{{ $title }}</th>@endforeach</tr></thead>
	<tbody>{{ $slot }}</tbody>
</table>
