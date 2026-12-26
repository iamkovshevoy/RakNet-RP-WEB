{{-- The level of the administrator does not open this section --}}
@extends('layouts.main')
@section('title', 'Нет доступа')
@section('content')
	<x-alert type="danger">Этот раздел открыт с {{ $level }} уровня администратора</x-alert>
@endsection
