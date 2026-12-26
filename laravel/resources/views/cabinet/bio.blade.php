{{-- One biography with the button "I like it" --}}
<x-cabinet.page :title="'Биография '.$member->name">
	<h4>Биография: {{ $member->name }}</h4>
	<br>
	@include('partials.player.biography', ['text' => $profile->pp_about_me])
	@if($profile->moderator && $profile->pp_moderators_confirm === \App\Models\Profile::APPROVED)
		<div class="pull-right"><i>Одобрил: {{ $profile->moderator->styled() }}</i></div>
	@endif
	@if($player && ! $liked)
		<button type="button" class="btn btn-success" id="like" data-url="{{ route('cabinet.bio.like', $member->member_id) }}">Нравится {{ $likes }} <i class="fa fa-thumbs-up"></i></button>
	@else
		<span class="btn btn-primary">{{ $liked ? 'Мне нравится' : 'Нравится' }} {{ $likes }} <i class="fa fa-thumbs-up"></i></span>
	@endif
</x-cabinet.page>
