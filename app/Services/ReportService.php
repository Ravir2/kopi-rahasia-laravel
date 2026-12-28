<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Format;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * Builds sales report summary strictly from orders where payment_status = paid.
     *
     * @return array{
     *   period: string,
     *   start: Carbon,
     *   end: Carbon,
     *   total_orders: int,
     *   paid_orders_count: int,
     *   cancelled_orders_count: int,
     *   total_revenue: float,
     *   average_order_value: float,
     *   orders: Collection<int, Order>,
     *   top_products: Collection<int, object>,
     *   chart_labels: list<string>,
     *   chart_values: list<float>,
     *   period_breakdown: Collection<int, array{label: string, orders_count: int, revenue: float}>
     * }
     */
    public function build(string $period = 'monthly', ?string $startDate = null, ?string $endDate = null): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = now($tz);

        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate, $tz)->startOfDay();
            $end = Carbon::parse($endDate, $tz)->endOfDay();
            if ($end->lt($start)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }
        } else {
            [$start, $end] = match ($period) {
                'daily' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
                'yearly' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
                default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            };
        }

        $allOrdersQuery = Order::query()
            ->whereBetween('created_at', [$start, $end]);

        $totalOrders = (clone $allOrdersQuery)->count();
        $cancelledCount = (clone $allOrdersQuery)->where('order_status', OrderStatus::Cancelled->value)->count();

        $paidOrders = Order::query()
            ->with(['user', 'items'])
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where(function ($q) use ($start, $end): void {
                $q->whereBetween('paid_at', [$start, $end])
                    ->orWhere(function ($q2) use ($start, $end): void {
                        $q2->whereNull('paid_at')->whereBetween('created_at', [$start, $end]);
                    });
            })
            ->orderByDesc(DB::raw('COALESCE(paid_at, created_at)'))
            ->get();

        $totalRevenue = (float) $paidOrders->sum('total_price');
        $paidCount = $paidOrders->count();
        $avgOrder = $paidCount > 0 ? $totalRevenue / $paidCount : 0.0;

        $paidOrderIds = $paidOrders->pluck('id');

        $topProducts = $paidOrderIds->isEmpty()
            ? collect()
            : OrderItem::query()
                ->selectRaw('product_name, SUM(quantity) as total_qty, SUM(subtotal) as total_sales')
                ->whereIn('order_id', $paidOrderIds)
                ->groupBy('product_name')
                ->orderByDesc('total_qty')
                ->limit(10)
                ->get();

        $breakdownMap = [];
        foreach ($paidOrders as $order) {
            $moment = ($order->paid_at ?? $order->created_at)->timezone($tz);
            $bucketKey = match ($period) {
                'daily' => $moment->format('H:00'),
                'yearly' => $moment->format('Y-m'),
                default => $moment->format('Y-m-d'),
            };
            $bucketLabel = match ($period) {
                'daily' => $moment->format('H:00'),
                'yearly' => $moment->translatedFormat('M Y'),
                default => $moment->translatedFormat('d M'),
            };

            if (! isset($breakdownMap[$bucketKey])) {
                $breakdownMap[$bucketKey] = [
                    'label' => $bucketLabel,
                    'orders_count' => 0,
                    'revenue' => 0.0,
                ];
            }

            $breakdownMap[$bucketKey]['orders_count']++;
            $breakdownMap[$bucketKey]['revenue'] += (float) $order->total_price;
        }
        ksort($breakdownMap);

        $periodBreakdown = collect(array_values($breakdownMap));

        return [
            'period' => $period,
            'start' => $start,
            'end' => $end,
            'total_orders' => $totalOrders,
            'paid_orders_count' => $paidCount,
            'cancelled_orders_count' => $cancelledCount,
            'total_revenue' => $totalRevenue,
            'average_order_value' => $avgOrder,
            'orders' => $paidOrders,
            'top_products' => $topProducts,
            'chart_labels' => $periodBreakdown->pluck('label')->values()->all(),
            'chart_values' => $periodBreakdown->pluck('revenue')->map(fn ($v) => (float) $v)->values()->all(),
            'period_breakdown' => $periodBreakdown,
        ];
    }

    /**
     * Generates dashboard chart datasets: last 7 days & last 6 months.
     *
     * @return array{daily_labels: list<string>, daily_values: list<float>, monthly_labels: list<string>, monthly_values: list<float>}
     */
    public function dashboardCharts(): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $today = now($tz)->startOfDay();

        $dailyStart = $today->copy()->subDays(6);
        $recentPaid = Order::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where(function ($q) use ($dailyStart): void {
                $q->where('paid_at', '>=', $dailyStart)
                    ->orWhere(function ($q2) use ($dailyStart): void {
                        $q2->whereNull('paid_at')->where('created_at', '>=', $dailyStart);
                    });
            })
            ->get(['total_price', 'paid_at', 'created_at']);

        $dailyTotals = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $today->copy()->subDays($i);
            $dailyTotals[$day->format('Y-m-d')] = ['label' => $day->translatedFormat('d M'), 'total' => 0.0];
        }

        foreach ($recentPaid as $order) {
            $key = ($order->paid_at ?? $order->created_at)->timezone($tz)->format('Y-m-d');
            if (isset($dailyTotals[$key])) {
                $dailyTotals[$key]['total'] += (float) $order->total_price;
            }
        }

        $monthlyStart = $today->copy()->startOfMonth()->subMonths(5);
        $monthlyPaid = Order::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where(function ($q) use ($monthlyStart): void {
                $q->where('paid_at', '>=', $monthlyStart)
                    ->orWhere(function ($q2) use ($monthlyStart): void {
                        $q2->whereNull('paid_at')->where('created_at', '>=', $monthlyStart);
                    });
            })
            ->get(['total_price', 'paid_at', 'created_at']);

        $monthlyTotals = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $today->copy()->startOfMonth()->subMonths($i);
            $monthlyTotals[$m->format('Y-m')] = ['label' => $m->translatedFormat('M Y'), 'total' => 0.0];
        }

        foreach ($monthlyPaid as $order) {
            $key = ($order->paid_at ?? $order->created_at)->timezone($tz)->format('Y-m');
            if (isset($monthlyTotals[$key])) {
                $monthlyTotals[$key]['total'] += (float) $order->total_price;
            }
        }

        return [
            'daily_labels' => array_column($dailyTotals, 'label'),
            'daily_values' => array_map('floatval', array_column($dailyTotals, 'total')),
            'monthly_labels' => array_column($monthlyTotals, 'label'),
            'monthly_values' => array_map('floatval', array_column($monthlyTotals, 'total')),
        ];
    }

    public function exportExcel(array $report): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Penjualan');

        $sheet->setCellValue('A1', 'LAPORAN PENJUALAN - KOPI RAHASIA');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'Periode: '.Format::date($report['start']).' s/d '.Format::date($report['end']));
        $sheet->mergeCells('A2:G2');

        $sheet->setCellValue('A4', 'Total Transaksi Lunas');
        $sheet->setCellValue('B4', $report['paid_orders_count']);
        $sheet->setCellValue('A5', 'Total Pendapatan Terverifikasi');
        $sheet->setCellValue('B5', (float) $report['total_revenue']);
        $sheet->getStyle('B5')->getNumberFormat()->setFormatCode('#,##0');

        $headers = ['No', 'Nomor Pesanan', 'Tanggal Bayar', 'Pelanggan', 'Metode', 'Status Pesanan', 'Total (Rp)'];
        $headerRow = 7;
        foreach ($headers as $idx => $title) {
            $col = chr(65 + $idx);
            $sheet->setCellValue("{$col}{$headerRow}", $title);
        }

        $sheet->getStyle("A{$headerRow}:G{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4E342E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $row = $headerRow + 1;
        foreach ($report['orders'] as $index => $order) {
            $sheet->setCellValueExplicit("A{$row}", $index + 1, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("B{$row}", $this->sanitizeSpreadsheetText($order->order_number), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", $this->sanitizeSpreadsheetText(Format::dateTime($order->paid_at ?? $order->created_at)), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", $this->sanitizeSpreadsheetText($order->user?->name ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$row}", $this->sanitizeSpreadsheetText($order->payment_method->label()), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$row}", $this->sanitizeSpreadsheetText($order->order_status->label()), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$row}", (float) $order->total_price, DataType::TYPE_NUMERIC);
            $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $row++;
        }

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Top products sheet
        $topSheet = $spreadsheet->createSheet();
        $topSheet->setTitle('Produk Terlaris');
        $topSheet->setCellValue('A1', 'PRODUK TERLARIS');
        $topSheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $topSheet->setCellValue('A3', 'Peringkat');
        $topSheet->setCellValue('B3', 'Nama Produk');
        $topSheet->setCellValue('C3', 'Jumlah Terjual');
        $topSheet->setCellValue('D3', 'Total Penjualan (Rp)');
        $topSheet->getStyle('A3:D3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4E342E']],
        ]);

        $tRow = 4;
        foreach ($report['top_products'] as $idx => $item) {
            $topSheet->setCellValueExplicit("A{$tRow}", $idx + 1, DataType::TYPE_NUMERIC);
            $topSheet->setCellValueExplicit("B{$tRow}", $this->sanitizeSpreadsheetText($item->product_name), DataType::TYPE_STRING);
            $topSheet->setCellValueExplicit("C{$tRow}", (int) $item->total_qty, DataType::TYPE_NUMERIC);
            $topSheet->setCellValueExplicit("D{$tRow}", (float) $item->total_sales, DataType::TYPE_NUMERIC);
            $topSheet->getStyle("D{$tRow}")->getNumberFormat()->setFormatCode('#,##0');
            $tRow++;
        }
        foreach (range('A', 'D') as $col) {
            $topSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'laporan-penjualan-kopi-rahasia-'.$report['start']->format('Ymd').'-'.$report['end']->format('Ymd').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportPdf(array $report)
    {
        $filename = 'laporan-penjualan-kopi-rahasia-'.$report['start']->format('Ymd').'-'.$report['end']->format('Ymd').'.pdf';

        return Pdf::loadView('admin.reports.pdf', ['report' => $report])
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /**
     * Prevents spreadsheet formula injection (CWE-1236) when exporting untrusted user/product text.
     */
    private function sanitizeSpreadsheetText(mixed $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }
}
