@extends('layouts.app')
@section('title', 'Доступ заборонено')
@section('content')
<div class="bg-white p-5 rounded shadow-sm">
    <p class="display-3 text-danger">403</p>
    <h1>Доступ заборонено</h1>
    <p>У вас немає права виконувати цю дію або переглядати цей запис.</p>
    <a class="btn btn-primary" href="{{ route('catalog.index') }}">До каталогу</a>
    @guest<a class="btn btn-outline-secondary" href="{{ route('login') }}">Увійти</a>@endguest
</div>
@endsection
