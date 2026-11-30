@extends('layouts.app')
@section('title', 'Редагування запису')
@section('content')
<h1>Покупці — редагування запису</h1>
<form action="{{ route('ui.customers.update', $record) }}" method="POST" class="bg-white p-4 rounded">
    @csrf
    @method('PUT')
    @include('customers._form')
    <button class="btn btn-success">Зберегти</button>
    <a class="btn btn-secondary" href="{{ route('ui.customers.index') }}">Скасувати</a>
</form>
@endsection
