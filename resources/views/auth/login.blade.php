<x-layouts.app title="Sign in">
    <section class="auth-wrap compact">
        <div class="auth-copy">
            <span class="eyebrow">Welcome back</span>
            <h1>Run the shop with clarity.</h1>
            <p>Sign in to manage owners, orders, products, inventory, receipts, and reports.</p>
        </div>
        <form class="card auth-card" method="POST" action="{{ route('login.store') }}">
            @csrf
            <h2>Sign in</h2>
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
            <button class="button primary wide" type="submit">Sign in</button>
        </form>
    </section>
</x-layouts.app>
