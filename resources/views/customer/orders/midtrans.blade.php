@extends('layouts.app')

@section('title', 'Pembayaran QRIS Midtrans '.$order->order_number.' — Kopi Rahasia')

@section('content')
<div class="kr-page-banner py-4 mb-4">
    <div class="kr-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="kr-hero-eyebrow mb-2">
                    {{ $isProduction ? 'QRIS Midtrans' : 'QRIS Midtrans • Mode Sandbox' }}
                </div>
                <h1 class="h2 fw-bold mb-1">Pesanan {{ $order->order_number }}</h1>
                <p class="mb-0 small" style="color: rgba(246,243,238,0.82);">
                    ID Transaksi Midtrans: <span class="font-monospace">{{ $order->midtrans_order_id ?? $order->order_number }}</span>
                </p>
            </div>
            <div class="text-md-end">
                <div class="small text-uppercase" style="color: rgba(246,243,238,0.72); letter-spacing: 0.1em;">Total Pembayaran</div>
                <div class="display-6 fw-bold kr-text-gold kr-num">{{ \App\Support\Format::rupiah($order->total_price) }}</div>
                <span class="badge rounded-pill {{ $order->payment_status->badgeClass() }} px-3 py-2 mt-1">
                    Status Bayar: {{ $order->payment_status->label() }}
                </span>
            </div>
        </div>
    </div>
</div>

