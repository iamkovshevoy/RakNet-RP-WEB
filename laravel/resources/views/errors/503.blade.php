{{-- The site is closed for works: php artisan down --}}
@extends('layouts.lock')
@section('content')
	<h3>Панель временно закрыта</h3>
	<a class="btn btn-primary" href="{{ url('/') }}">На главную</a>
@endsection
