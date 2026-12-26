@extends('layouts.main')
@section('title', $title)
@section('style') @include('partials.table-style') @endsection
@section('content')
	<x-box>
		<x-data-table :titles="$titles">
			@foreach($items as $item)
				<tr @if(! $item->owner) style="color: red" @endif>
					<td>{{ $item->getKey() }}</td>
					@if($named)<td>{{ $item->Message }}</td>@endif
					<td>{{ $item->owner?->name ?? 'Нет владельца' }}</td>
					<td>{{ $item->owner?->member_id ?? 'Нет владельца' }}</td>
				</tr>
			@endforeach
		</x-data-table>
		<iframe src="{{ route('map', $section) }}" frameborder="0" width="100%" height="1000"></iframe>
	</x-box>
@endsection
@section('script') @include('partials.table-script') @endsection
