<x-cabinet.page :title="$title">
	<iframe src="{{ route('cabinet.map', $section) }}" title="{{ $title }}" style="width: 100%; height: 80vh; min-height: 420px; border: 0;"></iframe>
</x-cabinet.page>
