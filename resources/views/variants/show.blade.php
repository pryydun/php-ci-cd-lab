@extends('layouts.app')
@section('title', 'Варіанти товарів — перегляд')
@section('content')
<h1>Варіанти товарів №{{ $record->id }}</h1><dl><dt>Артикул SKU</dt><dd>{{ $record->sku ?? '—' }}</dd>
<dt>Розмір</dt><dd>{{ $record->size ?? '—' }}</dd>
<dt>Колір</dt><dd>{{ $record->color ?? '—' }}</dd>
<dt>Ціна, грн</dt><dd>{{ $record->price ?? '—' }}</dd>
<dt>Залишок</dt><dd>{{ $record->stock ?? '—' }}</dd>
</dl><p>Товар: {{ $record->product->name }}; категорія: {{ $record->product->category?->name ?? '—' }}</p>
@can('update', $record)<a class="btn btn-primary" href="{{ route('ui.variants.edit', $record) }}">Редагувати</a>@endcan
@can('delete', $record)<x-delete-form :action="route('ui.variants.destroy', $record)" />@endcan
<a class="btn btn-secondary" href="{{ route('ui.variants.index') }}">До списку</a>
@endsection
