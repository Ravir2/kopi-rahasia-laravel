@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard Admin')
@section('page_subtitle', 'Ringkasan performa penjualan dan operasional Kopi Rahasia')

@section('content')
    <div class="row g-3 g-md-4 mb-4">
        <div class="col-6 col-xl-3">
            <div class="kr-kpi-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small mb-1">Total Produk</div>
                        <div class="h3 fw-bold mb-0 kr-text-espresso">{{ $stats['total_products'] }}</div>
                        <div class="text-muted" style="font-size: 0.78rem;">{{ $stats['active_products'] }} aktif</div>
                    </div>
                    <div class="kr-stat-icon" style="background: rgba(78,52,46,0.1); color: #4E342E;">
                        <i class="bi bi-cup-hot-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kr-kpi-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small mb-1">Total Pesanan</div>
                        <div class="h3 fw-bold mb-0 kr-text-espresso">{{ $stats['total_orders'] }}</div>
                        <div class="text-muted" style="font-size: 0.78rem;">Seluruh transaksi</div>
                    </div>
                    <div class="kr-stat-icon" style="background: rgba(198,124,78,0.14); color: #C67C4E;">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kr-kpi-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small mb-1">Total Pelanggan</div>
                        <div class="h3 fw-bold mb-0 kr-text-espresso">{{ $stats['total_customers'] }}</div>
                        <div class="text-muted" style="font-size: 0.78rem;">Member terdaftar</div>
                    </div>
                    <div class="kr-stat-icon" style="background: rgba(212,175,55,0.18); color: #7c620f;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kr-kpi-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small mb-1">Pendapatan Terverifikasi</div>
                        <div class="h4 fw-bold mb-0 text-success">{{ \App\Support\Format::rupiah($stats['verified_revenue']) }}</div>
                        <div class="text-muted" style="font-size: 0.78rem;">{{ $stats['pending_midtrans'] }} Midtrans pending</div>
                    </div>
                    <div class="kr-stat-icon" style="background: rgba(46,125,50,0.12); color: #2E7D32;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="kr-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold kr-text-espresso mb-0">Penjualan Harian (7 Hari Terakhir)</h2>
                    <span class="badge bg-light text-dark border small">Lunas</span>
                </div>
                <div style="height: 250px;">
                    <canvas id="dailySalesChart" role="img" aria-label="Grafik garis pendapatan harian 7 hari terakhir"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="kr-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold kr-text-espresso mb-0">Penjualan Bulanan (6 Bulan Terakhir)</h2>
                    <span class="badge bg-light text-dark border small">Lunas</span>
                </div>
                <div style="height: 250px;">
                    <canvas id="monthlySalesChart" role="img" aria-label="Grafik batang pendapatan bulanan 6 bulan terakhir"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Accessible tabular fallback for Chart.js graphs (UI UX Pro Max charts guideline) --}}
    <details class="kr-card mb-4 px-4 py-3">
        <summary class="fw-semibold small kr-text-espresso">
            <i class="bi bi-table me-2" aria-hidden="true"></i>Lihat Tabel Ringkasan Data Grafik (Aksesibilitas)
        </summary>
        <div class="row g-4 mt-2">
            <div class="col-md-6">
                <div class="table-responsive">
                    <table class="table kr-table table-sm mb-0 small">
                        <thead><tr><th>Tanggal (7 Hari)</th><th class="text-end">Pendapatan</th></tr></thead>
                        <tbody>
                            @foreach($charts['daily_labels'] as $i => $lbl)
                                <tr><td>{{ $lbl }}</td><td class="text-end kr-num">{{ \App\Support\Format::rupiah($charts['daily_values'][$i] ?? 0) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="table-responsive">
                    <table class="table kr-table table-sm mb-0 small">
                        <thead><tr><th>Bulan (6 Bulan)</th><th class="text-end">Pendapatan</th></tr></thead>
                        <tbody>
                            @foreach($charts['monthly_labels'] as $i => $lbl)
                                <tr><td>{{ $lbl }}</td><td class="text-end kr-num">{{ \App\Support\Format::rupiah($charts['monthly_values'][$i] ?? 0) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </details>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="kr-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--kr-border) !important;">
                    <h2 class="h6 fw-bold kr-text-espresso mb-0">Pesanan Terbaru</h2>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-espresso">Lihat Semua</a>
                </div>
                @if($recentOrders->isEmpty())
                    <div class="kr-empty-state">
                        <i class="bi bi-inbox d-block mb-2"></i>
                        <p class="mb-0 small">Belum ada pesanan masuk.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table kr-table mb-0 small">
                            <thead>
                                <tr>
                                    <th>No. Pesanan</th>
                                    <th>Pelanggan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentOrders as $order)
                                    <tr>
                                        <td class="fw-semibold">{{ $order->order_number }}</td>
                                        <td>{{ $order->user?->name ?? '-' }}</td>
                                        <td class="fw-semibold">{{ \App\Support\Format::rupiah($order->total_price) }}</td>
                                        <td>
                                            <span class="badge rounded-pill {{ $order->order_status->badgeClass() }}">{{ $order->order_status->label() }}</span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-espresso">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-5">
            <div class="kr-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--kr-border) !important;">
                    <h2 class="h6 fw-bold kr-text-espresso mb-0">Menunggu Pembayaran Midtrans</h2>
                    <a href="{{ route('admin.payments.index', ['status' => 'pending', 'payment_method' => 'midtrans']) }}" class="btn btn-sm btn-accent">Riwayat</a>
                </div>
                @if($pendingMidtransOrders->isEmpty())
                    <div class="kr-empty-state">
                        <i class="bi bi-shield-check d-block mb-2"></i>
                        <p class="mb-0 small">Tidak ada transaksi QRIS Midtrans yang sedang menunggu pembayaran.</p>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach($pendingMidtransOrders as $pendingOrder)
                            <div class="list-group-item px-4 py-3 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold small">{{ $pendingOrder->order_number }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        {{ $pendingOrder->user?->name ?? '-' }} &bull; {{ \App\Support\Format::rupiah($pendingOrder->total_price) }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ strtoupper((string) ($pendingOrder->midtrans_transaction_status ?? 'pending')) }} &bull; {{ \App\Support\Format::dateTime($pendingOrder->created_at) }}
                                    </div>
                                </div>
                                <a href="{{ route('admin.orders.show', $pendingOrder) }}" class="btn btn-sm btn-outline-espresso">Detail</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" integrity="sha384-JUh163oCRItcbPme8pYnROHQMC6fNKTBWtRG3I3I0erJkzNgL7uxKlNwcrcFKeqF" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const formatRp = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');

    const dailyCtx = document.getElementById('dailySalesChart');
    if (dailyCtx) {
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: @json($charts['daily_labels']),
                datasets: [{
                    label: 'Pendapatan',
                    data: @json($charts['daily_values']),
                    borderColor: '#4E342E',
                    backgroundColor: 'rgba(198, 124, 78, 0.16)',
                    fill: true,
                    tension: 0.38,
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#C67C4E',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => formatRp(ctx.raw) } } },
                scales: { y: { beginAtZero: true, ticks: { callback: (v) => formatRp(v) } } }
            }
        });
    }

    const monthlyCtx = document.getElementById('monthlySalesChart');
    if (monthlyCtx) {
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: @json($charts['monthly_labels']),
                datasets: [{
                    label: 'Pendapatan',
                    data: @json($charts['monthly_values']),
                    backgroundColor: '#C67C4E',
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => formatRp(ctx.raw) } } },
                scales: { y: { beginAtZero: true, ticks: { callback: (v) => formatRp(v) } } }
            }
        });
    }
});
</script>
@endpush
