@extends('layouts.app')

@section('title', 'Menu — Kopi Rahasia')

@section('content')
@php($catalogAction = auth()->check() && auth()->user()->isCustomer() ? route('home') : route('catalog.index'))

<div class="kr-page-banner py-4 py-md-5 mb-4">
    <div class="kr-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="kr-hero-pill mb-2" style="font-size: 0.78rem;">Freshly Crafted Menu</span>
                <h1 class="display-6 fw-bold mb-1" style="letter-spacing: -0.025em;">Rekomendasi Menu Hari Ini</h1>
                <p class="mb-0" style="color: rgba(255,255,255,0.78);">Temukan kopi dan pastry favorit Anda, lalu pesan secara praktis.</p>
            </div>
            @if(auth()->check() && auth()->user()->isCustomer())
                <a href="{{ route('cart.index') }}" class="btn btn-accent kr-magnetic">
                    <i class="bi bi-bag"></i>Keranjang ({{ $sharedCartCount ?? 0 }})
                </a>
            @endif
        </div>
    </div>
</div>

<div class="kr-container pb-5">
    {{-- Quick Category Pills --}}
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ $catalogAction }}" class="btn btn-sm rounded-pill px-3 {{ $selectedCategory === '' && $sort !== 'featured' ? 'btn-espresso' : 'btn-light border text-dark fw-semibold' }}">
            Semua Menu
        </a>
        <a href="{{ $catalogAction }}?sort=featured" class="btn btn-sm rounded-pill px-3 {{ $selectedCategory === '' && $sort === 'featured' ? 'btn-espresso' : 'btn-light border text-dark fw-semibold' }}">
            <i class="bi bi-star-fill kr-text-gold me-1"></i>Signature
        </a>
        @foreach($categories as $key => $label)
            <a href="{{ $catalogAction }}?category={{ $key }}{{ $search !== '' ? '&q='.urlencode($search) : '' }}" class="btn btn-sm rounded-pill px-3 {{ $selectedCategory === $key ? 'btn-espresso' : 'btn-light border text-dark fw-semibold' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Filter & Search Bar (uniform height, single clean dropdown arrow) --}}
    <div class="kr-card p-3 p-md-4 mb-5">
        <form method="GET" action="{{ $catalogAction }}" class="row g-3 align-items-end">
            <div class="col-lg-5">
                <label for="q" class="form-label small fw-bold mb-1 kr-text-espresso">Cari Menu</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="Cari latte, cappuccino, cake...">
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="category" class="form-label small fw-bold mb-1 kr-text-espresso">Kategori</label>
                <select id="category" name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" {{ $selectedCategory === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="sort" class="form-label small fw-bold mb-1 kr-text-espresso">Urutkan</label>
                <select id="sort" name="sort" class="form-select">
                    <option value="featured" {{ $sort === 'featured' ? 'selected' : '' }}>Unggulan</option>
                    <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Termurah</option>
                    <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Termahal</option>
                    <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Nama A-Z</option>
                </select>
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-espresso flex-grow-1 py-0" style="height: 46px;">Filter</button>
                <a href="{{ $catalogAction }}" class="btn btn-outline-secondary rounded-pill d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 46px; height: 46px;" title="Reset Filter" aria-label="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>

    @if($products->isEmpty())
        <div class="kr-card kr-empty-state">
            <i class="bi bi-search d-block mb-2"></i>
            <h2 class="h4 fw-bold text-dark">Menu Tidak Ditemukan</h2>
            <p class="mb-4">Tidak ada produk yang cocok dengan pencarian atau filter yang dipilih.</p>
            <a href="{{ $catalogAction }}" class="btn btn-espresso">Tampilkan Semua Menu</a>
        </div>
    @else
        <div class="row g-4">
            @foreach($products as $product)
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3 kr-tone-{{ $loop->index % 3 }}" data-reveal data-reveal-delay="{{ ($loop->index % 4) * 55 }}">
                    <article class="kr-product-card kr-tilt {{ $product->is_featured ? 'kr-spotlight' : '' }}">
                        <a href="{{ route('products.show', $product) }}" class="kr-product-media">
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="kr-product-thumb" loading="lazy">
                            @if($product->is_featured)
                                <span class="kr-featured-badge"><i class="bi bi-star-fill"></i> Unggulan</span>
                            @endif
                        </a>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="kr-category-pill">{{ $product->category_label }}</span>
                            </div>
                            <h2 class="kr-product-title">
                                <a href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                            </h2>
                            <p class="text-muted small mb-3 flex-grow-1">{{ \Illuminate\Support\Str::limit($product->description, 72) }}</p>
                            <div class="mb-3">
                                <span class="kr-price-tag">{{ \App\Support\Format::rupiah($product->price) }}</span>
                            </div>
                            <div class="d-flex gap-2 pt-3 border-top" style="border-color: var(--kr-border) !important;">
                                <a href="{{ route('products.show', $product) }}" class="btn btn-outline-espresso btn-sm flex-grow-1">Detail</a>
                                @if(auth()->check() && auth()->user()->isCustomer())
                                    <form method="POST" action="{{ route('cart.store', $product) }}" class="flex-grow-1 d-grid">
                                        @csrf
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn btn-espresso btn-sm w-100" title="Tambah ke Keranjang">
                                            <i class="bi bi-bag-plus"></i> Tambah
                                        </button>
                                    </form>
                                @elseif(auth()->guest())
                                    <a href="{{ route('login') }}" class="btn btn-espresso btn-sm flex-grow-1" title="Login untuk memesan">
                                        <i class="bi bi-bag-plus"></i> Pesan
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="mt-5 d-flex justify-content-center">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
