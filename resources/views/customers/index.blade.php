@extends('layouts.app')
@section('title', 'Покупці')
@section('content')
<h1>Покупці</h1>

@can('create', \App\Models\Customer::class)<a class="btn btn-primary mb-3" href="{{ route('ui.customers.create') }}">Додати новий запис</a>@endcan
<div class="table-responsive"><table class="table table-striped table-bordered align-middle">
<thead><tr><th>ID</th><th>Ім’я</th><th>Пошта</th><th>Телефон</th><th>Активний</th><th>Дії</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->id }}</td><td>{{ data_get($item, 'name') ?? '—' }}</td><td>{{ data_get($item, 'email') ?? '—' }}</td><td>{{ data_get($item, 'phone') ?? '—' }}</td><td>{{ $item->is_active ? 'Так' : 'Ні' }}</td><td>
<a class="btn btn-sm btn-outline-primary" href="{{ route('ui.customers.show', $item) }}">Перегляд</a>

@can('update', $item)<a class="btn btn-sm btn-outline-secondary" href="{{ route('ui.customers.edit', $item) }}">Редагувати</a>@endcan
@can('delete', $item)<x-delete-form :action="route('ui.customers.destroy', $item)" />@endcan

</td></tr>
@empty<tr><td colspan="10">Записів не знайдено.</td></tr>@endforelse
</tbody></table></div>
{{ $items->links('pagination::bootstrap-5') }}
@endsection
