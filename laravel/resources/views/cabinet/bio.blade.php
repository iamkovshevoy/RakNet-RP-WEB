<x-cabinet.page :title="'Биография '.$member->name">
	<h4>Биография: {{ $member->name }}</h4>
	<br>
	@include('partials.player.biography', ['text' => $profile->pp_about_me])
	@if($profile->moderator && $profile->pp_moderators_confirm === \App\Models\Profile::APPROVED)
		<div class="pull-right"><i>Одобрил: {{ $profile->moderator->styled() }}</i></div>
	@endif
	@if($player && ! $liked)
		<button type="button" class="btn btn-success" id="like">Нравится {{ $likes }} <i class="fa fa-thumbs-up"></i></button>
	@else
		<span class="btn btn-primary">{{ $liked ? 'Мне нравится' : 'Нравится' }} {{ $likes }} <i class="fa fa-thumbs-up"></i></span>
	@endif
	<x-slot:script>
		@include('partials.biography-script')
		<script>
			$("#like").one("click", function()
			{
				var button = $(this);
				$.post("{{ route('cabinet.bio.like', $member->member_id) }}", function(answer) { button.text(answer).removeClass("btn-success").addClass("btn-primary"); });
			});
		</script>
	</x-slot:script>
</x-cabinet.page>
