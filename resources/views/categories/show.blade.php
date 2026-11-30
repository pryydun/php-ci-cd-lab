@extends('layouts.app')
@section('title', 'Категорії — перегляд')
@section('content')
<h1>Категорії №{{ $record->id }}</h1><dl><dt>Назва</dt><dd>{{ $record->name ?? '—' }}</dd>
<dt>Унікальна адреса</dt><dd>{{ $record->slug ?? '—' }}</dd>
<dt>Опис</dt><dd>{{ $record->description ?? '—' }}</dd>
</dl>@foreach($record->products as $product) @if($product->is_active || auth()->user()?->role === 'admin')<p><a href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a></p>@endif @endforeach
@if(auth()->user()?->role === 'admin')<a class="btn btn-primary" href="{{ route('ui.categories.edit', $record) }}">Редагувати</a><x-delete-form :action="route('ui.categories.destroy', $record)" />@endif
<a class="btn btn-secondary" href="{{ route('ui.categories.index') }}">До списку</a>
@endsection
