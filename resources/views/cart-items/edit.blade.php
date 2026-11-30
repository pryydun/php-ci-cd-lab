@extends('layouts.app')
@section('title', 'Редагування запису')
@section('content')
<h1>Редагування запису</h1><form class="bg-white p-4 rounded" method="POST" action="{{ route('ui.cart-items.update', $record) }}">
@csrf @method('PUT')
@include('cart-items._form')
<button class="btn btn-success">Зберегти</button> <a class="btn btn-secondary" href="{{ route('ui.cart-items.index') }}">Скасувати</a></form>
@endsection
