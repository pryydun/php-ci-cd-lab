@extends('layouts.app')
@section('title', 'Товари')
@section('content')
<h1>Товари</h1>
@include('catalog._filters')
@can('create', \App\Models\Product::class)<a class="btn btn-primary mb-3" href="{{ route('catalog.create') }}">Додати новий запис</a>@endcan
<div class="table-responsive"><table class="table table-striped table-bordered align-middle">
<thead><tr><th>ID</th><th>Назва</th><th>Бренд</th><th>Категорія</th><th>Активний</th><th>Варіанти</th><th>Дії</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->id }}</td><td>{{ data_get($item, 'name') ?? '—' }}</td><td>{{ data_get($item, 'brand') ?? '—' }}</td><td>{{ data_get($item, 'category.name') ?? '—' }}</td><td>{{ $item->is_active ? 'Так' : 'Ні' }}</td><td>@foreach($item->variants as $variant)<div>{{ $variant->sku }}: {{ $variant->size }}, {{ $variant->color }} — {{ $variant->price }} грн</div>@endforeach</td><td>
<a class="btn btn-sm btn-outline-primary" href="{{ route('catalog.show', $item) }}">Перегляд</a>

@can('update', $item)<a class="btn btn-sm btn-outline-secondary" href="{{ route('catalog.edit', $item) }}">Редагувати</a>@endcan
@can('delete', $item)<x-delete-form :action="route('catalog.destroy', $item)" />@endcan

</td></tr>
@empty<tr><td colspan="10">Записів не знайдено.</td></tr>@endforelse
</tbody></table></div>
{{ $items->links('pagination::bootstrap-5') }}
@endsection
