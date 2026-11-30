@extends('layouts.app')
@section('title', 'Редагування запису')
@section('content')
<h1>Товари — редагування запису</h1>
<form action="{{ route('catalog.update', $record) }}" method="POST" class="bg-white p-4 rounded">
    @csrf
    @method('PUT')
    @include('catalog._form')
    <button class="btn btn-success">Зберегти</button>
    <a class="btn btn-secondary" href="{{ route('catalog.index') }}">Скасувати</a>
</form>
@endsection
