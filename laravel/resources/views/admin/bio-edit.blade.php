@extends('layouts.main')
@section('title', 'Проверка биографий')
@section('content')
	<x-box>
		@if(! $profile)
			<h4>Кто-то уже проверил эту биографию</h4>
		@else
			<h4>Биография: {{ $profile->member?->name }}</h4>
			<br>
			{{-- HTML of a player: the frame does not let scripts work --}}
			<iframe sandbox srcdoc="{{ $profile->pp_about_me }}" style="width: 100%; height: 400px; border: 1px solid #e7eaec;"></iframe>
			<form id="review" onsubmit="return false;">
				<div class="col-sm-4">
					<label for="reason">Заполните причину отклонения</label>
					<input class="form-control m-b" type="text" id="reason" name="reason" maxlength="255" placeholder="Введите причину отклонения">
				</div>
				<div class="col-sm-2">
					<label for="decision">Действие</label>
					<select class="form-control m-b" id="decision" name="decision" onchange="review();">
						<option value="">Выберите параметр</option>
						<option value="2">Отклонить</option>
						<option value="0">Одобрить</option>
						<option value="3">На изменение</option>
					</select>
				</div>
			</form>
		@endif
	</x-box>
@endsection
@section('script')
	@if($profile)
		<script>
			function review()
			{
				if($("#decision").val() === "") return;
				$.post("{{ route('bio.review', $profile->pp_member_id) }}", $("#review").serialize(), function(answer) { alert(answer); });
			}
		</script>
	@endif
@endsection
