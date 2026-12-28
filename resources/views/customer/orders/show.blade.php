@extends('layouts.app')

@section('title', 'Detail Pesanan '.$order->order_number.' — Kopi Rahasia')

@section('content')
<div class="kr-container py-4 py-md-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('orders.index') }}" class="kr-text-espresso text-decoration-none fw-semibold">Riwayat Pesanan</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $order->order_number }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="kr-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        <h1 class="h4 fw-bold kr-text-espresso mb-1">{{ $order->order_number }}</h1>
                        <div class="text-muted small"><i class="bi bi-clock me-1"></i>Dibuat pada {{ \App\Support\Format::dateTime($order->created_at) }}</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge rounded-pill {{ $order->order_status->badgeClass() }} px-3 py-2">{{ $order->order_status->label() }}</span>
                        <span class="badge rounded-pill {{ $order->payment_status->badgeClass() }} px-3 py-2">{{ $order->payment_status->label() }}</span>
                    </div>
                </div>

                @if($order->admin_notes)
                    <div class="alert {{ $order->payment_status === \App\Enums\PaymentStatus::Failed ? 'alert-danger' : 'alert-info' }} rounded-4 small mb-4">
                        <div class="fw-bold mb-1"><i class="bi bi-chat-left-text me-1"></i>Catatan Admin:</div>
                        <div>{{ $order->admin_notes }}</div>
                    </div>
                @endif

                @if($order->isMidtrans() && $order->midtransStatusMessage())
                    <div class="alert {{ $order->isPaid() ? 'alert-success' : ($order->payment_status === \App\Enums\PaymentStatus::Failed ? 'alert-danger' : 'alert-warning') }} rounded-4 small mb-4">
                        <i class="bi {{ $order->isPaid() ? 'bi-check-circle-fill' : ($order->payment_status === \App\Enums\PaymentStatus::Failed ? 'bi-exclamation-triangle-fill' : 'bi-hourglass-split') }} me-1"></i>
                        {{ $order->midtransStatusMessage() }}
                    </div>
                @endif

                <h2 class="small fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.08em;">Daftar Item</h2>
                <div class="table-responsive">
                    <table class="table kr-table mb-0">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td class="fw-semibold">{{ $item->product_name }}</td>
                                    <td class="text-end text-nowrap">{{ \App\Support\Format::rupiah($item->product_price) }}</td>
                                    <td class="text-center">{{ $item->quantity }}</td>
                                    <td class="text-end fw-semibold text-nowrap">{{ \App\Support\Format::rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total Pembayaran</th>
                                <th class="text-end fs-5 kr-text-accent text-nowrap">{{ \App\Support\Format::rupiah($order->total_price) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($order->notes)
                    <div class="mt-3 pt-3 border-top small">
                        <span class="fw-semibold text-muted">Catatan Anda:</span> {{ $order->notes }}
                    </div>
                @endif
            </div>

            @if($order->paymentProofs->isNotEmpty())
                <div class="kr-card p-4">
                    <h2 class="small fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.08em;">Riwayat Bukti Pembayaran</h2>
                    <div class="d-grid gap-3">
                        @foreach($order->paymentProofs as $proof)
                            <div class="border rounded-4 p-3 d-flex flex-wrap justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="badge rounded-pill {{ $proof->status->badgeClass() }}">{{ $proof->status->label() }}</span>
                                        <span class="small fw-semibold">{{ $proof->original_name }}</span>
                                        <span class="text-muted small">({{ $proof->human_size }})</span>
                                    </div>
                                    <div class="text-muted small">Diunggah: {{ \App\Support\Format::dateTime($proof->created_at) }}</div>
                                    @if($proof->verified_at)
                                        <div class="text-muted small">Diverifikasi: {{ \App\Support\Format::dateTime($proof->verified_at) }}</div>
                                    @endif
                                    @if($proof->admin_note)
                                        <div class="small mt-1 {{ $proof->status === \App\Enums\PaymentProofStatus::Rejected ? 'text-danger' : 'text-secondary' }}">
                                            Catatan admin: {{ $proof->admin_note }}
                                        </div>
                                    @endif
                                </div>
                                <a href="{{ route('payment-proofs.file', $proof) }}" target="_blank" class="btn btn-sm btn-outline-espresso">
                                    <i class="bi bi-eye me-1"></i>Lihat Bukti
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="kr-card p-4 position-sticky" style="top: 94px;">
                <h2 class="small fw-bold kr-text-espresso text-uppercase mb-3" style="letter-spacing: 0.08em;">Ringkasan Pembayaran</h2>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Metode</span>
                    <span class="fw-semibold text-end">{{ $order->payment_method->label() }}</span>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Status Bayar</span>
                    <span class="fw-semibold">{{ $order->payment_status->label() }}</span>
                </div>
                @if($order->isMidtrans())
                    <div class="d-flex justify-content-between small mb-2 gap-2">
                        <span class="text-muted">Midtrans ID</span>
                        <span class="font-monospace text-end">{{ $order->midtrans_transaction_id ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Channel</span>
                        <span class="fw-semibold text-end">{{ $order->midtransPaymentTypeLabel() ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Status Midtrans</span>
                        <span class="text-uppercase fw-semibold">{{ $order->midtrans_transaction_status ?? 'pending' }}</span>
                    </div>
                @endif
                @if($order->paid_at)
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Waktu Lunas</span>
                        <span>{{ \App\Support\Format::dateTime($order->paid_at) }}</span>
                    </div>
                @endif
                <hr>

                <div class="d-grid gap-2">
                    @if($order->canPayWithMidtrans())
                        <a href="{{ route('orders.payment', $order) }}" class="btn btn-accent">
                            <i class="bi bi-qr-code-scan me-1"></i>{{ $order->canRetryMidtrans() ? 'Buat Transaksi Baru' : 'Lanjutkan Pembayaran' }}
                        </a>
                        <form method="POST" action="{{ route('orders.midtrans.refresh', $order) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary w-100 rounded-pill btn-sm">
                                <i class="bi bi-arrow-clockwise me-1"></i>Cek Status Pembayaran
                            </button>
                        </form>
                    @elseif($order->payment_method->isLegacy())
                        <div class="alert alert-light border small rounded-4 mb-0">
                            <i class="bi bi-archive me-1"></i>Pesanan ini menggunakan metode QRIS manual lama yang sudah tidak tersedia. Riwayat pesanan tetap tersimpan.
                        </div>
                    @elseif($order->payment_method === \App\Enums\PaymentMethod::Cashier && $order->payment_status === \App\Enums\PaymentStatus::Pending && $order->order_status !== \App\Enums\OrderStatus::Cancelled)
                        <div class="alert alert-warning small rounded-4 mb-0">
                            <i class="bi bi-shop me-1"></i>Silakan selesaikan pembayaran di kasir dengan menyebutkan nomor pesanan <strong>{{ $order->order_number }}</strong>.
                        </div>
                    @endif

                    @if($order->canCancelByCustomer())
                        <form method="POST" action="{{ route('orders.cancel', $order) }}" data-confirm-title="Batalkan Pesanan" data-confirm="Apakah Anda yakin ingin membatalkan pesanan {{ $order->order_number }}?">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger w-100 rounded-pill">
                                <i class="bi bi-x-circle me-1"></i>Batalkan Pesanan
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('orders.index') }}" class="btn btn-outline-espresso">Kembali ke Riwayat</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
