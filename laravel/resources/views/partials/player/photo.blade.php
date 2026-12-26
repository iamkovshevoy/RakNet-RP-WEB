<div id="photos" class="carousel slide text-center">
	<div class="carousel-inner">
		<div class="item active">@include('partials.avatar', ['class' => ''])</div>
		@if($photo)
			<div class="item"><img src="{{ config('raknet.forum_url') }}/uploads/{{ $photo }}" alt="" style="max-width: 100%;"></div>
		@endif
	</div>
</div>
