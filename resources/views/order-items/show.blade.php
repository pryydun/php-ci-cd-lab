@extends('layouts.app')
@section('title', 'Позиції замовлень')
@section('content')
<h1>Позиції замовлень №{{ $record->id }}</h1><dl><dt>Замовлення</dt><dd>{{ data_get($record, 'order.id') ?? '—' }}</dd><dt>Покупець</dt><dd>{{ data_get($record, 'order.customer.name') ?? '—' }}</dd><dt>Товар на момент покупки</dt><dd>{{ data_get($record, 'product_label') ?? '—' }}</dd><dt>Кількість</dt><dd>{{ data_get($record, 'quantity') ?? '—' }}</dd><dt>Ціна, грн</dt><dd>{{ data_get($record, 'unit_price') ?? '—' }}</dd></dl>
@can('update', $record)<a class="btn btn-primary" href="{{ route('ui.order-items.edit', $record) }}">Редагувати</a>@endcan
@can('delete', $record)<x-delete-form :action="route('ui.order-items.destroy', $record)" />@endcan
<a class="btn btn-secondary" href="{{ route('ui.order-items.index') }}">До списку</a>
@endsection
