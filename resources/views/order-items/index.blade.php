@extends('layouts.app')
@section('title', 'Позиції замовлень')
@section('content')
<h1>Позиції замовлень</h1>
@can('create', \App\Models\OrderItem::class)<a class="btn btn-primary mb-3" href="{{ route('ui.order-items.create') }}">Додати новий запис</a>@endcan
<div class="table-responsive"><table class="table table-striped table-bordered align-middle"><thead><tr><th>ID</th><th>Замовлення</th><th>Покупець</th><th>Товар на момент покупки</th><th>Кількість</th><th>Ціна, грн</th><th>Дії</th></tr></thead><tbody>
@forelse($items as $item)<tr><td>{{ $item->id }}</td><td>{{ data_get($item, 'order.id') ?? '—' }}</td><td>{{ data_get($item, 'order.customer.name') ?? '—' }}</td><td>{{ data_get($item, 'product_label') ?? '—' }}</td><td>{{ data_get($item, 'quantity') ?? '—' }}</td><td>{{ data_get($item, 'unit_price') ?? '—' }}</td><td>
<a class="btn btn-sm btn-outline-primary" href="{{ route('ui.order-items.show', $item) }}">Перегляд</a>
@can('update', $item)<a class="btn btn-sm btn-outline-secondary" href="{{ route('ui.order-items.edit', $item) }}">Редагувати</a>@endcan
@can('delete', $item)<x-delete-form :action="route('ui.order-items.destroy', $item)" />@endcan
</td></tr>@empty<tr><td colspan="10">Записів не знайдено.</td></tr>@endforelse
</tbody></table></div>{{ $items->links('pagination::bootstrap-5') }}
@endsection
