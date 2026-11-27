<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('auth.profile');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'address_detail' => ['nullable', 'string', 'max:1000'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'required_with:current_password', 'string', Password::min(8), 'confirmed'],
        ], [
            'current_password.current_password' => 'Sandi sementara atau sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi sandi baru tidak sesuai.',
        ]);

        $user = $request->user();
        $user->fill([
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'address_detail' => $validated['address_detail'] ?? null,
        ]);

        if (! empty($validated['password'])) {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
            ]);
            $user->setRememberToken(Str::random(60));
        }

        $user->save();

        return redirect()->route('profile.edit')
            ->with('success', 'Profil berhasil diperbarui.');
    }
}
