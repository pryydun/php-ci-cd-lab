@extends('layouts.app')
@section('title', 'Кошики')
@section('content')
<h1>Кошики №{{ $record->id }}</h1><dl><dt>Покупець</dt><dd>{{ data_get($record, 'customer.name') ?? '—' }}</dd><dt>Валюта</dt><dd>{{ data_get($record, 'currency') ?? '—' }}</dd></dl><h2>Варіанти в кошику</h2>@forelse($record->variants as $v)<p>{{ $v->product->name }} — {{ $v->sku }}, {{ $v->price }} грн × {{ $v->pivot->quantity }}</p>@empty<p>Кошик порожній.</p>@endforelse
@can('create', \App\Models\Order::class)<a class="btn btn-success" href="{{ route('ui.orders.create', ['customer_id' => $record->customer_id]) }}">Оформити замовлення</a>@endcan
@can('update', $record)<a class="btn btn-primary" href="{{ route('ui.carts.edit', $record) }}">Редагувати</a>@endcan
@can('delete', $record)<x-delete-form :action="route('ui.carts.destroy', $record)" />@endcan
<a class="btn btn-secondary" href="{{ route('ui.carts.index') }}">До списку</a>
@endsection
