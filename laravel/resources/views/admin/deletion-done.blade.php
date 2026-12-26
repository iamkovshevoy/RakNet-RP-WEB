{{-- Deletion of accounts: the message after it --}}
@extends('layouts.main')
@section('title', 'Удаление аккаунтов')
@section('content')
	<x-box>
		<x-alert type="success">Аккаунт {{ $target->name }} (№ {{ $target->member_id }}) удалён</x-alert>
		<a href="{{ route('deletion') }}" class="btn btn-white">К поиску</a>
		@include('partials.deletion-journal')
	</x-box>
@endsection
