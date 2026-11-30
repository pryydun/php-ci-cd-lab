@extends('layouts.app')
@section('title', 'Створення запису')
@section('content')
<h1>Варіанти товарів — створення запису</h1>
<form action="{{ route('ui.variants.store') }}" method="POST" class="bg-white p-4 rounded">
    @csrf
    
    @include('variants._form')
    <button class="btn btn-success">Зберегти</button>
    <a class="btn btn-secondary" href="{{ route('ui.variants.index') }}">Скасувати</a>
</form>
@endsection
