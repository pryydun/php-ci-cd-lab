@extends('layouts.app')
@section('title', 'Редагування запису')
@section('content')
<h1>Редагування запису</h1><form class="bg-white p-4 rounded" method="POST" action="{{ route('ui.order-items.update', $record) }}">
@csrf @method('PUT')
<p>Ціна та назва фіксуються сервером. Склад змінюється лише до підтвердження замовлення.</p><p>{{ $record->product_label }} — {{ $record->unit_price }} грн</p><x-form.input name="quantity" label="Кількість" type="number" min="1" :value="$record->quantity ?? 1" />
<button class="btn btn-success">Зберегти</button> <a class="btn btn-secondary" href="{{ route('ui.order-items.index') }}">Скасувати</a></form>
@endsection
