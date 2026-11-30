@extends('layouts.app')
@section('title', 'Створення запису')
@section('content')
<h1>Створення запису</h1><form class="bg-white p-4 rounded" method="POST" action="{{ route('ui.carts.store') }}">
@csrf 
@include('carts._form')
<button class="btn btn-success">Зберегти</button> <a class="btn btn-secondary" href="{{ route('ui.carts.index') }}">Скасувати</a></form>
@endsection
