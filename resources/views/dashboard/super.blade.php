<x-layouts.app title="Super Owner Dashboard">
    <section class="hero-row">
        <div><span class="eyebrow">Super Owner dashboard</span><h1>Shop administration</h1><p>Manage owner access and oversee the Crazzy Bites system.</p></div>
        <span class="status-pill">System online</span>
    </section>
    @if (session('status'))<div class="alert success">{{ session('status') }}</div>@endif
    <section class="stat-grid">
        <article class="stat"><span>Owner accounts</span><strong>{{ $owners->count() }}</strong><small>{{ $owners->where('is_active', true)->count() }} active</small></article>
        <article class="stat"><span>Orders today</span><strong>—</strong><small>Order module coming next</small></article>
        <article class="stat"><span>Low stock</span><strong>—</strong><small>Inventory module coming next</small></article>
    </section>
    <section class="dashboard-grid">
        <div class="card">
            <div class="section-heading"><div><span class="eyebrow">Access control</span><h2>Owner accounts</h2></div></div>
            <div class="owner-list">
                @forelse ($owners as $owner)
                    <div class="owner-row">
                        <span class="avatar">{{ strtoupper(substr($owner->name, 0, 1)) }}</span>
                        <span class="owner-info"><strong>{{ $owner->name }}</strong><small>{{ $owner->email }}</small></span>
                        <span class="badge {{ $owner->is_active ? 'active' : 'inactive' }}">{{ $owner->is_active ? 'Active' : 'Disabled' }}</span>
                        <form method="POST" action="{{ route('super.owners.toggle', $owner) }}">@csrf @method('PATCH')<button class="button small ghost" type="submit">{{ $owner->is_active ? 'Disable' : 'Enable' }}</button></form>
                    </div>
                @empty
                    <div class="empty">No Owner accounts yet. Create the first one using the form.</div>
                @endforelse
            </div>
        </div>
        <form class="card owner-form" method="POST" action="{{ route('super.owners.store') }}">
            @csrf
            <span class="eyebrow">New account</span><h2>Create an Owner</h2><p class="muted">Owners can enter and manage daily shop activity.</p>
            <label>Full name<input name="name" value="{{ old('name') }}" required maxlength="255"></label>
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" required maxlength="255"></label>
            <label>Temporary password<input type="password" name="password" required minlength="12" autocomplete="new-password"><small>12+ characters with uppercase, lowercase, number, and symbol</small></label>
            <label>Confirm password<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
            @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
            <button class="button primary wide" type="submit">Create Owner account</button>
        </form>
    </section>
</x-layouts.app>
