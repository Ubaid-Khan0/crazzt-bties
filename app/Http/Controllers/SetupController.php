<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (User::where('role', 'super_owner')->exists()) {
            return redirect()->route('login');
        }

        return view('auth.setup');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            DB::table('bootstrap_locks')->where('id', 1)->lockForUpdate()->first();

            abort_if(User::where('role', 'super_owner')->exists(), 409, 'Super Owner setup is already complete.');

            return User::create([...$validated, 'role' => 'super_owner', 'is_active' => true]);
        });

        Auth::login($user);
        $request->session()->regenerate();
        Log::notice('Initial Super Owner created', ['user_id' => $user->id, 'ip' => $request->ip()]);

        return redirect()->route('super.dashboard');
    }
}
