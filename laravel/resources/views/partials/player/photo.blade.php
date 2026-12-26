{{-- The picture of the character and the photo from the forum, if there is one --}}
<div id="photos" class="carousel slide text-center" data-bs-ride="carousel" data-bs-interval="4000">
	<div class="carousel-inner">
		<div class="carousel-item active">@include('partials.avatar', ['class' => ''])</div>
		@if($photo)
			<div class="carousel-item"><img src="{{ config('raknet.forum_url') }}/uploads/{{ $photo }}" alt="" style="max-width: 100%;"></div>
		@endif
	</div>
</div>
