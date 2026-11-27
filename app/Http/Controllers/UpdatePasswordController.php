<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordController extends Controller
{
    public function edit(): RedirectResponse
    {
        return redirect()->route('profile.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ], [
            'current_password.current_password' => 'Sandi sementara atau sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi sandi baru tidak sesuai.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ]);
        $user->setRememberToken(Str::random(60));
        $user->save();

        return redirect()->route('profile.edit')
            ->with('success', 'Sandi berhasil diperbarui.');
    }
}
