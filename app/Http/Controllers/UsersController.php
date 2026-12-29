<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Lets the admin edit, archive and restore staff accounts. Customer and admin accounts
 * are never managed here.
 */
class UsersController extends Controller
{
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'staff', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8'],
            'specialties' => ['nullable', 'array'],
            'specialties.*' => ['integer', Rule::exists('staff_roles', 'id')],
        ]);
        $specialties = $data['specialties'] ?? [];
        unset($data['specialties']);

        if (! $request->filled('password')) {
            unset($data['password']);
        }
        $user->update($data);
        $user->staffRoles()->sync($specialties);

        return back()->with('success', "{$user->name}'s details are saved.");
    }

    /**
     * Archived staff keep their history but cannot sign in or be booked.
     */
    public function archive(User $user): RedirectResponse
    {
        abort_unless($user->role === 'staff', 404);

        $user->forceFill(['archived_at' => now()])->save();

        return back()->with('success', "{$user->name} is archived.");
    }

    public function restore(User $user): RedirectResponse
    {
        abort_unless($user->role === 'staff', 404);

        $user->forceFill(['archived_at' => null])->save();

        return back()->with('success', "{$user->name} is active again.");
    }
}
