@extends('layouts.app')
@section('title', 'Редагування запису')
@section('content')
<h1>Категорії — редагування запису</h1>
<form action="{{ route('ui.categories.update', $record) }}" method="POST" class="bg-white p-4 rounded">
    @csrf
    @method('PUT')
    @include('categories._form')
    <button class="btn btn-success">Зберегти</button>
    <a class="btn btn-secondary" href="{{ route('ui.categories.index') }}">Скасувати</a>
</form>
@endsection
