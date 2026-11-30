@extends('layouts.app')
@section('title', 'Варіанти товарів')
@section('content')
<h1>Варіанти товарів</h1>

@can('create', \App\Models\ProductVariant::class)<a class="btn btn-primary mb-3" href="{{ route('ui.variants.create') }}">Додати новий запис</a>@endcan
<div class="table-responsive"><table class="table table-striped table-bordered align-middle">
<thead><tr><th>ID</th><th>SKU</th><th>Товар</th><th>Розмір</th><th>Колір</th><th>Ціна</th><th>Залишок</th><th>Дії</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->id }}</td><td>{{ data_get($item, 'sku') ?? '—' }}</td><td>{{ data_get($item, 'product.name') ?? '—' }}</td><td>{{ data_get($item, 'size') ?? '—' }}</td><td>{{ data_get($item, 'color') ?? '—' }}</td><td>{{ data_get($item, 'price') ?? '—' }}</td><td>{{ data_get($item, 'stock') ?? '—' }}</td><td>
<a class="btn btn-sm btn-outline-primary" href="{{ route('ui.variants.show', $item) }}">Перегляд</a>

@can('update', $item)<a class="btn btn-sm btn-outline-secondary" href="{{ route('ui.variants.edit', $item) }}">Редагувати</a>@endcan
@can('delete', $item)<x-delete-form :action="route('ui.variants.destroy', $item)" />@endcan

</td></tr>
@empty<tr><td colspan="10">Записів не знайдено.</td></tr>@endforelse
</tbody></table></div>
{{ $items->links('pagination::bootstrap-5') }}
@endsection
