@extends('layouts.app')
@section('title', 'Позиції кошиків')
@section('content')
<h1>Позиції кошиків №{{ $record->id }}</h1><dl><dt>Кошик</dt><dd>{{ data_get($record, 'cart.id') ?? '—' }}</dd><dt>Покупець</dt><dd>{{ data_get($record, 'cart.customer.name') ?? '—' }}</dd><dt>SKU</dt><dd>{{ data_get($record, 'variant.sku') ?? '—' }}</dd><dt>Товар</dt><dd>{{ data_get($record, 'variant.product.name') ?? '—' }}</dd><dt>Кількість</dt><dd>{{ data_get($record, 'quantity') ?? '—' }}</dd></dl>
@can('update', $record)<a class="btn btn-primary" href="{{ route('ui.cart-items.edit', $record) }}">Редагувати</a>@endcan
@can('delete', $record)<x-delete-form :action="route('ui.cart-items.destroy', $record)" />@endcan
<a class="btn btn-secondary" href="{{ route('ui.cart-items.index') }}">До списку</a>
@endsection
