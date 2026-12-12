<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (! User::where('role', 'super_owner')->exists()) {
            return redirect()->route('setup.create');
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = Str::lower($credentials['email']);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            Log::warning('Authentication failed', [
                'email_hash' => hash('sha256', $credentials['email']),
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 255),
            ]);

            return back()->withErrors(['email' => 'Sign-in failed. Check your credentials or wait before trying again.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        Log::info('User signed in', ['user_id' => $request->user()->id, 'ip' => $request->ip()]);

        return redirect()->intended($request->user()->isSuperOwner()
            ? route('super.dashboard')
            : route('owner.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $userId = $request->user()?->id;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Log::info('User signed out', ['user_id' => $userId, 'ip' => $request->ip()]);

        return redirect()->route('login');
    }
}
