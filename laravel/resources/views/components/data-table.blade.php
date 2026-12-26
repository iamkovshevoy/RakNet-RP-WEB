@props(['titles'])
<table class="table table-striped table-bordered table-hover dataTables-example">
	<thead><tr>@foreach($titles as $title)<th>{{ $title }}</th>@endforeach</tr></thead>
	<tbody>{{ $slot }}</tbody>
</table>
