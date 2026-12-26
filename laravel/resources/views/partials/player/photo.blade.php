{{-- The picture of the character and the photo from the forum, if there is one --}}
<div id="photos" class="carousel slide text-center" data-ride="carousel" data-interval="4000">
	<div class="carousel-inner">
		<div class="item active">@include('partials.avatar', ['class' => ''])</div>
		@if($photo)
			<div class="item"><img src="{{ config('raknet.forum_url') }}/uploads/{{ $photo }}" alt="" style="max-width: 100%;"></div>
		@endif
	</div>
</div>
