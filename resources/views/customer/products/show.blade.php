@extends('layouts.app')

@section('title', $product->name.' — Kopi Rahasia')

@section('content')
<div class="kr-container py-4 py-md-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ auth()->check() && auth()->user()->isCustomer() ? route('home') : route('catalog.index') }}" class="kr-text-espresso text-decoration-none fw-semibold">Menu</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="kr-card overflow-hidden border-0 shadow mb-5" style="border-radius: 26px;" data-reveal>
        <div class="row g-0">
            <div class="col-md-6 bg-light position-relative overflow-hidden">
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-100 h-100" style="min-height: 320px; max-height: 500px; object-fit: cover;">
                @if($product->is_featured)
                    <span class="kr-featured-badge" style="top: 18px; left: 18px;"><i class="bi bi-star-fill"></i> Menu Unggulan</span>
                @endif
            </div>
            <div class="col-md-6 p-4 p-lg-5 d-flex flex-column justify-content-between bg-white">
                <div>
                    <span class="kr-category-pill mb-3">{{ $product->category_label }}</span>
                    <h1 class="display-6 fw-bold kr-text-espresso mb-2" style="letter-spacing: -0.025em;">{{ $product->name }}</h1>
                    <div class="fs-2 fw-bold kr-text-accent mb-4">{{ \App\Support\Format::rupiah($product->price) }}</div>

                    <h2 class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.1em;">Deskripsi Produk</h2>
                    <p class="text-secondary mb-4">{{ $product->description ?: 'Belum ada deskripsi untuk produk ini.' }}</p>

                    <div class="d-flex flex-wrap gap-3 small text-muted mb-4">
                        <span><i class="bi bi-qr-code-scan me-1 kr-text-accent"></i>Bisa QRIS Midtrans</span>
                        <span><i class="bi bi-shop me-1 kr-text-accent"></i>Bisa Bayar di Kasir</span>
                    </div>
                </div>

                @if(auth()->check() && auth()->user()->isCustomer())
                    <form method="POST" action="{{ route('cart.store', $product) }}" class="pt-4 border-top">
                        @csrf
                        <div class="row g-3 align-items-end">
                            <div class="col-sm-5">
                                <label for="qtyInput" class="form-label small fw-semibold mb-1">Jumlah</label>
                                <div class="input-group">
                                    <button type="button" class="btn btn-outline-secondary" data-qty-step="-1" data-qty-target="qtyInput" aria-label="Kurangi">-</button>
                                    <input type="number" id="qtyInput" name="quantity" value="1" min="1" max="99" class="form-control text-center fw-bold">
                                    <button type="button" class="btn btn-outline-secondary" data-qty-step="1" data-qty-target="qtyInput" aria-label="Tambah">+</button>
                                </div>
                            </div>
                            <div class="col-sm-7">
                                <button type="submit" class="btn btn-espresso w-100 py-2 kr-magnetic" data-loading-text="Menambahkan...">
                                    <i class="bi bi-bag-plus me-2"></i>Tambah ke Keranjang
                                </button>
                            </div>
                        </div>
                    </form>
                @elseif(auth()->guest())
                    <div class="pt-4 border-top">
                        <a href="{{ route('login') }}" class="btn btn-espresso w-100 py-2 kr-magnetic">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Masuk untuk Memesan Menu Ini
                        </a>
                    </div>
                @else
                    <div class="pt-4 border-top">
                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline-espresso w-100 py-2">
                            <i class="bi bi-pencil-square me-2"></i>Edit Produk Ini (Admin)
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($relatedProducts->isNotEmpty())
        <div class="d-flex justify-content-between align-items-end mb-3">
            <h2 class="h4 fw-bold kr-text-espresso mb-0">Menu Sejenis Lainnya</h2>
            <a href="{{ auth()->check() && auth()->user()->isCustomer() ? route('home') : route('catalog.index') }}" class="kr-link-underline small">Semua Menu <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-3 g-md-4">
            @foreach($relatedProducts as $rel)
                <div class="col-6 col-md-3" data-reveal data-reveal-delay="{{ $loop->index * 60 }}">
                    <article class="kr-product-card kr-tilt">
                        <a href="{{ route('products.show', $rel) }}" class="kr-product-media d-block">
                            <img src="{{ $rel->image_url }}" alt="{{ $rel->name }}" class="kr-product-thumb" loading="lazy">
                        </a>
                        <div class="p-3">
                            <h3 class="h6 fw-bold mb-2 text-truncate">{{ $rel->name }}</h3>
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="small fw-bold kr-text-espresso">{{ \App\Support\Format::rupiah($rel->price) }}</span>
                                <a href="{{ route('products.show', $rel) }}" class="btn btn-sm btn-outline-espresso">Lihat</a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
