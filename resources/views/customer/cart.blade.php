@extends('layouts.app')

@section('title', 'Keranjang Belanja — Kopi Rahasia')

@section('content')
<div class="kr-container py-4 py-md-5">
    <div class="kr-step-strip mb-4">
        <span class="kr-step-item is-active"><i class="bi bi-bag"></i>1. Keranjang</span>
        <span class="kr-step-item"><i class="bi bi-credit-card"></i>2. Checkout</span>
        <span class="kr-step-item"><i class="bi bi-shield-check"></i>3. Pembayaran</span>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h1 class="h2 fw-bold kr-text-espresso mb-1">Keranjang Belanja</h1>
            <p class="text-muted small mb-0">Harga selalu dihitung ulang dari database saat checkout untuk keamanan transaksi.</p>
        </div>
        @if($summary['items']->isNotEmpty())
            <form method="POST" action="{{ route('cart.clear') }}" data-confirm-title="Kosongkan Keranjang" data-confirm="Hapus seluruh produk dari keranjang belanja Anda?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                    <i class="bi bi-trash me-1"></i>Kosongkan Keranjang
                </button>
            </form>
        @endif
    </div>

    @if($summary['items']->isEmpty())
        <div class="kr-card kr-empty-state">
            <i class="bi bi-bag-x d-block mb-3"></i>
            <h2 class="h5 fw-bold text-dark">Keranjang Anda Masih Kosong</h2>
            <p class="mb-4">Yuk pilih kopi atau pastry favorit Anda dari daftar menu Kopi Rahasia.</p>
            <a href="{{ route('home') }}" class="btn btn-espresso px-4 kr-magnetic">
                <i class="bi bi-cup-hot me-2"></i>Mulai Belanja
            </a>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="d-grid gap-3">
                    @foreach($summary['items'] as $row)
                        @php($product = $row['product'])
                        <div class="kr-card p-3 p-md-4">
                            <div class="row g-3 align-items-center">
                                <div class="col-auto">
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded-4 border" style="width: 88px; height: 88px; object-fit: cover;">
                                </div>
                                <div class="col">
                                    <div class="mb-1"><span class="kr-category-pill">{{ $product->category_label }}</span></div>
                                    <h2 class="h6 fw-bold mb-1">
                                        <a href="{{ route('products.show', $product) }}" class="text-decoration-none text-dark">{{ $product->name }}</a>
                                    </h2>
                                    <div class="text-muted small mb-1">{{ \App\Support\Format::rupiah($product->price) }} / item</div>
                                    <div class="fw-bold kr-text-espresso small">Subtotal: {{ \App\Support\Format::rupiah($row['subtotal']) }}</div>
                                </div>
                                <div class="col-12 col-sm-auto d-flex align-items-center gap-2 justify-content-end">
                                    <form method="POST" action="{{ route('cart.update', $product) }}" class="d-flex align-items-center gap-1 bg-light rounded-pill p-1 border">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" name="quantity" value="{{ $row['quantity'] - 1 }}" class="btn btn-sm btn-white rounded-circle border-0" aria-label="Kurangi jumlah">
                                            <i class="bi bi-dash"></i>
                                        </button>
                                        <span class="px-2 fw-bold small">{{ $row['quantity'] }}</span>
                                        <button type="submit" name="quantity" value="{{ min(99, $row['quantity'] + 1) }}" class="btn btn-sm btn-white rounded-circle border-0" aria-label="Tambah jumlah">
                                            <i class="bi bi-plus"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('cart.destroy', $product->id) }}" data-confirm-title="Hapus Produk" data-confirm="Hapus {{ $product->name }} dari keranjang?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="Hapus" aria-label="Hapus {{ $product->name }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="col-lg-4">
                <div class="kr-card p-4 position-sticky" style="top: 94px;">
                    <h2 class="h5 fw-bold kr-text-espresso mb-3">Ringkasan Belanja</h2>
                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Total Item</span>
                        <span class="fw-semibold text-dark">{{ $summary['item_count'] }} item</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Subtotal</span>
                        <span class="fw-semibold text-dark">{{ \App\Support\Format::rupiah($summary['subtotal']) }}</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold">Total Pembayaran</span>
                        <span class="fs-4 fw-bold kr-text-accent">{{ \App\Support\Format::rupiah($summary['total']) }}</span>
                    </div>
                    <a href="{{ route('checkout.index') }}" class="btn btn-espresso w-100 py-2 mb-2">
                        Lanjut ke Checkout <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a href="{{ route('home') }}" class="btn btn-outline-espresso w-100 py-2">
                        Tambah Menu Lain
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
