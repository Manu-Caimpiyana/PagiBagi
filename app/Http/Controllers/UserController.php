<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function showLogin(): View
    {
        return view('login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'NIS, NIP, atau Email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identifier = trim($validated['identifier']);
        $normalizedEmail = mb_strtolower($identifier);

        $user = User::query()
            ->where(function ($query) use ($identifier, $normalizedEmail): void {
                $query->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                    ->orWhere('nis', $identifier)
                    ->orWhere('nip', $identifier);
            })
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withErrors(['identifier' => 'NIS/NIP/Email atau kata sandi tidak sesuai.'])
                ->onlyInput('identifier');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['identifier' => 'Akun Anda sedang dinonaktifkan. Hubungi Guru PJ untuk informasi lebih lanjut.'])
                ->onlyInput('identifier');
        }

        Auth::login($user, false);
        $request->session()->regenerate();

        if ($user->must_change_password) {
            return redirect()->route('password.change.edit')
                ->with('info', 'Demi keamanan, silakan ganti kata sandi awal Anda terlebih dahulu.');
        }

        return redirect()->route($user->dashboardRouteName());
    }

    public function showChangePassword(Request $request): View
    {
        return view('auth.change-password', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    $newPassword = (string) $value;

                    if (Hash::check($newPassword, $user->password)) {
                        $fail('Kata sandi baru harus berbeda dari kata sandi saat ini.');

                        return;
                    }

                    $lowerPassword = mb_strtolower(trim($newPassword));
                    $identityValues = array_filter([
                        $user->nis !== null ? mb_strtolower(trim($user->nis)) : null,
                        $user->nip !== null ? mb_strtolower(trim($user->nip)) : null,
                        $user->email !== null ? mb_strtolower(trim($user->email)) : null,
                    ]);

                    if (in_array($lowerPassword, $identityValues, true)) {
                        $fail('Kata sandi baru tidak boleh sama dengan NIS, NIP, atau Email Anda.');
                    }
                },
            ],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal harus 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

        $request->session()->regenerate();

        return redirect()->route($user->dashboardRouteName())
            ->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari akun.');
    }
}
