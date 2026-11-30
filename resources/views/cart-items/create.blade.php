@extends('layouts.app')
@section('title', 'Створення запису')
@section('content')
<h1>Створення запису</h1><form class="bg-white p-4 rounded" method="POST" action="{{ route('ui.cart-items.store') }}">
@csrf 
@include('cart-items._form')
<button class="btn btn-success">Зберегти</button> <a class="btn btn-secondary" href="{{ route('ui.cart-items.index') }}">Скасувати</a></form>
@endsection
