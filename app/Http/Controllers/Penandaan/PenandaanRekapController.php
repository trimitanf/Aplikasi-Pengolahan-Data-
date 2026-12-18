<?php

namespace App\Http\Controllers\Penandaan;

use App\Http\Controllers\Controller;
use App\Services\Penandaan\PenandaanDashboardService;
use App\Services\Penandaan\PenandaanRekapExportService;
use App\Services\Penandaan\PenandaanRekapService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenandaanRekapController extends Controller
{
    public function __construct(
        private PenandaanRekapService $rekapService,
        private PenandaanRekapExportService $exportService,
    ) {}

    public function index(Request $request): View
    {
        return view('penandaan::rekap.index', $this->report($request));
    }

    public function export(Request $request): StreamedResponse
    {
        $report = $this->report($request);
        ['tahun' => $year, 'bulan_awal' => $start, 'bulan_akhir' => $end] = $report['filters'];
        $filename = sprintf('Rekap_Penandaan_%s_%02d-%02d.xlsx', $year ?? 'Semua_Tahun', $start, $end);

        return $this->exportService->download($report, $filename);
    }

    private function report(Request $request): array
    {
        $filters = validator($request->query(), [
            'tahun' => ['nullable', 'integer', 'between:1,9999'],
            'bulan_awal' => ['nullable', 'integer', 'between:1,12'],
            'bulan_akhir' => ['nullable', 'integer', 'between:1,12'],
        ])->validate();
        $report = $this->rekapService->calculate($request->user(), $filters);
        $months = PenandaanDashboardService::MONTHS;
        ['tahun' => $year, 'bulan_awal' => $start, 'bulan_akhir' => $end] = $report['filters'];
        $monthLabel = $start === $end ? $months[$start] : $months[$start].' - '.$months[$end];

        return [...$report, 'months' => $months, 'periodLabel' => $monthLabel.' '.($year ?? 'Semua Tahun')];
    }
}
