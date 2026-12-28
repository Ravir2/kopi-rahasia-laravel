@extends('layouts.app')

@section('title', 'Masuk — Kopi Rahasia')

@section('content')
<div class="kr-container py-5 my-md-3">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9" data-reveal="zoom">
            <div class="kr-card overflow-hidden border-0 shadow" style="border-radius: 26px;">
                <div class="row g-0">
                    <div class="col-md-5 d-none d-md-flex flex-column justify-content-between p-4 p-lg-5 kr-auth-panel">
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ asset('assets/bean.png') }}" alt="Logo" class="kr-brand-icon" width="34" height="34">
                            <span class="fw-bold fs-5">Kopi Rahasia</span>
                        </div>
                        <div>
                            <span class="kr-hero-pill mb-3" style="font-size: 0.72rem;">Member Access</span>
                            <h2 class="h3 fw-bold mb-2 lh-sm">Selamat Datang Kembali</h2>
                            <p class="small mb-0" style="color: rgba(255,255,255,0.72);">Masuk untuk memesan kopi favorit Anda, membayar praktis dengan QRIS Midtrans, dan melacak riwayat pesanan.</p>
                        </div>
                    </div>
                    <div class="col-md-7 p-4 p-md-5 bg-white">
                        <h1 class="h3 fw-bold kr-text-espresso mb-1">Masuk ke Akun</h1>
                        <p class="text-muted small mb-4">Gunakan email dan password terdaftar Anda.</p>

                        <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold small">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama@email.com" required autofocus>
                                </div>
                                @error('email')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold small">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Masukkan password" required>
                                </div>
                                @error('password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                <label class="form-check-label small text-muted" for="remember">Ingat saya di perangkat ini</label>
                            </div>

                            <button type="submit" class="btn btn-espresso w-100 py-2 kr-magnetic" data-loading-text="Memeriksa akun...">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
                            </button>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top small text-muted">
                            Belum punya akun? <a href="{{ route('register') }}" class="kr-link-underline kr-text-accent ms-1">Daftar Member Baru</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
