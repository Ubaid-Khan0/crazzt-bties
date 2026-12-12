<x-layouts.app title="Create Super Owner">
    <section class="auth-wrap">
        <div class="auth-copy">
            <span class="eyebrow">First-time setup</span>
            <h1>Set up your shop control center.</h1>
            <p>Create the only Super Owner account. After this step, public setup closes and only you can create Owner accounts.</p>
            <div class="security-note">Protected by encrypted passwords, secure sessions, and one-time database locking.</div>
        </div>
        <form class="card auth-card" method="POST" action="{{ route('setup.store') }}">
            @csrf
            <h2>Create Super Owner</h2>
            <p class="muted">Use credentials that only the shop administrator knows.</p>
            <label>Full name<input name="name" value="{{ old('name') }}" required maxlength="255" autofocus autocomplete="name"></label>
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="username"></label>
            <label>Password<input type="password" name="password" required minlength="12" autocomplete="new-password"><small>12+ characters with uppercase, lowercase, number, and symbol</small></label>
            <label>Confirm password<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
            @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
            <button class="button primary wide" type="submit">Create secure account</button>
        </form>
    </section>
</x-layouts.app>
