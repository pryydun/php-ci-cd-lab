@extends('layouts.app')
@section('title', 'Замовлення')
@section('content')
<h1>Замовлення №{{ $record->id }}</h1><dl><dt>Покупець</dt><dd>{{ data_get($record, 'customer.name') ?? '—' }}</dd><dt>Одержувач</dt><dd>{{ data_get($record, 'recipient_name') ?? '—' }}</dd><dt>Сума, грн</dt><dd>{{ data_get($record, 'total') ?? '—' }}</dd><dt>Статус</dt><dd>{{ __('store.statuses.'.$record->status) }}</dd></dl><p>Телефон: {{ $record->recipient_phone }}</p><p>Адреса: {{ $record->delivery_address }}</p><p>Номер відправлення: {{ $record->tracking_number ?? '—' }}</p>
<h2>Позиції замовлення</h2>@foreach($record->items as $line)<p><a href="{{ route('ui.order-items.show', $line) }}">{{ $line->product_label }}</a> — {{ $line->unit_price }} грн × {{ $line->quantity }}</p>@endforeach
@can('update', $record)<a class="btn btn-primary" href="{{ route('ui.orders.edit', $record) }}">Редагувати</a>@endcan
@can('delete', $record)<x-delete-form :action="route('ui.orders.destroy', $record)" />@endcan
<a class="btn btn-secondary" href="{{ route('ui.orders.index') }}">До списку</a>
@endsection
