@props(['titles'])
<table {{ $attributes->merge(['class' => 'table table-striped table-bordered table-hover text-center', 'width' => '100%']) }}>
	<thead><tr>@foreach($titles as $title)<th @if($title === '') style="width: 3%" @endif>{{ $title }}</th>@endforeach</tr></thead>
	<tbody>{{ $slot }}</tbody>
</table>
