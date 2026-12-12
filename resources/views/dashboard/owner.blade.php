<x-layouts.app title="Owner Dashboard">
    <section class="hero-row">
        <div><span class="eyebrow">Owner dashboard</span><h1>Good day, {{ auth()->user()->name }}.</h1><p>Your daily shop workspace is ready for the next modules.</p></div>
        <span class="status-pill">System online</span>
    </section>
    <section class="stat-grid">
        <article class="stat"><span>Orders today</span><strong>{{ $orderCount }}</strong><small>Completed orders</small></article>
        <article class="stat"><span>Sales today</span><strong>PKR {{ number_format($salesCents / 100, 2) }}</strong><small>Including delivery fees</small></article>
        <article class="stat"><span>Low stock</span><strong>{{ $lowStockCount }}</strong><small>At or below alert threshold</small></article>
    </section>
    <section class="card module-card">
        <span class="eyebrow">Quick actions</span><h2>Daily operations</h2>
        <div class="module-grid">
            <a href="{{ route('shop.orders.create') }}">New order<small>Dine-in, takeaway, or delivery</small><em>Open</em></a>
            <a href="{{ route('shop.products.index') }}">Products<small>Manage menu and prices</small><em>Open</em></a>
            <a href="{{ route('shop.inventory.index') }}">Inventory<small>Stock in and adjustments</small><em>Open</em></a>
            <a href="{{ route('shop.orders.index') }}">Order history<small>Find and reprint receipts</small><em>Open</em></a>
        </div>
        <p class="muted">Choose an action to manage daily shop operations.</p>
    </section>
</x-layouts.app>
