@extends('layouts.app')

@section('title', 'Riwayat Pesanan — Kopi Rahasia')

@section('content')
<div class="kr-page-banner py-4 mb-4">
    <div class="kr-container d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Riwayat Pesanan</h1>
            <p class="mb-0 small" style="color: rgba(255,255,255,0.72);">Pantau status pembayaran dan persiapan seluruh pesanan Anda.</p>
        </div>
        <form method="GET" action="{{ route('orders.index') }}" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm bg-white" onchange="this.form.submit()" aria-label="Filter status pesanan">
                <option value="">Semua Status</option>
                @foreach(\App\Enums\OrderStatus::cases() as $st)
                    <option value="{{ $st->value }}" {{ $selectedStatus === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
                @endforeach
            </select>
        </form>
    </div>
</div>

<div class="kr-container pb-5">
    @if($orders->isEmpty())
        <div class="kr-card kr-empty-state">
            <i class="bi bi-receipt d-block mb-3"></i>
            <h2 class="h5 fw-bold text-dark">Belum Ada Pesanan</h2>
            <p class="mb-4">Pesanan yang Anda buat akan muncul di sini beserta status pembayarannya.</p>
            <a href="{{ route('home') }}" class="btn btn-espresso px-4 kr-magnetic">Pesan Sekarang</a>
        </div>
    @else
        <div class="d-grid gap-3">
            @foreach($orders as $order)
                <div class="kr-card p-3 p-md-4" data-reveal data-reveal-delay="{{ ($loop->index % 4) * 50 }}">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <div class="fw-bold fs-6 kr-text-espresso">{{ $order->order_number }}</div>
                            <div class="text-muted small"><i class="bi bi-calendar3 me-1"></i>{{ \App\Support\Format::dateTime($order->created_at) }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge rounded-pill {{ $order->order_status->badgeClass() }} px-3 py-2">{{ $order->order_status->label() }}</span>
                            <span class="badge rounded-pill {{ $order->payment_status->badgeClass() }} px-3 py-2">Bayar: {{ $order->payment_status->label() }}</span>
                            <span class="badge rounded-pill bg-light text-dark border px-3 py-2">{{ $order->payment_method->shortLabel() }}</span>
                        </div>
                    </div>

                    <div class="border-top border-bottom py-2 mb-3 small" style="border-color: var(--kr-border) !important;">
                        @foreach($order->items as $item)
                            <div class="d-flex justify-content-between py-1">
                                <span>{{ $item->product_name }} <span class="text-muted fw-semibold">x{{ $item->quantity }}</span></span>
                                <span class="fw-semibold">{{ \App\Support\Format::rupiah($item->subtotal) }}</span>
                            </div>
                        @endforeach
                    </div>

                    @if($order->isMidtrans() && ! $order->isPaid())
                        <div class="small mb-3 px-3 py-2 rounded-3 {{ $order->payment_status === \App\Enums\PaymentStatus::Failed ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis' }}">
                            <i class="bi {{ $order->payment_status === \App\Enums\PaymentStatus::Failed ? 'bi-exclamation-triangle-fill' : 'bi-hourglass-split' }} me-1"></i>
                            {{ $order->midtransStatusMessage() }}
                        </div>
                    @endif

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="text-muted small">Total:</span>
                            <span class="fs-5 fw-bold kr-text-accent ms-1 kr-num">{{ \App\Support\Format::rupiah($order->total_price) }}</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @if($order->canPayWithMidtrans())
                                <a href="{{ route('orders.payment', $order) }}" class="btn btn-accent btn-sm">
                                    <i class="bi bi-qr-code-scan me-1"></i>{{ $order->canRetryMidtrans() ? 'Buat Transaksi Baru' : 'Lanjutkan Pembayaran' }}
                                </a>
                            @endif
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-espresso btn-sm">Detail Pesanan</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 d-flex justify-content-center">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
