@extends('layouts.app')
@section('title', 'Редагування замовлення')
@section('content')
<h1>Редагування замовлення №{{ $record->id }}</h1>
<p>Послідовність: нове → підтверджене → відправлене → завершене. Скасування доступне до відправлення. Скасоване та завершене замовлення не редагуються.</p>
<form method="POST" action="{{ route('ui.orders.update', $record) }}">@csrf @method('PUT')
<x-form.input name="recipient_name" label="Одержувач" :value="$record->recipient_name" />
<x-form.input name="recipient_phone" label="Телефон" :value="$record->recipient_phone" />
<x-form.input name="delivery_address" label="Адреса доставки" :value="$record->delivery_address" />
<x-form.select name="status" label="Статус" :options="__('store.statuses')" :value="$record->status" />
<x-form.input name="tracking_number" label="Номер відправлення" :value="$record->tracking_number" />
<button class="btn btn-success">Зберегти</button> <a class="btn btn-secondary" href="{{ route('ui.orders.index') }}">Скасувати</a>
</form>
@endsection
