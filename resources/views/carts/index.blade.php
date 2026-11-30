@extends('layouts.app')
@section('title', 'Кошики')
@section('content')
<h1>Кошики</h1>
@can('create', \App\Models\Cart::class)<a class="btn btn-primary mb-3" href="{{ route('ui.carts.create') }}">Додати новий запис</a>@endcan
<div class="table-responsive"><table class="table table-striped table-bordered align-middle"><thead><tr><th>ID</th><th>Покупець</th><th>Валюта</th><th>Дії</th></tr></thead><tbody>
@forelse($items as $item)<tr><td>{{ $item->id }}</td><td>{{ data_get($item, 'customer.name') ?? '—' }}</td><td>{{ data_get($item, 'currency') ?? '—' }}</td><td>
<a class="btn btn-sm btn-outline-primary" href="{{ route('ui.carts.show', $item) }}">Перегляд</a>
@can('update', $item)<a class="btn btn-sm btn-outline-secondary" href="{{ route('ui.carts.edit', $item) }}">Редагувати</a>@endcan
@can('delete', $item)<x-delete-form :action="route('ui.carts.destroy', $item)" />@endcan
</td></tr>@empty<tr><td colspan="10">Записів не знайдено.</td></tr>@endforelse
</tbody></table></div>{{ $items->links('pagination::bootstrap-5') }}
@endsection
