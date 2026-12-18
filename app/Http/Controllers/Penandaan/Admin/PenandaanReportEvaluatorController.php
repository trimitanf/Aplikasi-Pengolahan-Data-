<?php

namespace App\Http\Controllers\Penandaan\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataMentahPenandaan;
use App\Models\DatasetPenandaan;
use App\Models\User;
use App\Services\EvaluatorReportExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenandaanReportEvaluatorController extends Controller
{
    private const WORKED_AT = 'COALESCE(waktu_pengerjaan, updated_at, created_at)';

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $samples = $this->samples($request->user());

        return view('penandaan::admin.report_evaluator.index', [
            'rekapGroups' => $this->summary($request->user(), $filters),
            'filters' => $filters,
            'evaluators' => User::where(function (Builder $users) use ($samples) {
                $users->whereIn('id', (clone $samples)->select('evaluator_id'))
                    ->orWhere(fn (Builder $active) => $active->where('is_active', true)
                        ->whereIn('role', ['admin', 'admin_penandaan', 'evaluator_penandaan']));
            })->orderBy('name')->get(['id', 'name']),
            'upts' => DataMentahPenandaan::uptOptions($samples->whereNotNull('upt')->distinct()->pluck('upt')),
            'availableYears' => DatasetPenandaan::yearOptions(
                DatasetPenandaan::query()->visibleTo($request->user())->distinct()->pluck('periode_tahun')
            ),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        return EvaluatorReportExport::download(
            $this->summary($request->user(), $this->filters($request)),
            'Rekap_Report_Evaluator_Penandaan_'.now()->format('Ymd_His').'.xlsx',
        );
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'evaluator_id' => ['nullable', 'integer', 'min:1'],
            'upt' => ['nullable', 'string', 'max:255'],
            'komoditi' => ['nullable', Rule::in(['OBA', 'OT', 'OK', 'SK', 'SEMUA'])],
            'tahun' => ['nullable', 'integer', 'between:1,9999'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);
    }

    private function samples(User $user, array $filters = []): Builder
    {
        $datasets = DatasetPenandaan::query()->visibleTo($user)
            ->when($filters['tahun'] ?? null, fn (Builder $query, $year) => $query->where('periode_tahun', $year))
            ->when($filters['bulan'] ?? null, fn (Builder $query, $month) => $query->where('periode_bulan', $month));

        $commodity = $filters['komoditi'] ?? 'SEMUA';
        $datasetIds = $commodity === 'SEMUA'
            ? $datasets->select('id')
            : $datasets->get(['id', 'komoditi', 'nama_file_asli'])
                ->filter(fn (DatasetPenandaan $dataset) => $dataset->resolvedCommodityCode() === ($commodity === 'OT' ? 'OBA' : $commodity))
                ->modelKeys();

        return DataMentahPenandaan::query()->whereIn('dataset_penandaan_id', $datasetIds)
            ->whereNotNull('evaluator_id')
            ->when($filters['evaluator_id'] ?? null, fn (Builder $query, $evaluator) => $query->where('evaluator_id', $evaluator))
            ->filterUpt($filters['upt'] ?? null)
            ->when($filters['tanggal'] ?? null, fn (Builder $query, $date) => $query->whereDate(DB::raw(self::WORKED_AT), $date));
    }

    private function summary(User $user, array $filters): array
    {
        $rows = $this->samples($user, $filters)
            ->selectRaw("evaluator_id, NULLIF(TRIM(upt), '') as upt_name, COUNT(*) as total_rows, COUNT(waktu_evaluasi) as completed_rows")
            ->selectRaw('MAX('.self::WORKED_AT.') as latest_work')
            ->groupBy('evaluator_id')->groupByRaw("NULLIF(TRIM(upt), '')")
            ->with('evaluator:id,name')
            ->get()
            ->filter(fn (DataMentahPenandaan $row) => $row->evaluator !== null)
            ->groupBy('evaluator_id');

        return $rows->map(function ($entries) {
            $latest = $entries->max('latest_work');
            $workedAt = $latest === null ? null : Carbon::parse($latest)->locale('id');
            $upts = $entries->map(fn (DataMentahPenandaan $entry) => [
                'nama' => $entry->upt_name ?? 'UPT Belum Tercantum',
                'selesai' => (int) $entry->completed_rows,
            ])->sortBy([['selesai', 'desc'], ['nama', 'asc']])->values()->all();

            return [
                'evaluator_name' => $entries->first()->evaluator->name,
                'total_baris' => (int) $entries->sum('total_rows'),
                'latest_timestamp' => $workedAt?->timestamp ?? 0,
                'hari_formatted' => $workedAt?->translatedFormat('l'),
                'tanggal_formatted' => $workedAt?->translatedFormat('d F Y'),
                'jam_terakhir' => $workedAt?->format('H:i:s'),
                'upt_list' => $upts,
            ];
        })->sortBy('evaluator_name', SORT_STRING)->values()->all();
    }
}
