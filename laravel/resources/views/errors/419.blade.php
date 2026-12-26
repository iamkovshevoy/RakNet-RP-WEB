{{-- The form is too old: its protection token has expired --}}
@extends('layouts.lock')
@section('content')
	<h3>Страница устарела. Вернитесь назад и обновите её</h3>
	<a class="btn btn-primary" href="{{ url('/') }}">На главную</a>
@endsection
