@extends('layouts.app')
@section('title', 'Створення запису')
@section('content')
<h1>Категорії — створення запису</h1>
<form action="{{ route('ui.categories.store') }}" method="POST" class="bg-white p-4 rounded">
    @csrf
    
    @include('categories._form')
    <button class="btn btn-success">Зберегти</button>
    <a class="btn btn-secondary" href="{{ route('ui.categories.index') }}">Скасувати</a>
</form>
@endsection
