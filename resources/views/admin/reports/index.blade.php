@extends('layouts.admin')

@section('title', 'Laporan Penjualan')
@section('page_title', 'Laporan Penjualan')
@section('page_subtitle', 'Pendapatan hanya dihitung dari pesanan yang sudah terverifikasi Lunas')

@section('content')
    <div class="kr-card p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-2 flex-grow-1 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Periode</label>
                    <select name="period" class="form-select form-select-sm">
                        <option value="daily" {{ $report['period'] === 'daily' ? 'selected' : '' }}>Harian</option>
                        <option value="monthly" {{ $report['period'] === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                        <option value="yearly" {{ $report['period'] === 'yearly' ? 'selected' : '' }}>Tahunan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Tanggal Akhir</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-espresso flex-grow-1">Terapkan Filter</button>
                    <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>

            <div class="d-flex gap-2">
                <a href="{{ route('admin.reports.export.excel', ['period' => $report['period'], 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-sm btn-kr-success">
                    <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
                </a>
                <a href="{{ route('admin.reports.export.pdf', ['period' => $report['period'], 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-sm btn-danger">
                    <i class="bi bi-file-earmark-pdf me-1"></i>Export PDF
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 g-md-4 mb-4">
        <div class="col-6 col-xl-3">
            <div class="kr-card p-3 p-md-4">
                <div class="text-muted small">Total Pendapatan Lunas</div>
                <div class="h4 fw-bold text-success mb-0 mt-1">{{ \App\Support\Format::rupiah($report['total_revenue']) }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kr-card p-3 p-md-4">
                <div class="text-muted small">Transaksi Lunas</div>
                <div class="h3 fw-bold kr-text-espresso mb-0 mt-1">{{ $report['paid_orders_count'] }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kr-card p-3 p-md-4">
                <div class="text-muted small">Rata-rata Transaksi</div>
                <div class="h4 fw-bold kr-text-accent mb-0 mt-1">{{ \App\Support\Format::rupiah($report['average_order_value']) }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kr-card p-3 p-md-4">
                <div class="text-muted small">Total Pesanan Periode</div>
                <div class="h3 fw-bold kr-text-espresso mb-0 mt-1">{{ $report['total_orders'] }}</div>
                <div class="text-muted" style="font-size: 0.76rem;">{{ $report['cancelled_orders_count'] }} dibatalkan</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="kr-card p-4 h-100">
                <h2 class="h6 fw-bold kr-text-espresso mb-3">Grafik Pendapatan ({{ \App\Support\Format::date($report['start']) }} — {{ \App\Support\Format::date($report['end']) }})</h2>
                <div style="height: 260px;">
                    <canvas id="reportChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="kr-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom">
                    <h2 class="h6 fw-bold kr-text-espresso mb-0">Produk Terlaris</h2>
                </div>
                @if($report['top_products']->isEmpty())
                    <div class="kr-empty-state">
                        <i class="bi bi-bar-chart d-block mb-2"></i>
                        <p class="small mb-0">Belum ada penjualan terverifikasi pada periode ini.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table kr-table mb-0 small">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Produk</th>
                                    <th class="text-center">Terjual</th>
                                    <th class="text-end">Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($report['top_products'] as $i => $prod)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td class="fw-semibold">{{ $prod->product_name }}</td>
                                        <td class="text-center">{{ $prod->total_qty }}</td>
                                        <td class="text-end">{{ \App\Support\Format::rupiah($prod->total_sales) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="kr-card overflow-hidden">
        <div class="p-3 px-4 border-bottom">
            <h2 class="h6 fw-bold kr-text-espresso mb-0">Rincian Transaksi Lunas</h2>
        </div>
        @if($report['orders']->isEmpty())
            <div class="kr-empty-state">
                <i class="bi bi-journal-x d-block mb-2"></i>
                <p class="small mb-0">Tidak ada transaksi lunas dalam rentang tanggal ini.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table kr-table mb-0 small">
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Tanggal Lunas</th>
                            <th>Pelanggan</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['orders'] as $order)
                            <tr>
                                <td class="fw-semibold"><a href="{{ route('admin.orders.show', $order) }}" class="kr-text-espresso text-decoration-none">{{ $order->order_number }}</a></td>
                                <td>{{ \App\Support\Format::dateTime($order->paid_at ?? $order->created_at) }}</td>
                                <td>{{ $order->user?->name ?? '-' }}</td>
                                <td>{{ $order->payment_method->shortLabel() }}</td>
                                <td><span class="badge rounded-pill {{ $order->order_status->badgeClass() }}">{{ $order->order_status->label() }}</span></td>
                                <td class="text-end fw-semibold">{{ \App\Support\Format::rupiah($order->total_price) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" integrity="sha384-JUh163oCRItcbPme8pYnROHQMC6fNKTBWtRG3I3I0erJkzNgL7uxKlNwcrcFKeqF" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('reportChart');
    if (!el) return;
    const formatRp = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');
    new Chart(el, {
        type: 'bar',
        data: {
            labels: @json($report['chart_labels']),
            datasets: [{
                label: 'Pendapatan',
                data: @json($report['chart_values']),
                backgroundColor: '#4E342E',
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => formatRp(ctx.raw) } } },
            scales: { y: { beginAtZero: true, ticks: { callback: (v) => formatRp(v) } } }
        }
    });
});
</script>
@endpush
