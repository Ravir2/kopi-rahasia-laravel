<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan Kopi Rahasia</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #241916; }
        .header { border-bottom: 3px solid #4E342E; padding-bottom: 10px; margin-bottom: 16px; }
        .brand { font-size: 20px; font-weight: bold; color: #4E342E; margin: 0; }
        .subtitle { color: #6E625D; margin: 4px 0 0; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .summary td { border: 1px solid #E6DFD6; padding: 8px 10px; background: #FAF8F5; }
        .summary .label { font-size: 10px; color: #6E625D; }
        .summary .value { font-size: 14px; font-weight: bold; color: #4E342E; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.data th { background: #4E342E; color: #fff; text-align: left; padding: 6px 8px; font-size: 10px; }
        table.data td { border-bottom: 1px solid #E6DFD6; padding: 6px 8px; font-size: 10px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        h3 { color: #4E342E; font-size: 13px; margin: 14px 0 6px; }
        .footer { font-size: 9px; color: #6E625D; margin-top: 20px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">KOPI RAHASIA — LAPORAN PENJUALAN</p>
        <p class="subtitle">Periode: {{ \App\Support\Format::date($report['start']) }} s/d {{ \App\Support\Format::date($report['end']) }}</p>
    </div>

    <table class="summary">
        <tr>
            <td>
                <div class="label">Total Pendapatan Terverifikasi</div>
                <div class="value">{{ \App\Support\Format::rupiah($report['total_revenue']) }}</div>
            </td>
            <td>
                <div class="label">Transaksi Lunas</div>
                <div class="value">{{ $report['paid_orders_count'] }}</div>
            </td>
            <td>
                <div class="label">Rata-rata Transaksi</div>
                <div class="value">{{ \App\Support\Format::rupiah($report['average_order_value']) }}</div>
            </td>
            <td>
                <div class="label">Total Pesanan Periode</div>
                <div class="value">{{ $report['total_orders'] }}</div>
            </td>
        </tr>
    </table>

    <h3>Rincian Transaksi Lunas</h3>
    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>No. Pesanan</th>
                <th>Tanggal Bayar</th>
                <th>Pelanggan</th>
                <th>Metode</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['orders'] as $idx => $order)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ \App\Support\Format::dateTime($order->paid_at ?? $order->created_at) }}</td>
                    <td>{{ $order->user?->name ?? '-' }}</td>
                    <td>{{ $order->payment_method->shortLabel() }}</td>
                    <td class="text-right">{{ \App\Support\Format::rupiah($order->total_price) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada transaksi lunas pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h3>Produk Terlaris</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Peringkat</th>
                <th>Nama Produk</th>
                <th class="text-center">Jumlah Terjual</th>
                <th class="text-right">Total Penjualan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['top_products'] as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td class="text-center">{{ $item->total_qty }}</td>
                    <td class="text-right">{{ \App\Support\Format::rupiah($item->total_sales) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">Belum ada data produk terjual pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada {{ \App\Support\Format::dateTime(now()) }}
    </div>
</body>
</html>
