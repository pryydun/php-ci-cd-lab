@extends('layouts.app')
@section('title', 'Створення запису')
@section('content')
<h1>Створення запису</h1><form class="bg-white p-4 rounded" method="POST" action="{{ route('ui.order-items.store') }}">
@csrf 
<p>Ціна та назва фіксуються сервером. Склад змінюється лише до підтвердження замовлення.</p><x-form.select name="order_id" label="Нове замовлення" :options="$orders" /><x-form.select name="variant_id" label="Варіант товару" :options="$variants" /><x-form.input name="quantity" label="Кількість" type="number" min="1" :value="$record->quantity ?? 1" />
<button class="btn btn-success">Зберегти</button> <a class="btn btn-secondary" href="{{ route('ui.order-items.index') }}">Скасувати</a></form>
@endsection
