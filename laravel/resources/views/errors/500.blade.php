{{-- An error on the site. The details are in storage/logs. --}}
@extends('layouts.lock')
@section('content')
	<h3>Произошла ошибка. Попробуйте позже</h3>
	<a class="btn btn-primary" href="{{ url('/') }}">На главную</a>
@endsection
