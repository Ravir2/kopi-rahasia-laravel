<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports
    ) {}

    public function index(Request $request): View
    {
        $period = in_array($request->query('period'), ['daily', 'monthly', 'yearly'], true)
            ? (string) $request->query('period')
            : 'monthly';
        $startDate = $request->query('start_date') ?: null;
        $endDate = $request->query('end_date') ?: null;

        $report = $this->reports->build($period, $startDate, $endDate);

        return view('admin.reports.index', [
            'report' => $report,
            'startDate' => $startDate ?? $report['start']->format('Y-m-d'),
            'endDate' => $endDate ?? $report['end']->format('Y-m-d'),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $period = in_array($request->query('period'), ['daily', 'monthly', 'yearly'], true)
            ? (string) $request->query('period')
            : 'monthly';
        $startDate = $request->query('start_date') ?: null;
        $endDate = $request->query('end_date') ?: null;

        $report = $this->reports->build($period, $startDate, $endDate);

        return $this->reports->exportExcel($report);
    }

    public function exportPdf(Request $request)
    {
        $period = in_array($request->query('period'), ['daily', 'monthly', 'yearly'], true)
            ? (string) $request->query('period')
            : 'monthly';
        $startDate = $request->query('start_date') ?: null;
        $endDate = $request->query('end_date') ?: null;

        $report = $this->reports->build($period, $startDate, $endDate);

        return $this->reports->exportPdf($report);
    }
}
