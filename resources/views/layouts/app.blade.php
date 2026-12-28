<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $sharedShopName ?? 'Kopi Rahasia')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/bean.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/kopi-rahasia.css') }}?v={{ @filemtime(public_path('css/kopi-rahasia.css')) }}" rel="stylesheet">
    @vite(['resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <a href="#main-content" class="kr-skip-link">Lewati ke konten utama</a>
    @php
        $navCategories = config('kopi.categories', []);
        $catalogUrl = auth()->check() && auth()->user()->isCustomer() ? route('home') : route('catalog.index');
        $shopName = $sharedShopName ?? 'Kopi Rahasia';
        $footerSettings = $sharedSettings ?? [];
    @endphp

    <header class="kr-navbar @yield('navbar_class')">
        <div class="kr-container kr-navbar-inner">
            <a class="kr-brand" href="{{ auth()->check() && auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->check() ? route('home') : route('landing')) }}">
                <span class="kr-brand-mark">
                    <img src="{{ asset('assets/bean.png') }}" alt="Logo {{ $shopName }}" class="kr-brand-icon" width="24" height="24">
                </span>
                <span>{{ $shopName }}</span>
            </a>

            {{-- Desktop Navigation --}}
            <nav class="d-none d-lg-flex align-items-center gap-1" aria-label="Navigasi utama">
                <a class="kr-nav-link {{ request()->routeIs('landing') ? 'active' : '' }}" href="{{ route('landing') }}">Beranda</a>

                <div class="dropdown kr-hover-dropdown">
                    <a class="kr-nav-link dropdown-toggle {{ request()->routeIs('home') || request()->routeIs('catalog.*') || request()->routeIs('products.*') ? 'active' : '' }}" href="{{ $catalogUrl }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Menu
                    </a>
                    <ul class="dropdown-menu kr-dropdown-menu mt-2">
                        <li>
                            <a class="dropdown-item d-flex align-items-center justify-content-between" href="{{ $catalogUrl }}">
                                <span><i class="bi bi-grid me-2 kr-text-accent"></i>Semua Menu</span>
                                <i class="bi bi-arrow-right-short text-muted"></i>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ $catalogUrl }}?sort=featured">
                                <i class="bi bi-star-fill me-2 kr-text-gold"></i>Signature &amp; Unggulan
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        @foreach($navCategories as $catKey => $catLabel)
                            <li>
                                <a class="dropdown-item" href="{{ $catalogUrl }}?category={{ $catKey }}">
                                    <i class="bi {{ $catKey === 'pastry' ? 'bi-cake2' : ($catKey === 'non-coffee' ? 'bi-cup-straw' : 'bi-cup-hot') }} me-2 text-muted"></i>{{ $catLabel }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <a class="kr-nav-link" href="{{ request()->routeIs('landing') ? '#tentang' : route('landing').'#tentang' }}">Tentang</a>
                <a class="kr-nav-link" href="{{ request()->routeIs('landing') ? '#lokasi' : route('landing').'#lokasi' }}">Lokasi</a>

                @auth
                    @if(auth()->user()->isAdmin())
                        <a class="kr-nav-link" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i>Panel Admin</a>
                    @else
                        <a class="kr-nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">Pesanan</a>
                    @endif
                @endauth
            </nav>

            {{-- Desktop Actions --}}
            <div class="d-none d-lg-flex align-items-center gap-2">
                @guest
                    <a href="{{ route('login') }}" class="btn btn-glass-light btn-sm px-3">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-accent btn-sm px-4 kr-magnetic" data-magnetic="0.22">Daftar</a>
                @else
                    @if(auth()->user()->isCustomer())
                        <a href="{{ route('cart.index') }}" class="btn btn-glass-light btn-sm position-relative px-3" aria-label="Keranjang belanja, {{ $sharedCartCount ?? 0 }} item">
                            <i class="bi bi-bag" aria-hidden="true"></i>
                            <span>Keranjang</span>
                            @if(($sharedCartCount ?? 0) > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.7rem;" role="status" aria-atomic="true">
                                    {{ $sharedCartCount }}<span class="visually-hidden"> item di keranjang</span>
                                </span>
                            @endif
                        </a>
                    @endif

                    <div class="dropdown kr-hover-dropdown">
                        <button class="btn btn-light btn-sm dropdown-toggle rounded-pill d-flex align-items-center gap-2 px-3 fw-semibold" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle kr-text-espresso fs-6"></i>
                            <span>{{ \Illuminate\Support\Str::words(auth()->user()->name, 2, '') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end kr-dropdown-menu mt-2">
                            <li class="px-3 py-2 border-bottom mb-1">
                                <div class="fw-bold small kr-text-espresso">{{ auth()->user()->name }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.78rem; max-width: 210px;">{{ auth()->user()->email }}</div>
                            </li>
                            @if(auth()->user()->isAdmin())
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</a></li>
                            @else
                                <li><a class="dropdown-item" href="{{ route('orders.index') }}"><i class="bi bi-receipt me-2"></i>Riwayat Pesanan</a></li>
                                <li><a class="dropdown-item" href="{{ route('cart.index') }}"><i class="bi bi-bag me-2"></i>Keranjang ({{ $sharedCartCount ?? 0 }})</a></li>
                            @endif
                            <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person-gear me-2"></i>Profil &amp; Password</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}" data-confirm-title="Konfirmasi Logout" data-confirm="Apakah Anda yakin ingin keluar dari akun?">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endguest
            </div>

            {{-- Mobile Controls --}}
            <div class="d-flex align-items-center gap-2 d-lg-none">
                @if(auth()->check() && auth()->user()->isCustomer())
                    <a href="{{ route('cart.index') }}" class="btn btn-glass-light btn-sm position-relative px-3" aria-label="Keranjang belanja, {{ $sharedCartCount ?? 0 }} item">
                        <i class="bi bi-bag" aria-hidden="true"></i>
                        @if(($sharedCartCount ?? 0) > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.68rem;" role="status" aria-atomic="true">
                                {{ $sharedCartCount }}<span class="visually-hidden"> item di keranjang</span>
                            </span>
                        @endif
                    </a>
                @endif
                <button class="btn btn-glass-light btn-sm px-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#krMobileDrawer" aria-controls="krMobileDrawer" aria-label="Buka menu navigasi">
                    <i class="bi bi-list fs-5 lh-1"></i>
                </button>
            </div>
        </div>
    </header>

    {{-- Mobile Offcanvas Drawer --}}
    <div class="offcanvas offcanvas-end kr-mobile-drawer" tabindex="-1" id="krMobileDrawer" aria-labelledby="krMobileDrawerLabel" data-lenis-prevent>
        <div class="offcanvas-header border-bottom border-light border-opacity-10 p-4">
            <div class="d-flex align-items-center gap-2" id="krMobileDrawerLabel">
                <span class="kr-brand-mark">
                    <img src="{{ asset('assets/bean.png') }}" alt="Logo" class="kr-brand-icon" width="22" height="22">
                </span>
                <span class="fw-bold fs-5 text-white">{{ $shopName }}</span>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body p-3 d-flex flex-column justify-content-between">
            <div class="d-grid gap-1">
                <a class="kr-drawer-link {{ request()->routeIs('landing') ? 'active' : '' }}" href="{{ route('landing') }}">
                    <span><i class="bi bi-house me-2"></i>Beranda</span><i class="bi bi-chevron-right small opacity-50"></i>
                </a>
                <a class="kr-drawer-link {{ request()->routeIs('home') || request()->routeIs('catalog.*') ? 'active' : '' }}" href="{{ $catalogUrl }}">
                    <span><i class="bi bi-cup-hot me-2"></i>Semua Menu</span><i class="bi bi-chevron-right small opacity-50"></i>
                </a>
                <div class="px-3 pt-3 pb-1 text-uppercase small fw-bold" style="color: rgba(255,255,255,0.45); letter-spacing: 0.12em;">Kategori</div>
                @foreach($navCategories as $catKey => $catLabel)
                    <a class="kr-drawer-link py-2" style="font-size: 0.96rem;" href="{{ $catalogUrl }}?category={{ $catKey }}">
                        <span><i class="bi {{ $catKey === 'pastry' ? 'bi-cake2' : ($catKey === 'non-coffee' ? 'bi-cup-straw' : ($catKey === 'coffee' ? 'bi-cup-hot' : 'bi-grid')) }} me-2 opacity-75"></i>{{ $catLabel }}</span><i class="bi bi-arrow-up-right small opacity-50"></i>
                    </a>
                @endforeach
                <a class="kr-drawer-link py-2" style="font-size: 0.96rem;" href="{{ $catalogUrl }}?sort=featured">
                    <span><i class="bi bi-star-fill me-2 kr-text-gold"></i>Signature</span><i class="bi bi-arrow-up-right small opacity-50"></i>
                </a>
                <hr class="border-light border-opacity-10 my-2">
                <a class="kr-drawer-link" href="{{ request()->routeIs('landing') ? '#tentang' : route('landing').'#tentang' }}" data-bs-dismiss="offcanvas">
                    <span>Tentang Kami</span>
                </a>
                <a class="kr-drawer-link" href="{{ request()->routeIs('landing') ? '#lokasi' : route('landing').'#lokasi' }}" data-bs-dismiss="offcanvas">
                    <span>Lokasi &amp; Jam Buka</span>
                </a>
                @auth
                    <hr class="border-light border-opacity-10 my-2">
                    @if(auth()->user()->isAdmin())
                        <a class="kr-drawer-link" href="{{ route('admin.dashboard') }}"><span><i class="bi bi-speedometer2 me-2"></i>Panel Admin</span></a>
                    @else
                        <a class="kr-drawer-link" href="{{ route('orders.index') }}"><span><i class="bi bi-receipt me-2"></i>Riwayat Pesanan</span></a>
                    @endif
                    <a class="kr-drawer-link" href="{{ route('profile.show') }}"><span><i class="bi bi-person-gear me-2"></i>Profil Saya</span></a>
                @endauth
            </div>

            <div class="pt-3 border-top border-light border-opacity-10 d-grid gap-2">
                @guest
                    <a href="{{ route('login') }}" class="btn btn-glass-light w-100">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-accent w-100">Daftar Member</a>
                @else
                    <form method="POST" action="{{ route('logout') }}" data-confirm-title="Konfirmasi Logout" data-confirm="Apakah Anda yakin ingin keluar dari akun?">
                        @csrf
                        <button type="submit" class="btn btn-danger w-100 rounded-pill fw-bold">
                            <i class="bi bi-box-arrow-right me-1"></i>Keluar
                        </button>
                    </form>
                @endguest
            </div>
        </div>
    </div>

    <main id="main-content" tabindex="-1">
        @include('partials.toasts')
        @yield('content')
    </main>

    <footer class="kr-footer py-5 mt-5">
        <div class="kr-container">
            <div class="row g-4 pb-5 border-bottom border-light border-opacity-10">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="kr-brand-mark">
                            <img src="{{ asset('assets/bean.png') }}" alt="{{ $shopName }}" class="kr-brand-icon" width="24" height="24">
                        </span>
                        <span class="fw-bold fs-4 text-white">{{ $shopName }}</span>
                    </div>
                    <p class="mb-0" style="color: rgba(255,255,255,0.68); max-width: 360px;">
                        {{ $footerSettings['shop_description'] ?? 'Ruang kopi hangat untuk setiap cerita Anda. Pesan menu favorit secara online atau langsung di kasir.' }}
                    </p>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="text-white fw-bold mb-3 small text-uppercase" style="letter-spacing: 0.12em;">Eksplorasi</h6>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <li><a href="{{ route('landing') }}">Beranda</a></li>
                        <li><a href="{{ $catalogUrl }}">Semua Menu</a></li>
                        <li><a href="{{ $catalogUrl }}?sort=featured">Signature</a></li>
                        <li><a href="{{ route('landing') }}#tentang">Tentang</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="text-white fw-bold mb-3 small text-uppercase" style="letter-spacing: 0.12em;">Akun</h6>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        @guest
                            <li><a href="{{ route('login') }}">Masuk</a></li>
                            <li><a href="{{ route('register') }}">Daftar Member</a></li>
                        @else
                            <li><a href="{{ route('profile.show') }}">Profil</a></li>
                            @if(auth()->user()->isCustomer())
                                <li><a href="{{ route('orders.index') }}">Riwayat Pesanan</a></li>
                                <li><a href="{{ route('cart.index') }}">Keranjang</a></li>
                            @else
                                <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
                            @endif
                        @endguest
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h6 class="text-white fw-bold mb-3 small text-uppercase" style="letter-spacing: 0.12em;">Jam Buka &amp; Kontak</h6>
                    <div class="d-grid gap-2 small" style="color: rgba(255,255,255,0.72);">
                        <div><i class="bi bi-clock me-2 kr-text-gold"></i>{{ $footerSettings['opening_hours'] ?? '08:00 - 22:00 WIB' }}</div>
                        <div><i class="bi bi-geo-alt me-2 kr-text-gold"></i>{{ $footerSettings['shop_address'] ?? 'Silakan perbarui alamat outlet di Pengaturan Admin' }}</div>
                        <div><i class="bi bi-envelope me-2 kr-text-gold"></i>{{ $footerSettings['shop_email'] ?? 'hello@kopirahasia.test' }}</div>
                        @if(!empty($footerSettings['shop_phone']))
                            <div><i class="bi bi-telephone me-2 kr-text-gold"></i>{{ $footerSettings['shop_phone'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-4 small" style="color: rgba(255,255,255,0.52);">
                <div>&copy; {{ date('Y') }} {{ $shopName }}. All rights reserved.</div>
                <div>Laravel 12 &bull; MySQL &bull; Bootstrap 5</div>
            </div>
        </div>
    </footer>

    <button type="button" class="kr-back-to-top" id="krBackToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <svg viewBox="0 0 48 48" aria-hidden="true">
            <circle class="progress-track" cx="24" cy="24" r="20"></circle>
            <circle class="progress-fill" id="krScrollProgressRing" cx="24" cy="24" r="20"></circle>
        </svg>
        <i class="bi bi-arrow-up position-relative fs-5"></i>
    </button>

    @include('partials.confirm-modal')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
