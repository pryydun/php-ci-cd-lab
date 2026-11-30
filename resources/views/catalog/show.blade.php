@extends('layouts.app')
@section('title', 'Товари — перегляд')
@section('content')
<h1>Товари №{{ $record->id }}</h1><dl><dt>Назва</dt><dd>{{ $record->name ?? '—' }}</dd>
<dt>Бренд</dt><dd>{{ $record->brand ?? '—' }}</dd>
<dt>Опис</dt><dd>{{ $record->description ?? '—' }}</dd>
</dl><p>Категорія: {{ $record->category?->name ?? 'Без категорії' }}</p>@foreach($record->variants as $v)<p><a href="{{ route('ui.variants.show', $v) }}">{{ $v->sku }}</a> — {{ $v->size }}, {{ $v->color }}, {{ $v->price }} грн; залишок {{ $v->stock }}</p>@endforeach
@can('update', $record)<a class="btn btn-primary" href="{{ route('catalog.edit', $record) }}">Редагувати</a>@endcan
@can('delete', $record)<x-delete-form :action="route('catalog.destroy', $record)" />@endcan
<a class="btn btn-secondary" href="{{ route('catalog.index') }}">До списку</a>
@endsection
