<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Інтернет-магазин')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-xl navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            Інтернет-магазин
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMenu" aria-controls="navbarMenu" aria-expanded="false" aria-label="Перемкнути навігацію">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('home') }}">
                        Головна
                    </a>
                </li>
            @foreach(['catalog.index' => 'Товари', 'ui.categories.index' => 'Категорії', 'ui.variants.index' => 'SKU'] as $route => $label)
<li class="nav-item"><a class="nav-link" href="{{ route($route) }}">{{ $label }}</a></li>
@endforeach
@auth
@foreach(['ui.carts.index' => ['Кошики', \App\Models\Cart::class], 'ui.cart-items.index' => ['Позиції кошиків', \App\Models\CartItem::class], 'ui.orders.index' => ['Замовлення', \App\Models\Order::class], 'ui.order-items.index' => ['Позиції замовлень', \App\Models\OrderItem::class]] as $route => [$label, $model])
@can('viewAny', $model)<li class="nav-item"><a class="nav-link" href="{{ route($route) }}">{{ $label }}</a></li>@endcan
@endforeach
@can('viewAny', \App\Models\Customer::class)<li class="nav-item"><a class="nav-link" href="{{ route('ui.customers.index') }}">Покупці</a></li>@endcan
<li class="nav-item"><span class="nav-link text-white">{{ auth()->user()->name }} · {{ auth()->user()->isAdmin() ? 'Адміністратор' : 'Покупець' }}</span></li>
<li class="nav-item"><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-light">Вийти</button></form></li>
@endauth
@guest
<li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Увійти</a></li>
<li class="nav-item"><a class="nav-link" href="{{ route('register.form') }}">Реєстрація</a></li>
@endguest
</ul>
        </div>
    </div>
</nav>

<main class="container">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert" aria-label="Закрити"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger" role="alert"><strong>Виправте помилки у формі.</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')

</main>

<footer class="text-center text-muted py-4 mt-5">
    Лабораторна робота №9 — Архітектурний рефакторинг і моніторинг
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js">
</script>

</body>
</html>
