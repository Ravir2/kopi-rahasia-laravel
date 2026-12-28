<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger
    ) {}

    public function show(Request $request): View
    {
        return view('customer.profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.regex' => 'Format nomor HP hanya boleh berisi angka, spasi, tanda +, -, atau tanda kurung.',
        ]);

        $user = $request->user();
        $user->update([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) && trim($validated['phone']) !== '' ? trim($validated['phone']) : null,
        ]);

        $this->logger->log(
            action: 'profile.updated',
            description: "{$user->name} memperbarui informasi profil.",
            subject: $user,
            request: $request,
            userId: $user->id
        );

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $user = $request->user();
        $currentSessionId = $request->session()->getId();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'password_reset_required' => false,
            'remember_token' => Str::random(60),
        ])->save();

        // Revoke all other active sessions for this user and rotate current session ID.
        if (config('session.driver') === 'database' && Schema::hasTable((string) config('session.table', 'sessions'))) {
            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        $request->session()->regenerate();

        $this->logger->log(
            action: 'profile.password_updated',
            description: "{$user->name} mengubah password akun (sesi lain dicabut).",
            subject: $user,
            request: $request,
            userId: $user->id
        );

        return back()->with('success', 'Password berhasil diubah dan sesi perangkat lain telah dikeluarkan.');
    }
}
