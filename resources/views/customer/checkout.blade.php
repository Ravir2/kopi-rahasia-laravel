@extends('layouts.app')

@section('title', 'Checkout — Kopi Rahasia')

@section('content')
<div class="kr-container py-4 py-md-5">
    <div class="kr-step-strip mb-4">
        <a href="{{ route('cart.index') }}" class="kr-step-item is-done text-decoration-none"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>1. Keranjang</a>
        <span class="kr-step-item is-active"><i class="bi bi-credit-card" aria-hidden="true"></i>2. Checkout</span>
        <span class="kr-step-item"><i class="bi bi-shield-check" aria-hidden="true"></i>3. Pembayaran</span>
    </div>

    <h1 class="kr-section-title h2 mb-1">Checkout Pesanan</h1>
    <p class="text-muted mb-4">Periksa kembali pesanan Anda dan pilih metode pembayaran paling nyaman. Total harga selalu dihitung ulang dari database.</p>

    <form method="POST" action="{{ route('checkout.store') }}">
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="kr-card p-4 p-md-4 mb-4">
                    <h2 class="small fw-bold kr-text-espresso text-uppercase mb-3" style="letter-spacing: 0.1em;">Metode Pembayaran</h2>

                    @if(!$midtransEnabled)
                        <div class="alert alert-warning rounded-4 small mb-3">
                            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                            Pembayaran QRIS Midtrans belum dikonfigurasi pada server saat ini. Silakan pilih metode <strong>Bayar di Kasir</strong>.
                        </div>
                    @endif

                    @php
                        $defaultMethod = old('payment_method');
                        if (! in_array($defaultMethod, ['midtrans', 'cashier'], true)) {
                            $defaultMethod = $midtransEnabled ? 'midtrans' : 'cashier';
                        }
                    @endphp

                    <div class="d-grid gap-3">
                        @if($midtransEnabled)
                            <label class="kr-radio-card d-flex align-items-start gap-3">
                                <input type="radio" name="payment_method" value="midtrans" id="methodMidtrans" class="form-check-input mt-1 flex-shrink-0" {{ $defaultMethod === 'midtrans' ? 'checked' : '' }} required>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="fw-bold kr-text-espresso"><i class="bi bi-qr-code-scan me-1 kr-text-accent" aria-hidden="true"></i>QRIS Midtrans</span>
                                        <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.7rem;">
                                            {{ $midtransIsProduction ? 'Otomatis • Terverifikasi' : 'Sandbox • Terverifikasi Midtrans' }}
                                        </span>
                                    </div>
                                    <div class="text-muted small">
                                        Pembayaran dilakukan melalui halaman pembayaran resmi Midtrans Snap. Pilih <strong>QRIS</strong> pada halaman Midtrans dan bayar menggunakan aplikasi yang mendukung QRIS. Status pesanan diperbarui otomatis setelah diverifikasi oleh server Midtrans.
                                    </div>
                                </div>
                            </label>
                        @endif

                        <label class="kr-radio-card d-flex align-items-start gap-3">
                            <input type="radio" name="payment_method" value="cashier" id="methodCashier" class="form-check-input mt-1 flex-shrink-0" {{ $defaultMethod === 'cashier' ? 'checked' : '' }} required>
                            <div>
                                <div class="fw-bold kr-text-espresso mb-1"><i class="bi bi-shop me-1 kr-text-accent" aria-hidden="true"></i>Bayar di Kasir</div>
                                <div class="text-muted small">Pesanan dicatat dengan status menunggu pembayaran. Silakan bayar langsung di kasir dengan menyebutkan nomor pesanan Anda.</div>
                            </div>
                        </label>
                    </div>

                    @if($midtransEnabled)
                        <div id="checkoutMidtransInfo" class="mt-3 p-3 rounded-4 small {{ $defaultMethod === 'midtrans' ? '' : 'd-none' }}" style="background: var(--kr-cream); border: 1px solid var(--kr-border);">
                            <i class="bi bi-shield-check me-1 kr-text-accent" aria-hidden="true"></i>
                            Setelah pesanan dibuat, klik <strong>Lanjutkan Pembayaran</strong> untuk membuka halaman pembayaran Midtrans dan memilih QRIS. Anda tidak perlu mengunggah bukti transfer.
                        </div>
                    @endif
                </div>

                <div class="kr-card p-4">
                    <label for="notes" class="form-label small fw-bold kr-text-espresso text-uppercase mb-2" style="letter-spacing: 0.1em;">Catatan Pesanan <span class="text-muted fw-normal text-capitalize">(opsional)</span></label>
                    <textarea id="notes" name="notes" rows="3" class="form-control" maxlength="500" placeholder="Contoh: Kurangi gula, es sedikit, dll.">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="kr-card p-4 position-sticky" style="top: 96px;">
                    <h2 class="small fw-bold kr-text-espresso text-uppercase mb-3" style="letter-spacing: 0.1em;">Ringkasan Produk</h2>
                    <div class="d-grid gap-3 mb-3">
                        @foreach($summary['items'] as $row)
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <img src="{{ $row['product']->image_url }}" alt="{{ $row['product']->name }}" class="rounded-3 border flex-shrink-0" style="width: 52px; height: 52px; object-fit: cover;">
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-truncate">{{ $row['product']->name }}</div>
                                        <div class="text-muted kr-num" style="font-size: 0.8rem;">{{ $row['quantity'] }} x {{ \App\Support\Format::rupiah($row['product']->price) }}</div>
                                    </div>
                                </div>
                                <span class="fw-semibold small text-nowrap kr-num">{{ \App\Support\Format::rupiah($row['subtotal']) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold">Total Pembayaran</span>
                        <span class="fs-4 fw-bold kr-text-accent kr-num">{{ \App\Support\Format::rupiah($summary['total']) }}</span>
                    </div>

                    <button type="submit" id="checkoutSubmitBtn" class="btn btn-espresso w-100 py-2 mb-2" data-loading-text="Membuat pesanan...">
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                        <span id="checkoutSubmitLabel">{{ $defaultMethod === 'midtrans' ? 'Lanjutkan Pembayaran' : 'Konfirmasi & Buat Pesanan' }}</span>
                    </button>
                    <a href="{{ route('cart.index') }}" class="btn btn-outline-secondary w-100 rounded-pill">Kembali ke Keranjang</a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const midtransRadio = document.getElementById('methodMidtrans');
    const cashierRadio = document.getElementById('methodCashier');
    const midtransInfo = document.getElementById('checkoutMidtransInfo');
    const submitLabel = document.getElementById('checkoutSubmitLabel');

    const syncPaymentUI = () => {
        const isMidtrans = Boolean(midtransRadio?.checked);
        midtransInfo?.classList.toggle('d-none', !isMidtrans);
        if (submitLabel) {
            submitLabel.textContent = isMidtrans ? 'Lanjutkan Pembayaran' : 'Konfirmasi & Buat Pesanan';
        }
    };

    midtransRadio?.addEventListener('change', syncPaymentUI);
    cashierRadio?.addEventListener('change', syncPaymentUI);
});
</script>
@endpush
