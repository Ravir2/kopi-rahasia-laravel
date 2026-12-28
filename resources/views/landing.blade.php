@extends('layouts.app')

@section('title', ($settings['shop_name'] ?? 'Kopi Rahasia').' — Premium Modern Coffee Shop')
@section('navbar_class', 'kr-navbar--overlay')

@section('content')
    @php
        $orderUrl = auth()->check() && auth()->user()->isCustomer() ? route('home') : route('catalog.index');
        $shopName = $settings['shop_name'] ?? 'Kopi Rahasia';
        $openHoursShort = trim(\Illuminate\Support\Str::before($settings['opening_hours'] ?? '08:00 - 22:00 WIB', 'WIB'));
        $openHoursCompact = str_replace(' - ', '–', $openHoursShort);
    @endphp

    {{-- 1. TWO-COLUMN EDITORIAL HERO (RH + BODRN inspired) --}}
    <section class="kr-hero">
        <div class="kr-container">
            <div class="kr-hero-grid">
                {{-- Left Column: Hero Content --}}
                <div class="kr-hero-content" data-reveal>
                    <span class="kr-hero-eyebrow mb-4">
                        <img src="{{ asset('assets/bean.png') }}" alt="" aria-hidden="true" width="15" height="15">
                        <span class="d-none d-sm-inline">Freshly Brewed &bull; Specialty Coffee</span>
                        <span class="d-sm-none">Specialty Coffee Corner</span>
                    </span>

                    <h1 class="kr-hero-title mb-4">
                        Fall in Love with <em>Coffee</em> in Blissful Delight.
                    </h1>

                    <p class="kr-hero-desc mb-4">
                        {{ $settings['shop_description'] ?? 'Welcome to our cozy coffee corner, where every cup is crafted with care for your blissful moment.' }}
                    </p>

                    <div class="kr-hero-actions">
                        <a href="{{ $orderUrl }}" class="btn btn-accent btn-lg kr-magnetic" data-magnetic="0.22">
                            <i class="bi bi-cup-hot"></i>
                            <span>Pesan Sekarang</span>
                        </a>
                        <a href="#unggulan" class="btn btn-kr-cream-outline btn-lg">
                            <span>Lihat Menu</span>
                            <i class="bi bi-arrow-down-short fs-5 lh-1"></i>
                        </a>
                    </div>

                    <div class="kr-hero-stats">
                        <div class="kr-hero-stat">
                            <div class="kr-hero-stat-value">{{ $totalActiveProducts }}+</div>
                            <div class="kr-hero-stat-label">Menu Aktif</div>
                        </div>
                        <div class="kr-hero-stat">
                            <div class="kr-hero-stat-value kr-text-gold">2 Metode</div>
                            <div class="kr-hero-stat-label">QRIS Midtrans &amp; Kasir</div>
                        </div>
                        <div class="kr-hero-stat">
                            <div class="kr-hero-stat-value">{{ $openHoursCompact }}</div>
                            <div class="kr-hero-stat-label">Jam Operasional</div>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Proportional Signature Choice Visual --}}
                @if($heroProduct)
                    <div class="kr-hero-visual" data-reveal="right" data-reveal-delay="100">
                        <div class="kr-signature-showcase kr-spotlight kr-spotlight--dark">
                            <a href="{{ route('products.show', $heroProduct) }}" class="kr-signature-media d-block">
                                <img src="{{ $heroProduct->image_url }}" alt="{{ $heroProduct->name }}">
                                <span class="kr-signature-badge">
                                    <i class="bi bi-star-fill me-1"></i>Signature Choice
                                </span>
                            </a>
                            <div class="kr-signature-body">
                                <div class="d-flex justify-content-between align-items-end gap-3">
                                    <div class="min-w-0">
                                        <div class="text-uppercase fw-bold small mb-1" style="color: rgba(230,198,135,0.8); letter-spacing: 0.1em; font-size: 0.7rem;">
                                            {{ $heroProduct->category_label }}
                                        </div>
                                        <h2 class="kr-signature-name text-truncate">{{ $heroProduct->name }}</h2>
                                        <div class="kr-signature-price">{{ \App\Support\Format::rupiah($heroProduct->price) }}</div>
                                    </div>
                                    <a href="{{ route('products.show', $heroProduct) }}" class="kr-signature-cta">
                                        <span>Explore</span>
                                        <i class="bi bi-arrow-up-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- 2. KATEGORI MENU --}}
    <section id="kategori" class="kr-section-pad">
        <div class="kr-container">
            <div class="row align-items-end g-3 mb-5" data-reveal>
                <div class="col-lg-8">
                    <span class="kr-eyebrow mb-2">Pilihan Kategori</span>
                    <h2 class="kr-section-title mb-0">Temukan Racikan <em>Favorit</em> Anda</h2>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ $orderUrl }}" class="kr-link-underline">
                        <span>Jelajahi semua menu</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            @php
                $showcaseCategories = [
                    [
                        'title' => 'Coffee',
                        'icon' => 'bi-cup-hot-fill',
                        'desc' => 'Espresso base, susu creamy, dan racikan klasik hangat maupun dingin.',
                        'count' => (int) ($categoryCounts['coffee'] ?? 0),
                        'url' => $orderUrl.'?category=coffee',
                    ],
                    [
                        'title' => 'Non-Coffee',
                        'icon' => 'bi-cup-straw',
                        'desc' => 'Pilihan minuman menyegarkan non-kafein untuk segala suasana.',
                        'count' => (int) ($categoryCounts['non-coffee'] ?? 0),
                        'url' => $orderUrl.'?category=non-coffee',
                    ],
                    [
                        'title' => 'Pastry & Cake',
                        'icon' => 'bi-cake2-fill',
                        'desc' => 'Potongan kue lembut pendamping serasi secangkir kopi Anda.',
                        'count' => (int) ($categoryCounts['pastry'] ?? 0),
                        'url' => $orderUrl.'?category=pastry',
                    ],
                    [
                        'title' => 'Signature',
                        'icon' => 'bi-stars',
                        'desc' => 'Koleksi menu unggulan paling direkomendasikan di '.$shopName.'.',
                        'count' => $featuredCount,
                        'url' => $orderUrl.'?sort=featured',
                    ],
                ];
            @endphp

            <div class="row g-3 g-md-4">
                @foreach($showcaseCategories as $cat)
                    <div class="col-6 col-lg-3" data-reveal data-reveal-delay="{{ $loop->index * 70 }}">
                        <a href="{{ $cat['url'] }}" class="kr-category-card kr-spotlight">
                            <div>
                                <div class="kr-category-icon">
                                    <i class="bi {{ $cat['icon'] }}"></i>
                                </div>
                                <h3 class="mb-2">{{ $cat['title'] }}</h3>
                                <p class="text-muted small mb-4 d-none d-sm-block">{{ $cat['desc'] }}</p>
                            </div>
                            <div class="d-flex align-items-center justify-content-between pt-3 border-top" style="border-color: var(--kr-border) !important;">
                                <span class="small fw-bold text-muted">{{ $cat['count'] }} menu</span>
                                <i class="bi bi-arrow-up-right fs-5 kr-text-accent"></i>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. MENU UNGGULAN (BARRIO gallery-inspired cards) --}}
    <section id="unggulan" class="kr-section-pad kr-bg-warm border-top border-bottom" style="border-color: var(--kr-border) !important;">
        <div class="kr-container">
            <div class="row align-items-end g-3 mb-5" data-reveal>
                <div class="col-lg-8">
                    <span class="kr-eyebrow mb-2">Menu Unggulan</span>
                    <h2 class="kr-section-title mb-0">Racikan Terbaik <em>{{ $shopName }}</em></h2>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ $orderUrl }}" class="btn btn-outline-espresso kr-magnetic">
                        Lihat Semua Menu <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="row g-4">
                @forelse($featuredProducts as $product)
                    <div class="col-12 col-sm-6 col-xl-4 kr-tone-{{ $loop->index % 3 }}" data-reveal data-reveal-delay="{{ ($loop->index % 3) * 80 }}">
                        <article class="kr-product-card kr-tilt kr-spotlight">
                            <a href="{{ route('products.show', $product) }}" class="kr-product-media">
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="kr-product-thumb" loading="lazy">
                                <span class="kr-featured-badge">
                                    <i class="bi bi-star-fill"></i> {{ $product->is_featured ? 'Best Seller' : $product->category_label }}
                                </span>
                            </a>
                            <div class="p-3 pt-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <span class="kr-category-pill">{{ $product->category_label }}</span>
                                    <span class="kr-price-tag">{{ \App\Support\Format::rupiah($product->price) }}</span>
                                </div>
                                <h3 class="kr-product-title">
                                    <a href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                                </h3>
                                <p class="text-muted small mb-4 flex-grow-1">{{ \Illuminate\Support\Str::limit($product->description, 95) }}</p>
                                <div class="d-flex gap-2 pt-3 border-top" style="border-color: var(--kr-border) !important;">
                                    <a href="{{ route('products.show', $product) }}" class="btn btn-outline-espresso btn-sm flex-grow-1">
                                        Detail
                                    </a>
                                    @if(auth()->check() && auth()->user()->isCustomer())
                                        <form method="POST" action="{{ route('cart.store', $product) }}" class="flex-grow-1 d-grid">
                                            @csrf
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-espresso btn-sm w-100">
                                                <i class="bi bi-bag-plus"></i> Keranjang
                                            </button>
                                        </form>
                                    @elseif(auth()->guest())
                                        <a href="{{ route('login') }}" class="btn btn-espresso btn-sm flex-grow-1">
                                            <i class="bi bi-bag-plus"></i> Pesan
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="kr-card kr-empty-state">
                            <i class="bi bi-cup-hot d-block mb-2"></i>
                            <p class="mb-0">Belum ada produk unggulan yang ditampilkan.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 3B. ALUR PEMESANAN 3 LANGKAH (UI UX Pro Max Funnel Pattern) --}}
    <section class="pt-5">
        <div class="kr-container" data-reveal>
            <div class="kr-funnel-strip kr-spotlight kr-spotlight--dark">
                <div class="row g-4 align-items-center">
                    <div class="col-md-4">
                        <div class="d-flex align-items-start gap-3">
                            <span class="kr-funnel-step-num" aria-hidden="true">01</span>
                            <div>
                                <h3 class="h6 fw-bold text-white mb-1">Pilih Menu Favorit</h3>
                                <p class="small mb-0" style="color: rgba(246,243,238,0.74);">Jelajahi kopi &amp; pastry, atur jumlah, lalu masukkan ke keranjang.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-start gap-3">
                            <span class="kr-funnel-step-num" aria-hidden="true">02</span>
                            <div>
                                <h3 class="h6 fw-bold text-white mb-1">Checkout Fleksibel</h3>
                                <p class="small mb-0" style="color: rgba(246,243,238,0.74);">Pilih QRIS Midtrans otomatis atau langsung bayar di kasir kedai.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-start gap-3">
                            <span class="kr-funnel-step-num" aria-hidden="true">03</span>
                            <div>
                                <h3 class="h6 fw-bold text-white mb-1">Pantau &amp; Nikmati</h3>
                                <p class="small mb-0" style="color: rgba(246,243,238,0.74);">Selesaikan QRIS di Midtrans, status terverifikasi otomatis hingga pesanan siap.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. BRAND STORY (AURA Roast editorial split) --}}
    <section id="tentang" class="kr-section-pad">
        <div class="kr-container">
            <div class="kr-story-surface" data-reveal>
                <div class="row g-0 align-items-stretch">
                    <div class="col-lg-5">
                        <div class="kr-story-media">
                            <img src="{{ asset('assets/bg.png') }}" alt="Suasana {{ $shopName }}" loading="lazy">
                        </div>
                    </div>
                    <div class="col-lg-7 p-4 p-md-5 d-flex flex-column justify-content-center">
                        <div class="p-lg-4">
                            <span class="kr-eyebrow mb-3">Tentang Kami</span>
                            <h2 class="kr-section-title mb-4">The art of a <em>slow ritual</em>, poured with intent.</h2>
                            <p class="kr-section-lead mb-3">
                                {{ $settings['shop_description'] ?? 'Welcome to our cozy coffee corner, where every cup is crafted with care for your blissful moment.' }}
                            </p>
                            <p class="text-muted mb-4">
                                Di {{ $shopName }}, kami memadukan racikan kopi yang konsisten dengan pengalaman pemesanan web yang sederhana—mulai dari memilih menu, pembayaran QRIS melalui Midtrans atau di kasir, hingga memantau status pesanan dari layar Anda.
                            </p>

                            <div class="row g-3 mb-4 pb-2">
                                <div class="col-sm-6">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="kr-stat-icon" style="width: 44px; height: 44px; background: var(--kr-accent-soft); color: var(--kr-accent);">
                                            <i class="bi bi-cup-hot"></i>
                                        </span>
                                        <div class="fw-bold small kr-text-espresso">Diseduh Segar Setiap Pesanan</div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="kr-stat-icon" style="width: 44px; height: 44px; background: var(--kr-gold-soft); color: #7c620f;">
                                            <i class="bi bi-shield-check"></i>
                                        </span>
                                        <div class="fw-bold small kr-text-espresso">Verifikasi Pembayaran Aman</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-4">
                                <a href="{{ $orderUrl }}" class="btn btn-espresso kr-magnetic">
                                    <i class="bi bi-cup-hot"></i>
                                    <span>Pesan Menu Favorit</span>
                                </a>
                                <a href="#lokasi" class="kr-link-underline">
                                    <span>Kunjungi Kedai</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. KEUNGGULAN KEDAI --}}
    <section class="kr-section-pad pt-0">
        <div class="kr-container">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;" data-reveal>
                <span class="kr-eyebrow mb-2">Mengapa {{ $shopName }}</span>
                <h2 class="kr-section-title mb-0">Pengalaman Ngopi yang Hangat, <em>Cepat</em>, dan Terpercaya</h2>
            </div>

            <div class="row g-4">
                <div class="col-md-4" data-reveal data-reveal-delay="0">
                    <div class="kr-advantage-card kr-spotlight">
                        <div class="kr-stat-icon mb-4" style="background: rgba(78,52,46,0.09); color: var(--kr-espresso);">
                            <img src="{{ asset('assets/bean.png') }}" alt="Bean" width="26" height="26">
                        </div>
                        <h3 class="h4 kr-serif fw-semibold kr-text-espresso mb-2">Racikan Berkualitas</h3>
                        <p class="text-muted mb-0">Espresso bold dan susu lembut disiapkan dengan takaran konsisten agar cita rasa selalu seimbang.</p>
                    </div>
                </div>
                <div class="col-md-4" data-reveal data-reveal-delay="90">
                    <div class="kr-advantage-card kr-spotlight">
                        <div class="kr-stat-icon mb-4" style="background: var(--kr-accent-soft); color: var(--kr-accent);">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>
                        <h3 class="h4 kr-serif fw-semibold kr-text-espresso mb-2">Pembayaran Fleksibel</h3>
                        <p class="text-muted mb-0">Pilih pembayaran QRIS melalui Midtrans dengan verifikasi otomatis, atau langsung bayar di kasir.</p>
                    </div>
                </div>
                <div class="col-md-4" data-reveal data-reveal-delay="180">
                    <div class="kr-advantage-card kr-spotlight">
                        <div class="kr-stat-icon mb-4" style="background: var(--kr-gold-soft); color: #7c620f;">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <h3 class="h4 kr-serif fw-semibold kr-text-espresso mb-2">Riwayat Transparan</h3>
                        <p class="text-muted mb-0">Pantau status konfirmasi, persiapan, hingga pesanan selesai langsung dari akun pelanggan Anda.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. PROMO / CTA BANNER --}}
    <section class="py-3 py-md-4">
        <div class="kr-container" data-reveal="zoom">
            <div class="kr-promo-banner kr-spotlight kr-spotlight--dark p-4 p-md-5">
                <div class="row align-items-center g-4 p-lg-3">
                    <div class="col-lg-8">
                        <span class="badge rounded-pill text-bg-warning text-dark mb-3 fw-bold px-3 py-2">Siap Menikmati Kopi Hari Ini?</span>
                        <h2 class="kr-section-title text-white mb-3">Pesan Sekarang, Tanpa Perlu <em>Antre Lama</em></h2>
                        <p class="mb-0 fs-5" style="color: rgba(255,255,255,0.82); max-width: 600px;">
                            Pilih kopi dan cake favorit Anda dari desktop maupun smartphone, lalu tentukan metode pembayaran terbaik.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="{{ $orderUrl }}" class="btn btn-light btn-lg rounded-pill fw-bold px-4 d-inline-flex align-items-center gap-2 kr-text-espresso kr-magnetic" data-magnetic="0.22">
                            <i class="bi bi-arrow-right-circle kr-text-accent"></i>
                            <span>Mulai Pesan</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 7. LOKASI, JAM BUKA & KONTAK --}}
    <section id="lokasi" class="kr-section-pad">
        <div class="kr-container">
            <div class="row align-items-end g-3 mb-5" data-reveal>
                <div class="col-lg-8">
                    <span class="kr-eyebrow mb-2">Kunjungi Kami</span>
                    <h2 class="kr-section-title mb-0">Lokasi, Jam Operasional &amp; Kontak</h2>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-4" data-reveal data-reveal-delay="0">
                    <div class="kr-advantage-card">
                        <div class="kr-stat-icon mb-3" style="background: rgba(78,52,46,0.09); color: var(--kr-espresso);">
                            <i class="bi bi-clock"></i>
                        </div>
                        <h3 class="h5 kr-serif fw-semibold kr-text-espresso mb-2">Jam Operasional</h3>
                        <p class="text-muted mb-0">{{ $settings['opening_hours'] ?? '08:00 - 22:00 WIB' }}</p>
                    </div>
                </div>
                <div class="col-md-4" data-reveal data-reveal-delay="90">
                    <div class="kr-advantage-card">
                        <div class="kr-stat-icon mb-3" style="background: var(--kr-accent-soft); color: var(--kr-accent);">
                            <i class="bi bi-geo-alt"></i>
                        </div>
                        <h3 class="h5 kr-serif fw-semibold kr-text-espresso mb-2">Alamat Outlet</h3>
                        <p class="text-muted mb-0">{{ $settings['shop_address'] ?? 'Silakan perbarui alamat outlet melalui Pengaturan Admin' }}</p>
                    </div>
                </div>
                <div class="col-md-4" data-reveal data-reveal-delay="180">
                    <div class="kr-advantage-card">
                        <div class="kr-stat-icon mb-3" style="background: var(--kr-gold-soft); color: #7c620f;">
                            <i class="bi bi-chat-dots"></i>
                        </div>
                        <h3 class="h5 kr-serif fw-semibold kr-text-espresso mb-2">Kontak</h3>
                        <p class="text-muted mb-1"><i class="bi bi-envelope me-2"></i>{{ $settings['shop_email'] ?? 'hello@kopirahasia.test' }}</p>
                        @if(!empty($settings['shop_phone']))
                            <p class="text-muted mb-1"><i class="bi bi-telephone me-2"></i>{{ $settings['shop_phone'] }}</p>
                        @endif
                        @if(!empty($settings['shop_instagram']))
                            <p class="text-muted mb-0"><i class="bi bi-instagram me-2"></i>{{ $settings['shop_instagram'] }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
