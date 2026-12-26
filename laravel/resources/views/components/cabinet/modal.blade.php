@props(['id', 'title'])
<div class="modal fade" id="{{ $id }}" tabindex="-1" role="dialog" aria-labelledby="{{ $id }}-title" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<button type="button" class="close" data-dismiss="modal" aria-label="Закрыть">&times;</button>
				<h4 class="modal-title" id="{{ $id }}-title">{{ $title }}</h4>
			</div>
			<div class="modal-body">{{ $slot }}</div>
		</div>
	</div>
</div>