<div class="kr-container pb-5">
    <div class="kr-step-strip mb-4">
        <span class="kr-step-item is-done"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>1. Keranjang</span>
        <span class="kr-step-item is-done"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>2. Checkout</span>
        <span class="kr-step-item is-active"><i class="bi bi-qr-code-scan" aria-hidden="true"></i>3. Pembayaran QRIS Midtrans</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="kr-card p-4 p-md-5">
                @if(!$isProduction)
                    <div class="alert alert-info rounded-4 small mb-4">
                        <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>
                        <strong>Mode Sandbox Aktif:</strong> Transaksi ini menggunakan Midtrans Sandbox (tidak ada dana sungguhan yang ditarik).
                    </div>
                @endif

                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h2 class="kr-serif h3 fw-semibold kr-text-espresso mb-1">Pembayaran melalui Midtrans</h2>
                        <p class="text-muted small mb-0">
                            Pilih <strong>QRIS</strong> pada halaman pembayaran Midtrans Snap dan bayar menggunakan aplikasi pembayaran yang mendukung QRIS. Status pesanan hanya berubah menjadi <strong>Lunas</strong> setelah terverifikasi oleh server Midtrans.
                        </p>
                    </div>
                </div>

                @if($order->midtransStatusMessage())
                    <div class="alert {{ $order->isPaid() ? 'alert-success' : ($order->payment_status === \App\Enums\PaymentStatus::Failed ? 'alert-danger' : 'alert-warning') }} rounded-4 small mb-4">
                        <i class="bi {{ $order->isPaid() ? 'bi-check-circle-fill' : ($order->payment_status === \App\Enums\PaymentStatus::Failed ? 'bi-x-circle-fill' : 'bi-hourglass-split') }} me-1" aria-hidden="true"></i>
                        {{ $order->midtransStatusMessage() }}
                    </div>
                @endif

                <div id="snapFeedback" class="alert alert-info rounded-4 small d-none mb-4" role="status"></div>

                @if($order->isPaid())
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('orders.show', $order) }}" class="btn btn-espresso">
                            <i class="bi bi-receipt" aria-hidden="true"></i>Lihat Detail Pesanan
                        </a>
                        <a href="{{ route('orders.index') }}" class="btn btn-outline-espresso">Riwayat Pesanan</a>
                    </div>
                @elseif($order->order_status === \App\Enums\OrderStatus::Cancelled)
                    <div class="alert alert-secondary rounded-4 small mb-0">
                        Pesanan ini telah dibatalkan dan tidak dapat dibayar lagi.
                    </div>
                @else
                    <div class="d-grid gap-3">
                        @if(filled($order->midtrans_snap_token) && ! $order->canRetryMidtrans())
                            <button type="button" id="payNowBtn" class="btn btn-accent btn-lg w-100">
                                <i class="bi bi-qr-code-scan me-1" aria-hidden="true"></i>
                                <span>Lanjutkan Pembayaran ({{ \App\Support\Format::rupiah($order->total_price) }})</span>
                            </button>

                            @php
                                $safeRedirectUrl = null;
                                if (filled($order->midtrans_redirect_url)) {
                                    $rScheme = strtolower((string) parse_url($order->midtrans_redirect_url, PHP_URL_SCHEME));
                                    $rHost = strtolower((string) parse_url($order->midtrans_redirect_url, PHP_URL_HOST));
                                    if ($rScheme === 'https' && in_array($rHost, ['app.sandbox.midtrans.com', 'app.midtrans.com'], true)) {
                                        $safeRedirectUrl = $order->midtrans_redirect_url;
                                    }
                                }
                            @endphp
                            @if($safeRedirectUrl)
                                <a href="{{ $safeRedirectUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-espresso w-100">
                                    <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>
                                    <span>Buka Halaman Pembayaran Midtrans</span>
                                </a>
                            @endif
                        @endif

                        @if($order->canRetryMidtrans() || blank($order->midtrans_snap_token))
                            <form method="POST" action="{{ route('orders.midtrans.snap', $order) }}">
                                @csrf
                                <button type="submit" class="btn btn-accent btn-lg w-100" data-loading-text="Membuat transaksi pembayaran baru...">
                                    <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>
                                    <span>{{ $order->canRetryMidtrans() ? 'Buat Transaksi Pembayaran Baru' : 'Muat Ulang Pembayaran' }}</span>
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('orders.midtrans.refresh', $order) }}" id="refreshStatusForm">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary w-100 rounded-pill" data-loading-text="Memeriksa status ke Midtrans...">
                                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Cek Status Pembayaran
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-5">
            <div class="kr-card p-4 mb-4">
                <h2 class="small fw-bold kr-text-espresso text-uppercase mb-3" style="letter-spacing: 0.1em;">Informasi Transaksi</h2>
                <dl class="row small mb-0 gy-2">
                    <dt class="col-5 text-muted">Nomor Pesanan</dt>
                    <dd class="col-7 text-end fw-semibold mb-0">{{ $order->order_number }}</dd>

                    <dt class="col-5 text-muted">Midtrans Order ID</dt>
                    <dd class="col-7 text-end font-monospace mb-0">{{ $order->midtrans_order_id ?? '-' }}</dd>

                    <dt class="col-5 text-muted">Transaction ID</dt>
                    <dd class="col-7 text-end font-monospace mb-0">{{ $order->midtrans_transaction_id ?? '-' }}</dd>

                    <dt class="col-5 text-muted">Channel Bayar</dt>
                    <dd class="col-7 text-end fw-semibold mb-0">{{ $order->midtransPaymentTypeLabel() ?? 'Pilih di Snap' }}</dd>

                    <dt class="col-5 text-muted">Status Midtrans</dt>
                    <dd class="col-7 text-end text-uppercase fw-semibold mb-0">{{ $order->midtrans_transaction_status ?? 'pending' }}</dd>

                    <dt class="col-5 text-muted">Status Pesanan</dt>
                    <dd class="col-7 text-end mb-0">
                        <span class="badge rounded-pill {{ $order->order_status->badgeClass() }}">{{ $order->order_status->label() }}</span>
                    </dd>
                </dl>
            </div>

            <div class="kr-card p-4">
                <h3 class="small fw-bold kr-text-espresso text-uppercase mb-3" style="letter-spacing: 0.1em;">Ringkasan Item</h3>
                <div class="d-grid gap-2 small">
                    @foreach($order->items as $item)
                        <div class="d-flex justify-content-between gap-2">
                            <span>{{ $item->product_name }} <span class="text-muted">x{{ $item->quantity }}</span></span>
                            <span class="fw-semibold kr-num">{{ \App\Support\Format::rupiah($item->subtotal) }}</span>
                        </div>
                    @endforeach
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Total</span>
                    <span class="fs-5 fw-bold kr-text-accent kr-num">{{ \App\Support\Format::rupiah($order->total_price) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if(filled($order->midtrans_snap_token) && $order->canPayWithMidtrans() && ! $order->canRetryMidtrans() && filled($clientKey))
    @push('scripts')
        <script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const payBtn = document.getElementById('payNowBtn');
                const feedback = document.getElementById('snapFeedback');
                const refreshForm = document.getElementById('refreshStatusForm');
                const snapToken = @json($order->midtrans_snap_token);

                const showMsg = (text, cls = 'alert-info') => {
                    if (!feedback) return;
                    feedback.className = 'alert rounded-4 small mb-4 ' + cls;
                    feedback.textContent = text;
                };

                const openSnap = () => {
                    if (!window.snap || typeof window.snap.pay !== 'function') {
                        showMsg('Script Midtrans Snap belum siap. Gunakan tombol "Buka Halaman Pembayaran Midtrans" di bawah.', 'alert-warning');
                        return;
                    }

                    window.snap.pay(snapToken, {
                        onSuccess: () => {
                            // Never trust browser callback as final paid status — ask backend to verify with Midtrans API.
                            showMsg('Instruksi pembayaran selesai dikirim. Memverifikasi status resmi ke server Midtrans...', 'alert-info');
                            if (refreshForm) {
                                setTimeout(() => refreshForm.submit(), 1200);
                            }
                        },
                        onPending: () => {
                            showMsg('Pembayaran Anda masih menunggu penyelesaian (pending). Anda dapat mengecek status kapan saja.', 'alert-warning');
                        },
                        onError: () => {
                            showMsg('Terjadi kendala saat memproses pembayaran di Midtrans Snap. Silakan coba kembali.', 'alert-danger');
                        },
                        onClose: () => {
                            showMsg('Jendela pembayaran ditutup. Jika Anda sudah menyelesaikan pembayaran, klik "Cek Status Pembayaran".', 'alert-warning');
                        },
                    });
                };

                payBtn?.addEventListener('click', openSnap);
            });
        </script>
    @endpush
@endif
