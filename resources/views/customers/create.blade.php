@extends('layouts.app')
@section('title', 'Створення запису')
@section('content')
<h1>Покупці — створення запису</h1>
<form action="{{ route('ui.customers.store') }}" method="POST" class="bg-white p-4 rounded">
    @csrf
    
    @include('customers._form')
    <button class="btn btn-success">Зберегти</button>
    <a class="btn btn-secondary" href="{{ route('ui.customers.index') }}">Скасувати</a>
</form>
@endsection
