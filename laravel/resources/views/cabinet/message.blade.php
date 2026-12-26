{{-- A page with one message --}}
<x-cabinet.page :title="$title">
	<x-alert :type="$type">{{ $text }}</x-alert>
</x-cabinet.page>
