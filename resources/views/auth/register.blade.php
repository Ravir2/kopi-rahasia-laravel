@extends('layouts.app')

@section('title', 'Daftar Member — Kopi Rahasia')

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
                            <span class="kr-hero-pill mb-3" style="font-size: 0.72rem;">Gabung Komunitas</span>
                            <h2 class="h3 fw-bold mb-2 lh-sm">Daftar Member Baru</h2>
                            <p class="small mb-0" style="color: rgba(255,255,255,0.72);">Nikmati kemudahan pesan online, pembayaran QRIS Midtrans terverifikasi, dan simpan seluruh riwayat transaksi Anda.</p>
                        </div>
                    </div>
                    <div class="col-md-7 p-4 p-md-5 bg-white">
                        <h1 class="h3 fw-bold kr-text-espresso mb-1">Buat Akun Pelanggan</h1>
                        <p class="text-muted small mb-4">Registrasi publik hanya membuat akun pelanggan.</p>

                        <form method="POST" action="{{ route('register.store') }}" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label for="name" class="form-label fw-semibold small">Nama Lengkap</label>
                                <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Nama lengkap Anda" required autofocus>
                                @error('name')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold small">Email</label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama@email.com" required>
                                @error('email')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label fw-semibold small">Nomor HP / WhatsApp <span class="text-muted fw-normal">(opsional)</span></label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="08xxxxxxxxxx">
                                @error('phone')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-sm-6">
                                    <label for="password" class="form-label fw-semibold small">Password</label>
                                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Min. 8 karakter" required>
                                    @error('password')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="password_confirmation" class="form-label fw-semibold small">Konfirmasi Password</label>
                                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi password" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-espresso w-100 py-2 kr-magnetic" data-loading-text="Membuat akun...">
                                <i class="bi bi-person-plus me-1"></i>Daftar Sekarang
                            </button>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top small text-muted">
                            Sudah punya akun? <a href="{{ route('login') }}" class="kr-link-underline kr-text-accent ms-1">Masuk di sini</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
