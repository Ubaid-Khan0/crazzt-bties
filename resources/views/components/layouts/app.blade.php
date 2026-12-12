<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Crazzy Bites' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="topbar">
        <a class="brand" href="/">
            <img class="brand-logo" src="{{ asset('images/crazzy-bites-logo.png') }}" alt="Crazzy Bites">
            <span><small>Shop Manager</small></span>
        </a>
        @auth
            <nav class="main-nav">
                <a href="{{ route('shop.orders.create') }}">New order</a>
                <a href="{{ route('shop.products.index') }}">Products</a>
                <a href="{{ route('shop.inventory.index') }}">Inventory</a>
                <a href="{{ route('shop.orders.index') }}">History</a>
            </nav>
            <div class="user-actions">
                <span><strong>{{ auth()->user()->name }}</strong><small>{{ str_replace('_', ' ', auth()->user()->role) }}</small></span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="button ghost" type="submit">Sign out</button></form>
            </div>
        @endauth
    </header>
    <main class="page-shell">{{ $slot }}</main>
</body>
</html>
