@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.app')

@section('title', 'Profil Saya — Kopi Rahasia')
@section('page_title', 'Profil Saya')
@section('page_subtitle', 'Kelola informasi akun dan keamanan password Anda')

@section('content')
@if(!auth()->user()->isAdmin())
    <div class="kr-page-banner py-4 mb-4">
        <div class="kr-container">
            <h1 class="h3 fw-bold mb-1">Profil Saya</h1>
            <p class="mb-0 small" style="color: rgba(255,255,255,0.72);">Kelola informasi akun dan keamanan password Anda.</p>
        </div>
    </div>
@endif

<div class="{{ auth()->user()->isAdmin() ? '' : 'kr-container pb-5' }}">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="kr-card p-4 h-100">
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom" style="border-color: var(--kr-border) !important;">
                    <div class="kr-stat-icon" style="background: rgba(78,52,46,0.1); color: var(--kr-espresso);">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <div>
                        <h2 class="h6 fw-bold kr-text-espresso mb-0">Informasi Akun</h2>
                        <div class="text-muted small">Role: <strong>{{ $user->role->label() }}</strong></div>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" value="{{ $user->email }}" class="form-control bg-light" disabled>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="phone" class="form-label small fw-semibold">Nomor HP / WhatsApp</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" placeholder="08xxxxxxxxxx">
                        @error('phone')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-espresso" data-loading-text="Menyimpan...">
                        <i class="bi bi-save me-1"></i>Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="kr-card p-4 h-100">
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom" style="border-color: var(--kr-border) !important;">
                    <div class="kr-stat-icon" style="background: rgba(198,124,78,0.14); color: var(--kr-accent);">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <div>
                        <h2 class="h6 fw-bold kr-text-espresso mb-0">Ubah Password</h2>
                        <div class="text-muted small">Gunakan minimal 8 karakter yang sulit ditebak</div>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label small fw-semibold">Password Saat Ini</label>
                        <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                        @error('current_password')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Password Baru</label>
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required>
                        @error('password')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-accent" data-loading-text="Memperbarui...">
                        <i class="bi bi-shield-lock me-1"></i>Perbarui Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
