{{-- A window over the page. A button opens it with data-bs-toggle="modal" and data-bs-target="#id". "open": it is shown at once. --}}
@props(['id', 'title', 'open' => false])
<div class="modal fade" id="{{ $id }}" @if($open) data-open @endif tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="{{ $id }}-title">{{ $title }}</h4>
				<button type="button" class="close" data-bs-dismiss="modal" aria-label="Закрыть">&times;</button>
			</div>
			<div class="modal-body">{{ $slot }}</div>
		</div>
	</div>
</div>
