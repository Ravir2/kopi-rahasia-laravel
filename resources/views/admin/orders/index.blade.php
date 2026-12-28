@extends('layouts.admin')

@section('title', 'Kelola Pesanan')
@section('page_title', 'Kelola Pesanan')
@section('page_subtitle', 'Cari, filter, pantau pembayaran, dan perbarui status pesanan')

@section('content')
    <div class="kr-card p-3 p-md-4 mb-4">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Cari No. Order / Pelanggan</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="KR-2026... atau nama">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Status Pesanan</label>
                <select name="order_status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach(\App\Enums\OrderStatus::cases() as $st)
                        <option value="{{ $st->value }}" {{ $filters['order_status'] === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Status Bayar</label>
                <select name="payment_status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach(\App\Enums\PaymentStatus::cases() as $ps)
                        <option value="{{ $ps->value }}" {{ $filters['payment_status'] === $ps->value ? 'selected' : '' }}>{{ $ps->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Metode</label>
                <select name="payment_method" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach(\App\Enums\PaymentMethod::cases() as $pm)
                        <option value="{{ $pm->value }}" {{ $filters['payment_method'] === $pm->value ? 'selected' : '' }}>{{ $pm->shortLabel() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold mb-1">Dari</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold mb-1">Sampai</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-espresso flex-grow-1" title="Filter"><i class="bi bi-search"></i></button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <div class="kr-card overflow-hidden">
        @if($orders->isEmpty())
            <div class="kr-empty-state">
                <i class="bi bi-receipt d-block mb-2"></i>
                <p class="mb-0">Tidak ada pesanan yang sesuai dengan filter.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table kr-table mb-0 small">
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th>Metode</th>
                            <th>Total</th>
                            <th>Pembayaran</th>
                            <th>Status Pesanan</th>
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
                                <td>{{ \App\Support\Format::dateTime($order->created_at) }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $order->payment_method->shortLabel() }}</span>
                                    @if($order->isMidtrans() && $order->midtransPaymentTypeLabel())
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $order->midtransPaymentTypeLabel() }}</div>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ \App\Support\Format::rupiah($order->total_price) }}</td>
                                <td><span class="badge rounded-pill {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span></td>
                                <td><span class="badge rounded-pill {{ $order->order_status->badgeClass() }}">{{ $order->order_status->label() }}</span></td>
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
@endsection
