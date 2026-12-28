@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')
@section('page_subtitle', 'Kelola akun pelanggan dan administrator')

@section('content')
    <div class="kr-card p-3 p-md-4 mb-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Cari Nama / Email</label>
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari pengguna...">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Role</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="">Semua Role</option>
                    @foreach(\App\Enums\UserRole::cases() as $r)
                        <option value="{{ $r->value }}" {{ $selectedRole === $r->value ? 'selected' : '' }}>{{ $r->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-espresso flex-grow-1">Filter</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="kr-card overflow-hidden">
        <div class="table-responsive">
            <table class="table kr-table mb-0 small">
                <thead>
                    <tr>
                        <th>Nama &amp; Email</th>
                        <th>Role</th>
                        <th>Total Order</th>
                        <th>Status</th>
                        <th>Terdaftar</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $user->name }}</div>
                                <div class="text-muted">{{ $user->email }}</div>
                                @if($user->legacy_firebase_uid)
                                    <span class="badge bg-info-subtle text-info-emphasis border" style="font-size: 0.68rem;">Migrasi Firebase</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.users.role', $user) }}" class="d-inline-flex gap-1" data-confirm-title="Ubah Role Pengguna" data-confirm="Ubah role akun {{ $user->email }}?">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="form-select form-select-sm" style="width: auto;" {{ $user->id === auth()->id() ? 'disabled' : '' }}>
                                        @foreach(\App\Enums\UserRole::cases() as $r)
                                            <option value="{{ $r->value }}" {{ $user->role === $r ? 'selected' : '' }}>{{ $r->label() }}</option>
                                        @endforeach
                                    </select>
                                    @if($user->id !== auth()->id())
                                        <button type="submit" class="btn btn-sm btn-outline-espresso">Simpan</button>
                                    @endif
                                </form>
                            </td>
                            <td>{{ $user->orders_count }}</td>
                            <td>
                                <span class="badge rounded-pill {{ $user->is_active ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>{{ \App\Support\Format::date($user->created_at) }}</td>
                            <td class="text-end">
                                @if($user->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}" data-confirm-title="Ubah Status Akun" data-confirm="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->email }}?">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada pengguna ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top d-flex justify-content-center">
            {{ $users->links() }}
        </div>
    </div>
@endsection
