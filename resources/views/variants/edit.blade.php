@extends('layouts.app')
@section('title', 'Редагування запису')
@section('content')
<h1>Варіанти товарів — редагування запису</h1>
<form action="{{ route('ui.variants.update', $record) }}" method="POST" class="bg-white p-4 rounded">
    @csrf
    @method('PUT')
    @include('variants._form')
    <button class="btn btn-success">Зберегти</button>
    <a class="btn btn-secondary" href="{{ route('ui.variants.index') }}">Скасувати</a>
</form>
@endsection
