{{-- One new biography: approve, return or decline --}}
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
			<form id="review" class="row mx-0" data-url="{{ route('bio.review', $profile->pp_member_id) }}">
				<div class="col-md-4">
					<label for="reason">Заполните причину отклонения</label>
					<input class="form-control m-b" type="text" id="reason" name="reason" maxlength="255" placeholder="Введите причину отклонения">
				</div>
				<div class="col-md-2">
					<label for="decision">Действие</label>
					<select class="form-control m-b" id="decision" name="decision">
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
