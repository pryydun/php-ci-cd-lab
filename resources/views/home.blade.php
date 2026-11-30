@extends('layouts.app')

@section('title', 'Головна сторінка')

@section('content')

<div class="p-5 mb-4 bg-white rounded-3 shadow-sm">
    <h1 class="display-5 fw-bold">Інтернет-магазин</h1>

    <p class="fs-5 text-muted">
        Система управління товарами, категоріями,
        кошиками та замовленнями.
    </p>

    <a href="{{ route('catalog.index') }}"
       class="btn btn-primary">
        Перейти до каталогу
    </a>
</div>

<div class="row g-4">

    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h4>Товари</h4>
                <p>Перегляд та управління товарами.</p>
                <a href="{{ route('catalog.index') }}"
                   class="btn btn-outline-primary">
                    Відкрити
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h4>Категорії</h4>
                <p>Управління категоріями товарів.</p>
                <a href="{{ route('ui.categories.index') }}"
                   class="btn btn-outline-primary">
                    Відкрити
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h4>Варіанти товарів</h4>
                <p>Управління варіантами та запасами.</p>
                <a href="{{ route('ui.variants.index') }}"
                   class="btn btn-outline-primary">
                    Відкрити
                </a>
            </div>
        </div>
    </div>

</div>

@endsection
