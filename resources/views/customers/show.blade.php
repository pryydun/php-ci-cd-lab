@extends('layouts.app')
@section('title', 'Покупці — перегляд')
@section('content')
<h1>Покупці №{{ $record->id }}</h1><dl><dt>Ім’я</dt><dd>{{ $record->name ?? '—' }}</dd>
<dt>Електронна пошта</dt><dd>{{ $record->email ?? '—' }}</dd>
<dt>Телефон</dt><dd>{{ $record->phone ?? '—' }}</dd>
<dt>Адреса</dt><dd>{{ $record->default_address ?? '—' }}</dd>
<dt>Код покупця</dt><dd>{{ $record->loyalty_code ?? '—' }}</dd>
</dl>@if($record->cart)<p><a href="{{ route('ui.carts.show', $record->cart) }}">Кошик покупця</a></p>@endif @foreach($record->orders as $order)<p><a href="{{ route('ui.orders.show', $order) }}">Замовлення №{{ $order->id }}</a></p>@endforeach
@can('update', $record)<a class="btn btn-primary" href="{{ route('ui.customers.edit', $record) }}">Редагувати</a>@endcan
@can('delete', $record)<x-delete-form :action="route('ui.customers.destroy', $record)" />@endcan
<a class="btn btn-secondary" href="{{ route('ui.customers.index') }}">До списку</a>
@endsection
