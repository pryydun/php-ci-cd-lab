@extends('layouts.app')
@section('title', 'Створення запису')
@section('content')
<h1>Товари — створення запису</h1>
<form action="{{ route('catalog.store') }}" method="POST" class="bg-white p-4 rounded">
    @csrf
    
    @include('catalog._form')
    <button class="btn btn-success">Зберегти</button>
    <a class="btn btn-secondary" href="{{ route('catalog.index') }}">Скасувати</a>
</form>
@endsection
