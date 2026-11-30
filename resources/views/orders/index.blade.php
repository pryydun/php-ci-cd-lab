@extends('layouts.app')
@section('title', 'Замовлення')
@section('content')
<h1>Замовлення</h1>
@can('create', \App\Models\Order::class)<a class="btn btn-primary mb-3" href="{{ route('ui.orders.create') }}">Додати новий запис</a>@endcan
<div class="table-responsive"><table class="table table-striped table-bordered align-middle"><thead><tr><th>ID</th><th>Покупець</th><th>Одержувач</th><th>Сума, грн</th><th>Статус</th><th>Дії</th></tr></thead><tbody>
@forelse($items as $item)<tr><td>{{ $item->id }}</td><td>{{ data_get($item, 'customer.name') ?? '—' }}</td><td>{{ data_get($item, 'recipient_name') ?? '—' }}</td><td>{{ data_get($item, 'total') ?? '—' }}</td><td>{{ __('store.statuses.'.$item->status) }}</td><td>
<a class="btn btn-sm btn-outline-primary" href="{{ route('ui.orders.show', $item) }}">Перегляд</a>
@can('update', $item)<a class="btn btn-sm btn-outline-secondary" href="{{ route('ui.orders.edit', $item) }}">Редагувати</a>@endcan
@can('delete', $item)<x-delete-form :action="route('ui.orders.destroy', $item)" />@endcan
</td></tr>@empty<tr><td colspan="10">Записів не знайдено.</td></tr>@endforelse
</tbody></table></div>{{ $items->links('pagination::bootstrap-5') }}
@endsection
