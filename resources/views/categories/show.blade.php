@extends('layouts.app')
@section('title', 'Категорії — перегляд')
@section('content')
<h1>Категорії №{{ $record->id }}</h1><dl><dt>Назва</dt><dd>{{ $record->name ?? '—' }}</dd>
<dt>Унікальна адреса</dt><dd>{{ $record->slug ?? '—' }}</dd>
<dt>Опис</dt><dd>{{ $record->description ?? '—' }}</dd>
</dl>@foreach($record->products as $product) @can('view', $product)<p><a href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a></p>@endcan @endforeach
@can('update', $record)<a class="btn btn-primary" href="{{ route('ui.categories.edit', $record) }}">Редагувати</a>@endcan
@can('delete', $record)<x-delete-form :action="route('ui.categories.destroy', $record)" />@endcan
<a class="btn btn-secondary" href="{{ route('ui.categories.index') }}">До списку</a>
@endsection
