<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class OwnerController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $owner = User::create([
            ...$validated,
            'role' => 'owner',
            'created_by' => $request->user()->id,
            'is_active' => true,
        ]);
        Log::notice('Owner account created', ['owner_id' => $owner->id, 'actor_id' => $request->user()->id]);

        return back()->with('status', 'Owner account created successfully.');
    }

    public function toggle(Request $request, User $owner): RedirectResponse
    {
        abort_unless($owner->role === 'owner', 404);
        $owner->update(['is_active' => ! $owner->is_active]);
        Log::notice('Owner access changed', [
            'owner_id' => $owner->id,
            'is_active' => $owner->is_active,
            'actor_id' => $request->user()->id,
        ]);

        return back()->with('status', 'Owner access updated.');
    }
}
