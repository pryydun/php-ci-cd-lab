@extends('layouts.app')
@section('title', 'Вхід')
@section('content')
<h1>Вхід</h1><form method="POST" action="{{ route('login.submit') }}" class="bg-white p-4 rounded">@csrf
<x-form.input name="email" label="Електронна пошта" type="email" /><x-form.input name="password" label="Пароль" type="password" /><button class="btn btn-primary">Вхід</button></form>
@endsection
