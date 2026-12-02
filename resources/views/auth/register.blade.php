@extends('layouts.app')
@section('title', 'Реєстрація')
@section('content')
<h1>Реєстрація</h1><form method="POST" action="{{ route('register') }}" class="bg-white p-4 rounded">@csrf
<x-form.input name="name" label="Ім’я" /><x-form.input name="email" label="Електронна пошта" type="email" /><x-form.input name="password" label="Пароль" type="password" /><x-form.input name="password_confirmation" label="Повторіть пароль" type="password" /><x-form.input name="phone" label="Телефон" /><button class="btn btn-primary">Реєстрація</button></form>
@endsection
