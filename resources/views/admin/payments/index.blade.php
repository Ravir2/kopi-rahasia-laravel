@extends('layouts.admin')

@section('title', 'Riwayat Pembayaran')
@section('page_title', 'Riwayat Pembayaran')
@section('page_subtitle', 'Pantau riwayat transaksi QRIS Midtrans dan pembayaran kasir (read-only; status Midtrans diverifikasi otomatis via webhook/API)')

@section('content')
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.payments.index', ['status' => 'all', 'payment_method' => $selectedMethod, 'q' => $search]) }}" class="btn btn-sm {{ $selectedStatus === 'all' ? 'btn-espresso' : 'btn-outline-espresso' }}">
            Semua <span class="badge bg-secondary ms-1">{{ $counts['all'] }}</span>
        </a>
        <a href="{{ route('admin.payments.index', ['status' => 'paid', 'payment_method' => $selectedMethod, 'q' => $search]) }}" class="btn btn-sm {{ $selectedStatus === 'paid' ? 'btn-espresso' : 'btn-outline-espresso' }}">
            Lunas <span class="badge bg-success ms-1">{{ $counts['paid'] }}</span>
        </a>
        <a href="{{ route('admin.payments.index', ['status' => 'pending', 'payment_method' => $selectedMethod, 'q' => $search]) }}" class="btn btn-sm {{ $selectedStatus === 'pending' ? 'btn-espresso' : 'btn-outline-espresso' }}">
            Menunggu <span class="badge bg-warning text-dark ms-1">{{ $counts['pending'] }}</span>
        </a>
        <a href="{{ route('admin.payments.index', ['status' => 'failed', 'payment_method' => $selectedMethod, 'q' => $search]) }}" class="btn btn-sm {{ $selectedStatus === 'failed' ? 'btn-espresso' : 'btn-outline-espresso' }}">
            Gagal / Kedaluwarsa <span class="badge bg-danger ms-1">{{ $counts['failed'] }}</span>
        </a>
    </div>

    <div class="kr-card p-3 p-md-4 mb-4">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ $selectedStatus }}">
            <div class="col-md-6">
                <label class="form-label small fw-semibold mb-1">Cari No. Order / Transaction ID / Pelanggan</label>
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="KR-2026..., ID transaksi Midtrans, atau nama pelanggan">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Metode Pembayaran</label>
                <select name="payment_method" class="form-select form-select-sm">
                    <option value="">Semua Metode</option>
                    @foreach(\App\Enums\PaymentMethod::cases() as $pm)
                        <option value="{{ $pm->value }}" {{ $selectedMethod === $pm->value ? 'selected' : '' }}>{{ $pm->shortLabel() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-espresso flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <div class="kr-card overflow-hidden">
        @if($orders->isEmpty())
            <div class="kr-empty-state">
                <i class="bi bi-credit-card-2-front d-block mb-2"></i>
                <h2 class="h6 fw-bold text-dark">Tidak Ada Data Pembayaran</h2>
                <p class="small mb-0">Belum ada transaksi yang sesuai dengan filter.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table kr-table mb-0 small">
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Metode &amp; Channel</th>
                            <th>ID Transaksi Midtrans</th>
                            <th>Total</th>
                            <th>Status Bayar</th>
                            <th>Waktu Lunas</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr>
                                <td class="fw-bold">{{ $order->order_number }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $order->user?->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">{{ $order->user?->email }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $order->payment_method->shortLabel() }}</span>
                                    @if($order->isMidtrans() && $order->midtransPaymentTypeLabel())
                                        <div class="text-muted mt-1" style="font-size: 0.74rem;">{{ $order->midtransPaymentTypeLabel() }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($order->isMidtrans())
                                        <div class="font-monospace" style="font-size: 0.76rem;">{{ $order->midtrans_transaction_id ?? '-' }}</div>
                                        @if($order->midtrans_order_id)
                                            <div class="text-muted font-monospace" style="font-size: 0.72rem;">Order: {{ $order->midtrans_order_id }}</div>
                                        @endif
                                        <div class="text-uppercase text-muted" style="font-size: 0.7rem;">{{ $order->midtrans_transaction_status ?? 'pending' }}</div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="fw-semibold text-nowrap">{{ \App\Support\Format::rupiah($order->total_price) }}</td>
                                <td>
                                    <span class="badge rounded-pill {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                                </td>
                                <td class="text-nowrap">{{ $order->paid_at ? \App\Support\Format::dateTime($order->paid_at) : '-' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-espresso">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

    @if($legacyProofs->isNotEmpty())
        <div class="kr-card overflow-hidden mt-4">
            <div class="p-3 px-4 border-bottom" style="border-color: var(--kr-border) !important;">
                <h2 class="h6 fw-bold kr-text-espresso mb-0">Arsip Bukti Pembayaran QRIS Manual (Read-Only)</h2>
                <div class="text-muted small">Data historis lama dipertahankan sebagai arsip dan tidak menerima verifikasi manual baru.</div>
            </div>
            <div class="table-responsive">
                <table class="table kr-table mb-0 small">
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Pelanggan</th>
                            <th>File</th>
                            <th>Status Arsip</th>
                            <th>Tanggal</th>
                            <th class="text-end">Lihat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($legacyProofs as $proof)
                            <tr>
                                <td class="fw-semibold">{{ $proof->order?->order_number ?? '-' }}</td>
                                <td>{{ $proof->order?->user?->name ?? '-' }}</td>
                                <td>{{ $proof->original_name }} <span class="text-muted">({{ $proof->human_size }})</span></td>
                                <td><span class="badge rounded-pill {{ $proof->status->badgeClass() }}">{{ $proof->status->label() }}</span></td>
                                <td>{{ \App\Support\Format::dateTime($proof->created_at) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('payment-proofs.file', $proof) }}" target="_blank" class="btn btn-sm btn-outline-espresso">
                                        <i class="bi bi-eye me-1"></i>Buka
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
