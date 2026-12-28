@extends('layouts.admin')

@section('title', 'Detail Pesanan '.$order->order_number)
@section('page_title', 'Detail Pesanan: '.$order->order_number)

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-espresso">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Pesanan
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="kr-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <h2 class="h5 fw-bold kr-text-espresso mb-1">{{ $order->order_number }}</h2>
                        <div class="text-muted small">Pelanggan: <strong>{{ $order->user?->name }}</strong> ({{ $order->user?->email }})</div>
                        <div class="text-muted small">Waktu Pesan: {{ \App\Support\Format::dateTime($order->created_at) }}</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge rounded-pill {{ $order->order_status->badgeClass() }} px-3 py-2">{{ $order->order_status->label() }}</span>
                        <span class="badge rounded-pill {{ $order->payment_status->badgeClass() }} px-3 py-2">{{ $order->payment_status->label() }}</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table kr-table mb-0">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td class="fw-semibold">{{ $item->product_name }}</td>
                                    <td class="text-end">{{ \App\Support\Format::rupiah($item->product_price) }}</td>
                                    <td class="text-center">{{ $item->quantity }}</td>
                                    <td class="text-end fw-semibold">{{ \App\Support\Format::rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end fs-5 kr-text-accent">{{ \App\Support\Format::rupiah($order->total_price) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($order->notes)
                    <div class="mt-3 pt-3 border-top small"><strong>Catatan Pelanggan:</strong> {{ $order->notes }}</div>
                @endif
                @if($order->admin_notes)
                    <div class="mt-2 small text-muted"><strong>Catatan Admin:</strong> {{ $order->admin_notes }}</div>
                @endif
            </div>

            @if($order->paymentProofs->isNotEmpty())
                <div class="kr-card p-4">
                    <h3 class="h6 fw-bold kr-text-espresso text-uppercase mb-3">Riwayat Bukti Pembayaran Legacy ({{ $order->paymentProofs->count() }})</h3>
                    <div class="d-grid gap-3">
                        @foreach($order->paymentProofs as $proof)
                            <div class="border rounded-3 p-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                    <div>
                                        <span class="badge rounded-pill {{ $proof->status->badgeClass() }} me-1">{{ $proof->status->label() }}</span>
                                        <strong class="small">{{ $proof->original_name }}</strong>
                                        <span class="text-muted small">({{ $proof->human_size }})</span>
                                        <div class="text-muted small">Diunggah: {{ \App\Support\Format::dateTime($proof->created_at) }}</div>
                                        @if($proof->verified_at)
                                            <div class="text-muted small">Diverifikasi oleh {{ $proof->verifier?->name ?? '-' }} pada {{ \App\Support\Format::dateTime($proof->verified_at) }}</div>
                                        @endif
                                        @if($proof->admin_note)
                                            <div class="small mt-1">Catatan: {{ $proof->admin_note }}</div>
                                        @endif
                                    </div>
                                    <a href="{{ route('payment-proofs.file', $proof) }}" target="_blank" class="btn btn-sm btn-outline-espresso">
                                        <i class="bi bi-eye me-1"></i>Buka File
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="kr-card p-4 mb-3">
                <h3 class="h6 fw-bold kr-text-espresso text-uppercase mb-3">Status Pesanan</h3>
                @php($allowed = $order->order_status->allowedTransitions())
                @if(empty($allowed))
                    <div class="alert alert-light border small mb-0">
                        Pesanan sudah berstatus akhir (<strong>{{ $order->order_status->label() }}</strong>) dan tidak dapat diubah lagi.
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" data-confirm-title="Ubah Status Pesanan" data-confirm="Perbarui status pesanan {{ $order->order_number }}?">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="order_status" class="form-label small fw-semibold">Status Berikutnya</label>
                            <select id="order_status" name="order_status" class="form-select" required>
                                @foreach($allowed as $next)
                                    <option value="{{ $next->value }}">{{ $next->label() }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Transisi status dibatasi agar alur pesanan tetap konsisten.</div>
                        </div>
                        <div class="mb-3">
                            <label for="admin_notes" class="form-label small fw-semibold">Catatan Admin (Opsional)</label>
                            <textarea id="admin_notes" name="admin_notes" rows="2" class="form-control form-control-sm"></textarea>
                        </div>
                        <button type="submit" class="btn btn-espresso w-100">Perbarui Status</button>
                    </form>
                @endif
            </div>

            <div class="kr-card p-4">
                <h3 class="h6 fw-bold kr-text-espresso text-uppercase mb-3">Pembayaran</h3>
                <div class="small mb-2 d-flex justify-content-between">
                    <span class="text-muted">Metode</span>
                    <strong>{{ $order->payment_method->label() }}</strong>
                </div>
                <div class="small mb-2 d-flex justify-content-between">
                    <span class="text-muted">Status</span>
                    <span class="badge rounded-pill {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                </div>
                @if($order->paid_at)
                    <div class="small mb-2 d-flex justify-content-between">
                        <span class="text-muted">Lunas pada</span>
                        <span>{{ \App\Support\Format::dateTime($order->paid_at) }}</span>
                    </div>
                @endif

                @if($order->isMidtrans())
                    <hr>
                    <div class="small fw-bold kr-text-espresso text-uppercase mb-2" style="letter-spacing: 0.08em;">Detail Midtrans</div>
                    <div class="small mb-2 d-flex justify-content-between gap-2">
                        <span class="text-muted">Order ID</span>
                        <span class="font-monospace text-end">{{ $order->midtrans_order_id ?? '-' }}</span>
                    </div>
                    <div class="small mb-2 d-flex justify-content-between gap-2">
                        <span class="text-muted">Transaction ID</span>
                        <span class="font-monospace text-end">{{ $order->midtrans_transaction_id ?? '-' }}</span>
                    </div>
                    <div class="small mb-2 d-flex justify-content-between gap-2">
                        <span class="text-muted">Channel Bayar</span>
                        <strong>{{ $order->midtransPaymentTypeLabel() ?? '-' }}</strong>
                    </div>
                    <div class="small mb-2 d-flex justify-content-between gap-2">
                        <span class="text-muted">Status Midtrans</span>
                        <span class="text-uppercase fw-semibold">{{ $order->midtrans_transaction_status ?? 'pending' }}</span>
                    </div>
                    @if($order->midtrans_fraud_status)
                        <div class="small mb-2 d-flex justify-content-between gap-2">
                            <span class="text-muted">Fraud Status</span>
                            <span class="text-uppercase fw-semibold">{{ $order->midtrans_fraud_status }}</span>
                        </div>
                    @endif
                    @if($order->midtrans_notified_at)
                        <div class="small mb-3 d-flex justify-content-between gap-2">
                            <span class="text-muted">Update Terakhir</span>
                            <span>{{ \App\Support\Format::dateTime($order->midtrans_notified_at) }}</span>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('admin.orders.midtrans.refresh', $order) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-espresso btn-sm w-100">
                            <i class="bi bi-arrow-clockwise me-1"></i>Sinkronkan Status Midtrans
                        </button>
                    </form>
                @elseif($order->payment_method->isLegacy())
                    <hr>
                    <div class="alert alert-light border small mb-0">
                        <i class="bi bi-archive me-1"></i>Pesanan ini menggunakan QRIS manual lama yang telah dinonaktifkan. Status pembayaran tidak dapat diubah manual tanpa verifikasi gateway.
                    </div>
                @endif

                @if($order->payment_method === \App\Enums\PaymentMethod::Cashier && !$order->isPaid() && $order->order_status !== \App\Enums\OrderStatus::Cancelled)
                    <hr>
                    <form method="POST" action="{{ route('admin.orders.mark-paid', $order) }}" data-confirm-title="Konfirmasi Pembayaran Kasir" data-confirm="Tandai pesanan {{ $order->order_number }} sudah dibayar tunai/kasir?">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="admin_notes" class="form-control form-control-sm mb-2" placeholder="Catatan kasir (opsional)">
                        <button type="submit" class="btn btn-kr-success w-100">
                            <i class="bi bi-cash-coin me-1"></i>Tandai Lunas (Kasir)
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
