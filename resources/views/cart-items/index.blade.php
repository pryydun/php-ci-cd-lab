@extends('layouts.app')
@section('title', 'Позиції кошиків')
@section('content')
<h1>Позиції кошиків</h1>
@can('create', \App\Models\CartItem::class)<a class="btn btn-primary mb-3" href="{{ route('ui.cart-items.create') }}">Додати новий запис</a>@endcan
<div class="table-responsive"><table class="table table-striped table-bordered align-middle"><thead><tr><th>ID</th><th>Кошик</th><th>Покупець</th><th>SKU</th><th>Товар</th><th>Кількість</th><th>Дії</th></tr></thead><tbody>
@forelse($items as $item)<tr><td>{{ $item->id }}</td><td>{{ data_get($item, 'cart.id') ?? '—' }}</td><td>{{ data_get($item, 'cart.customer.name') ?? '—' }}</td><td>{{ data_get($item, 'variant.sku') ?? '—' }}</td><td>{{ data_get($item, 'variant.product.name') ?? '—' }}</td><td>{{ data_get($item, 'quantity') ?? '—' }}</td><td>
<a class="btn btn-sm btn-outline-primary" href="{{ route('ui.cart-items.show', $item) }}">Перегляд</a>
@can('update', $item)<a class="btn btn-sm btn-outline-secondary" href="{{ route('ui.cart-items.edit', $item) }}">Редагувати</a>@endcan
@can('delete', $item)<x-delete-form :action="route('ui.cart-items.destroy', $item)" />@endcan
</td></tr>@empty<tr><td colspan="10">Записів не знайдено.</td></tr>@endforelse
</tbody></table></div>{{ $items->links('pagination::bootstrap-5') }}
@endsection
