<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $normalizedEmail = Str::lower(trim((string) $request->string('email')));
        $throttleKey = Str::transliterate($normalizedEmail.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            $this->logger->log(
                action: 'auth.login_throttled',
                description: 'Percobaan login dibatasi (rate limit) untuk email: '.Str::limit($normalizedEmail, 120, ''),
                properties: ['retry_after_seconds' => $seconds],
                request: $request,
                userId: null
            );

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($throttleKey, 60);

            $this->logger->log(
                action: 'auth.login_failed',
                description: 'Percobaan login gagal untuk email: '.Str::limit($normalizedEmail, 120, ''),
                request: $request,
                userId: null
            );

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            $this->logger->log(
                action: 'auth.login_blocked_inactive',
                description: "Login ditolak karena akun {$user->email} dinonaktifkan.",
                subject: $user,
                request: $request,
                userId: $user->id
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin.',
            ]);
        }

        $request->session()->regenerate();

        $this->logger->log(
            action: 'auth.login',
            description: "{$user->name} ({$user->role->label()}) masuk ke sistem.",
            subject: $user,
            request: $request,
            userId: $user->id
        );

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'))
                ->with('success', 'Selamat datang kembali, '.$user->name.'!');
        }

        return redirect()->intended(route('home'))
            ->with('success', 'Selamat datang kembali, '.$user->name.'!');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        // Role is strictly forced server-side to Customer. Public admin registration is forbidden.
        $user = new User([
            'name' => $request->string('name')->trim()->toString(),
            'email' => Str::lower($request->string('email')->trim()->toString()),
            'phone' => $request->string('phone')->trim()->toString() ?: null,
            'password' => $request->string('password')->toString(),
        ]);
        $user->assignRole(UserRole::Customer);
        $user->is_active = true;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        $this->logger->log(
            action: 'auth.register',
            description: "Pelanggan baru terdaftar: {$user->name} ({$user->email}).",
            subject: $user,
            request: $request,
            userId: $user->id
        );

        return redirect()->route('home')
            ->with('success', 'Akun berhasil dibuat! Selamat menikmati menu Kopi Rahasia.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->logger->log(
                action: 'auth.logout',
                description: "{$user->name} keluar dari sistem.",
                subject: $user,
                request: $request,
                userId: $user->id
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('success', 'Anda telah berhasil keluar.');
    }
}
