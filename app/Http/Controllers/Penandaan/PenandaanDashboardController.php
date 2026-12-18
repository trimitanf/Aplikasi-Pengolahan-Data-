<?php

namespace App\Http\Controllers\Penandaan;

use App\Http\Controllers\Controller;
use App\Services\Penandaan\PenandaanDashboardService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class PenandaanDashboardController extends Controller
{
    public function index(Request $request, PenandaanDashboardService $dashboard): View
    {
        $filters = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:1,9999'],
            'periode' => ['nullable', 'string', 'max:7'],
            'komoditi' => ['nullable', 'string', 'max:10'],
            'upt' => ['nullable', 'string', 'max:255'],
            'asal_produk' => ['nullable', 'in:lokal,impor'],
            'metode' => ['nullable', 'string', 'max:25'],
            'rincian_tmk' => ['nullable', 'string', \Illuminate\Validation\Rule::in(\App\Models\DataMentahPenandaan::rincianTmkOptions())],
            'kategori_tmk' => ['nullable', 'string', 'max:2000'],
            'kategori_page' => ['nullable', 'integer', 'min:1'],
        ]);
        // Keep existing links using YYYY-MM compatible with independent year and month filters.
        if (preg_match('/^(\d{4})-(\d{2})$/', $filters['periode'] ?? '', $parts)) {
            $filters['tahun'] ??= $parts[1];
            $filters['periode'] = $parts[2];
        }
        $data = $dashboard->summarize($request->user(), $filters);

        $details = new LengthAwarePaginator(
            $data['details'],
            $data['detailTotal'],
            PenandaanDashboardService::DETAIL_PAGE_SIZE,
            (int) ($filters['kategori_page'] ?? 1),
            ['path' => $request->url(), 'pageName' => 'kategori_page'],
        );
        $details->appends(Arr::except($filters, 'kategori_page'))->fragment('rincian-tmk');

        return view('penandaan::dashboard', [...$data, 'details' => $details, 'filters' => $filters]);
    }
}
