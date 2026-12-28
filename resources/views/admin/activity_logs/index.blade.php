@extends('layouts.admin')

@section('title', 'Audit Log Aktivitas')
@section('page_title', 'Audit Log Aktivitas')
@section('page_subtitle', 'Jejak aktivitas pengguna dan perubahan data penting pada sistem')

@section('content')
    <div class="kr-card p-3 p-md-4 mb-4">
        <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Cari Deskripsi / Pengguna</label>
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari aktivitas...">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Jenis Aksi</label>
                <select name="action" class="form-select form-select-sm">
                    <option value="">Semua Aksi</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ $selectedAction === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-espresso flex-grow-1">Filter</button>
                <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="kr-card overflow-hidden">
        <div class="table-responsive">
            <table class="table kr-table mb-0 small">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aksi</th>
                        <th>Deskripsi</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ \App\Support\Format::dateTime($log->created_at) }}</td>
                            <td class="fw-semibold">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $log->action }}</span></td>
                            <td>{{ $log->description }}</td>
                            <td class="text-muted font-monospace">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada catatan aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top d-flex justify-content-center">
            {{ $logs->links() }}
        </div>
    </div>
@endsection
