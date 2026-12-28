<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') — {{ $sharedShopName ?? 'Kopi Rahasia' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/bean.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/kopi-rahasia.css') }}?v={{ @filemtime(public_path('css/kopi-rahasia.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="kr-is-admin">
    <a href="#main-content" class="kr-skip-link">Lewati ke konten utama</a>
    <div class="kr-sidebar-backdrop" id="krSidebarBackdrop"></div>

    <div class="kr-admin-wrapper">
        <aside class="kr-sidebar" id="krAdminSidebar">
            <div class="p-3 px-4 border-bottom border-light border-opacity-10 d-flex align-items-center gap-2">
                <span class="kr-brand-mark" style="width: 36px; height: 36px;">
                    <img src="{{ asset('assets/bean.png') }}" alt="Logo" class="kr-brand-icon" width="22" height="22">
                </span>
                <div>
                    <div class="fw-bold text-white lh-sm">{{ $sharedShopName ?? 'Kopi Rahasia' }}</div>
                    <div class="text-white-50" style="font-size: 0.72rem;">Panel Administrator</div>
                </div>
            </div>

            <nav class="nav flex-column py-2 flex-grow-1">
                <div class="kr-sidebar-section-label">Utama</div>
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                    <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}">
                    <i class="bi bi-cup-hot-fill"></i><span>Kelola Produk</span>
                </a>

                <div class="kr-sidebar-section-label">Transaksi</div>
                <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">
                    <i class="bi bi-receipt-cutoff"></i><span>Kelola Pesanan</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}">
                    <i class="bi bi-credit-card-2-front"></i>
                    <span class="flex-grow-1">Riwayat Pembayaran</span>
                    @if(($sharedPendingMidtransBadge ?? 0) > 0)
                        <span class="badge rounded-pill bg-warning text-dark">{{ $sharedPendingMidtransBadge }}</span>
                    @endif
                </a>
                <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">
                    <i class="bi bi-graph-up-arrow"></i><span>Laporan Penjualan</span>
                </a>

                <div class="kr-sidebar-section-label">Sistem</div>
                <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                    <i class="bi bi-people-fill"></i><span>Pengguna</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">
                    <i class="bi bi-gear-fill"></i><span>Pengaturan</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}" href="{{ route('admin.activity-logs.index') }}">
                    <i class="bi bi-clock-history"></i><span>Audit Log</span>
                </a>
            </nav>

            <div class="p-3 border-top border-light border-opacity-10 d-grid gap-2">
                <a href="{{ route('catalog.index') }}" class="btn btn-sm btn-outline-light rounded-pill">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Lihat Katalog Publik
                </a>
                <form method="POST" action="{{ route('logout') }}" data-confirm-title="Konfirmasi Logout" data-confirm="Apakah Anda yakin ingin keluar dari Panel Admin?">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-danger w-100 rounded-pill">
                        <i class="bi bi-box-arrow-right me-1"></i>Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="kr-admin-main">
            <header class="kr-admin-topbar d-flex align-items-center justify-content-between gap-3 sticky-top">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-espresso btn-sm d-lg-none px-2 py-1" type="button" id="krSidebarToggle" aria-label="Buka menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <div>
                        <h1 class="h5 fw-bold mb-0 kr-text-espresso">@yield('page_title', 'Dashboard')</h1>
                        @hasSection('page_subtitle')
                            <div class="text-muted small">@yield('page_subtitle')</div>
                        @endif
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.payments.index', ['status' => 'pending', 'payment_method' => 'midtrans']) }}" class="btn btn-light btn-sm border rounded-pill position-relative d-none d-md-inline-flex align-items-center gap-1 px-3" aria-label="Transaksi Midtrans menunggu pembayaran, {{ $sharedPendingMidtransBadge ?? 0 }} pending">
                        <i class="bi bi-bell kr-text-espresso" aria-hidden="true"></i>
                        @if(($sharedPendingMidtransBadge ?? 0) > 0)
                            <span class="badge rounded-pill bg-warning text-dark">{{ $sharedPendingMidtransBadge }}<span class="visually-hidden"> transaksi Midtrans pending</span></span>
                        @endif
                    </a>
                    <a href="{{ route('profile.show') }}" class="btn btn-light btn-sm border rounded-pill d-flex align-items-center gap-2 px-3">
                        <i class="bi bi-person-circle kr-text-espresso"></i>
                        <span class="d-none d-sm-inline fw-semibold">{{ \Illuminate\Support\Str::words(auth()->user()->name, 2, '') }}</span>
                    </a>
                </div>
            </header>

            <main id="main-content" tabindex="-1" class="p-3 p-md-4 flex-grow-1">
                @include('partials.toasts')
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.confirm-modal')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/kopi-rahasia.js') }}?v={{ @filemtime(public_path('js/kopi-rahasia.js')) }}"></script>
    @stack('scripts')
</body>
</html>
