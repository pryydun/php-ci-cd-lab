@extends('layouts.app')
@section('title', 'Оформлення замовлення')
@section('content')
<h1>Оформлення замовлення</h1>
@if(auth()->user()->role === 'admin')
<form method="GET" action="{{ route('ui.orders.create') }}"><x-form.select name="customer_id" label="Оберіть покупця та завантажте його кошик" :options="$customers" :value="$customerId" /><button class="btn btn-secondary mb-3">Завантажити кошик</button></form>
@endif
@if($cart && $cart->variants->isNotEmpty())
<h2>Перевірте склад і суму</h2>
@foreach($cart->variants as $v)<p>{{ $v->product->name }} / {{ $v->sku }} — {{ $v->price }} грн × {{ $v->pivot->quantity }}</p>@endforeach
<p><strong>Разом: {{ number_format($total, 2, '.', ' ') }} грн.</strong> Оплата при отриманні. Доставка оплачується перевізнику окремо.</p>
<form action="{{ route('ui.orders.store') }}" method="POST">@csrf
<input type="hidden" name="customer_id" value="{{ $customerId }}">
<input type="hidden" name="checkout_key" value="{{ old('checkout_key', $checkoutKey) }}">
<input type="hidden" name="expected_total" value="{{ $total }}">
<x-form.input name="recipient_name" label="Одержувач" :value="$cart->customer?->name" />
<x-form.input name="recipient_phone" label="Телефон" :value="$cart->customer?->phone" />
<x-form.input name="delivery_address" label="Адреса доставки" :value="$cart->customer?->default_address" />
<button class="btn btn-success">Підтвердити замовлення</button></form>
@else<p>Кошик порожній або покупця не обрано.</p>@endif
<a href="{{ route('ui.carts.index') }}" class="btn btn-secondary mt-3">До кошиків</a>
@endsection
