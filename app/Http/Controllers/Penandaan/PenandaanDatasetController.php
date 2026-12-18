<?php

namespace App\Http\Controllers\Penandaan;

use App\Http\Controllers\Controller;
use App\Models\DataMentahPenandaan;
use App\Models\DatasetPenandaan;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Penandaan\PenandaanDatasetReader;
use App\Services\Penandaan\PenandaanService;
use Carbon\Exceptions\InvalidFormatException;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenandaanDatasetController extends Controller
{
    private const EVALUATOR_ROLE = 'evaluator_penandaan';

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'komoditi' => ['nullable', Rule::in(array_keys(DatasetPenandaan::COMMODITIES))],
            'tahun' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'max:30'],
        ]);
        $visible = DatasetPenandaan::query()->visibleTo($request->user());
        $datasets = (clone $visible)->with('uploader')
            ->when($filters['komoditi'] ?? null, fn ($query, $value) => $query->whereIn('komoditi', $value === 'OBA' ? ['OBA', 'OT'] : [$value]))
            ->when($filters['tahun'] ?? null, fn ($query, $value) => $query->where('periode_tahun', $value))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value));

        return view('penandaan::dataset.index', [
            'assignments' => $request->user()->isEvaluatorPenandaan()
                ? DatasetPenandaan::where('uploaded_by', '!=', $request->user()->id)
                    ->whereHas('dataMentah', fn ($q) => $q->where('evaluator_id', $request->user()->id))
                    ->latest('id')->get(['id', 'nama_file_asli'])
                : collect(),
            'datasets' => $datasets->latest('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'commodities' => DatasetPenandaan::COMMODITIES,
            'years' => DatasetPenandaan::yearOptions((clone $visible)->distinct()->pluck('periode_tahun')),
            'statuses' => (clone $visible)->distinct()->orderBy('status')->pluck('status'),
            'stats' => [
                'files' => (clone $visible)->count(),
                'rows' => (clone $visible)->sum('jumlah_baris'),
                'valid' => (clone $visible)->where('jumlah_baris', '>', 0)->where('status', '!=', 'Gagal')->count(),
            ],
        ]);
    }

    public function store(Request $request, PenandaanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:25600', 'extensions:xlsx,xls,html,htm'],
            'periode' => ['required', 'string', 'regex:/^(?:all|[0-9]{4}(?:-(?:0[1-9]|1[0-2]))?)$/D'],
            'komoditi' => ['nullable', Rule::in(array_keys(DatasetPenandaan::COMMODITIES))],
        ]);

        $dataset = $service->import($validated['file'], $validated['periode'], $request->user(), $validated['komoditi'] ?? 'SEMUA');

        return redirect()->route('penandaan.dataset.show', $dataset)
            ->with('success', "{$dataset->jumlah_baris} baris sampel berhasil diimpor.");
    }

    public function show(Request $request, DatasetPenandaan $dataset): View
    {
        $assignedOnly = ! DatasetPenandaan::query()->visibleTo($request->user())->whereKey($dataset->id)->exists();
        $samples = $dataset->dataMentah();
        if ($assignedOnly) {
            $samples->where('evaluator_id', $request->user()->id);
            abort_unless($request->user()->isEvaluatorPenandaan() && $samples->exists(), 403);
        }

        $filters = $this->sampleFilters($request);

        return view('penandaan::dataset.show', [
            'dataset' => $dataset,
            'rows' => $this->sampleQuery($dataset, $request->user(), $filters)
                ->paginate((int) ($filters['per_page'] ?? 50))->withQueryString(),
            'filters' => $filters,
            'assignedOnly' => $assignedOnly,
            'upts' => DataMentahPenandaan::uptOptions($samples->whereNotNull('upt')->distinct()->pluck('upt')),
            'columns' => PenandaanDatasetReader::COLUMNS,
            'options' => PenandaanService::EVALUATION_OPTIONS,
            'canEdit' => $assignedOnly ? ! $dataset->isFinal() : $dataset->canBeEditedBy($request->user()),
            'loginTime' => $this->loginTimeLabel($request),
            'evaluators' => User::where('role', self::EVALUATOR_ROLE)
                ->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function destroy(Request $request, DatasetPenandaan $dataset): RedirectResponse
    {
        DB::transaction(function () use ($request, $dataset) {
            $current = DatasetPenandaan::query()->lockForUpdate()->findOrFail($dataset->id);
            abort_unless($current->canBeEditedBy($request->user()), 403);

            $current->delete();
        });

        AuditLogger::log('dataset.deleted', "Menghapus dataset penandaan '{$dataset->nama_file_asli}' dari daftar.", 'penandaan', $dataset);

        return redirect()->route('penandaan.dataset.index')
            ->with('status', "Dataset '{$dataset->nama_file_asli}' berhasil dihapus dari daftar.");
    }

    public function export(Request $request, DatasetPenandaan $dataset): StreamedResponse
    {
        abort_unless(DatasetPenandaan::query()->visibleTo($request->user())->whereKey($dataset->id)->exists(), 403);

        $rows = $this->sampleQuery($dataset, $request->user(), $this->sampleFilters($request));

        $standardized = $request->boolean('standarisasi');

        return response()->streamDownload(function () use ($rows, $standardized) {
            $workbook = new Spreadsheet;
            $sheet = $workbook->getActiveSheet();
            $sheet->setTitle('Data Penandaan');
            $headers = [...array_values(PenandaanDatasetReader::COLUMNS), ...PenandaanService::EVALUATION_HEADERS];
            $sheet->fromArray($headers);
            $sheet->getStyle('A1:AD1')->getFont()->setBold(true);
            $sheet->freezePane('B2');
            $line = 2;

            try {
                foreach ($rows->withOnly('evaluator:id,name')->lazyById(250) as $row) {
                    $values = [];
                    foreach (PenandaanDatasetReader::COLUMNS as $key => $label) {
                        $values[] = $row->sourceValue($key);
                    }
                    $evaluation = $standardized
                        ? PenandaanService::standardizedEvaluation($row)
                        : array_map(
                            fn ($field, $choices) => $choices[$row->$field] ?? null,
                            array_keys(PenandaanService::EVALUATION_OPTIONS),
                            PenandaanService::EVALUATION_OPTIONS,
                        );
                    array_push($values, ...array_values($evaluation));
                    $values[] = implode("\n", $row->rincian_tmk ?? []);
                    $values[] = $row->evaluator?->name;
                    $values[] = $row->evaluationTimeLabel();
                    foreach ($values as $index => $value) {
                        if ($value !== null && $value !== '') {
                            $sheet->setCellValueExplicit([$index + 1, $line], $value, is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                        }
                    }
                    $line++;
                }
                (new Xlsx($workbook))->save('php://output');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }, ($standardized ? 'penandaan-terstandarisasi-' : 'penandaan-').$dataset->id.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function updateEvaluation(Request $request, DatasetPenandaan $dataset, DataMentahPenandaan $row): JsonResponse|RedirectResponse
    {
        $assignedOnly = ! $dataset->canBeEditedBy($request->user());
        if ($assignedOnly) {
            abort_unless(! $dataset->isFinal() && $request->user()->isEvaluatorPenandaan()
                && (int) $row->evaluator_id === (int) $request->user()->id
                && $request->expectsJson() && ! $request->has('evaluator_id'), 403);
        }

        abort_unless((int) $row->dataset_penandaan_id === $dataset->id, 404);

        $autosave = $request->expectsJson();
        $presence = $autosave ? ['sometimes', 'nullable'] : ['required'];
        $rules = [
            'evaluator_id' => [...$presence, 'integer', Rule::exists('users', 'id')
                ->where(fn ($query) => $query->where('role', self::EVALUATOR_ROLE)->where('is_active', true))],
            'rincian_tmk' => ['sometimes', 'array', 'list'],
            'rincian_tmk.*' => ['required', 'string', 'distinct:strict', Rule::in(DataMentahPenandaan::rincianTmkOptions())],
        ];
        foreach (PenandaanService::EVALUATION_OPTIONS as $field => $choices) {
            $rules[$field] = [...$presence, 'integer', Rule::in(array_keys($choices))];
        }
        $validated = $request->validate($rules);
        $filters = $autosave ? [] : $this->sampleFilters($request);
        if (! $autosave) {
            $validated += ['rincian_tmk' => []];
        }

        $current = DB::transaction(function () use ($dataset, $row, $request, $validated) {
            $lockedDataset = DatasetPenandaan::query()->lockForUpdate()->findOrFail($dataset->id);

            $current = $lockedDataset->dataMentah()->lockForUpdate()->findOrFail($row->id);
            abort_unless($lockedDataset->canBeEditedBy($request->user()) ||
                (! $lockedDataset->isFinal() && $request->user()->isEvaluatorPenandaan()
                    && (int) $current->evaluator_id === (int) $request->user()->id
                    && ! array_key_exists('evaluator_id', $validated)), 403);
            $wasComplete = $current->waktu_evaluasi !== null;
            $this->saveEvaluationChanges($current, $validated, now());
            if ($wasComplete !== ($current->waktu_evaluasi !== null)) {
                $this->updatePendingCount($lockedDataset);
            }

            return $current;
        });

        if ($autosave) {
            return response()->json([
                'waktu' => $current->evaluationTimeLabel(),
                'selesai' => $current->waktu_evaluasi !== null,
                'evaluator_id' => $current->evaluator_id,
            ]);
        }

        return redirect()->route('penandaan.dataset.show', [
            'dataset' => $dataset,
            'page' => $request->integer('page', 1),
            ...$filters,
        ])
            ->with('success', 'Evaluasi berhasil disimpan.');
    }

    public function applyEvaluation(Request $request, DatasetPenandaan $dataset): RedirectResponse
    {
        abort_unless($dataset->canBeEditedBy($request->user()), 403);

        $validated = $request->validate([
            'mode' => ['sometimes', Rule::in(['empty', 'overwrite'])],
            'pilihan' => ['required', 'string', 'max:80', 'regex:/\A[1-9]\d*:[a-z_]+\z/'],
            'row_ids' => ['required', 'array', 'list', 'max:100'],
            'row_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        [$sourceId, $field] = explode(':', $validated['pilihan']);
        $choices = PenandaanService::EVALUATION_OPTIONS[$field] ?? null;
        if ($choices === null && ! in_array($field, ['rincian_tmk', 'evaluator_id'], true)) {
            throw ValidationException::withMessages(['pilihan' => 'Kolom ini tidak mendukung Terapkan Semua.']);
        }
        $filters = $this->sampleFilters($request);

        $changed = DB::transaction(function () use ($request, $dataset, $validated, $sourceId, $field, $choices) {
            $current = DatasetPenandaan::query()->lockForUpdate()->findOrFail($dataset->id);
            abort_unless($current->canBeEditedBy($request->user()), 403);

            $rows = $current->dataMentah()->whereKey($validated['row_ids'])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $rows->get($sourceId);
            if ($rows->count() !== count($validated['row_ids']) || $source === null) {
                throw ValidationException::withMessages(['pilihan' => 'Daftar sampel telah berubah. Muat ulang halaman dan coba lagi.']);
            }

            $value = $source->{$field};
            if (! $value || ($choices !== null && ! array_key_exists($value, $choices))) {
                throw ValidationException::withMessages(['pilihan' => 'Pilih nilai pada baris sumber sebelum menerapkannya ke semua.']);
            }

            if ($field === 'rincian_tmk' && array_diff($value, DataMentahPenandaan::rincianTmkOptions()) !== []) {
                throw ValidationException::withMessages(['pilihan' => 'Perbarui Rincian TMK pada baris sumber sebelum menerapkannya ke semua.']);
            }

            if ($field === 'evaluator_id' && ! User::whereKey($value)
                ->where('role', self::EVALUATOR_ROLE)
                ->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['pilihan' => 'Pilih evaluator yang masih aktif sebelum menerapkannya ke semua.']);
            }

            $changed = 0;
            $now = now();
            foreach ($rows as $row) {
                if (($validated['mode'] ?? 'empty') === 'empty' && filled($row->{$field})) {
                    continue;
                }
                $changed += (int) $this->saveEvaluationChanges($row, [$field => $value], $now);
            }
            if ($changed > 0) {
                $this->updatePendingCount($current);
            }

            return $changed;
        });

        $message = $changed > 0 ? "Pilihan diterapkan pada {$changed} baris." : 'Tidak ada baris yang berubah.';

        return redirect()->route('penandaan.dataset.show', [
            'dataset' => $dataset,
            'page' => $request->integer('page', 1),
            ...$filters,
        ])->with('success', $message);
    }

    private function saveEvaluationChanges(DataMentahPenandaan $row, array $changes, DateTimeInterface $time): bool
    {
        $row->fill($changes);
        if (! $row->isDirty()) {
            return false;
        }

        $row->waktu_pengerjaan = $time;
        $complete = $row->evaluator_id !== null
            && $row->hasil_evaluasi !== null
            && $row->kualitas_laporan !== null
            && $row->ketepatan_waktu !== null;
        $row->waktu_evaluasi = $complete ? ($row->waktu_evaluasi ?? $time) : null;
        $row->save();

        return true;
    }

    private function updatePendingCount(DatasetPenandaan $dataset): void
    {
        $dataset->update([
            'jumlah_menunggu_evaluasi' => $dataset->dataMentah()->whereNull('waktu_evaluasi')->count(),
        ]);
    }

    private function loginTimeLabel(Request $request): ?string
    {
        try {
            $loginTime = Date::make($request->session()->get('login_time'));
        } catch (InvalidFormatException) {
            $loginTime = null;
        }

        return ($loginTime ?? $request->user()->last_login_at)
            ?->setTimezone(config('app.timezone'))->format('d/m/Y H:i:s');
    }

    private function sampleFilters(Request $request): array
    {
        return validator($request->query(), [
            'per_page' => ['nullable', Rule::in([25, 50, 100])],
            'upt' => ['nullable', 'string', 'max:255'],
            'evaluator' => ['nullable', 'integer'],
            'cari' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', Rule::in(['saya', 'menunggu', 'selesai'])],
            'sembunyikan_selesai' => ['nullable', 'boolean'],
        ])->validate();
    }

    private function sampleQuery(DatasetPenandaan $dataset, User $user, array $filters): Builder
    {
        $query = $dataset->dataMentah()->getQuery()->with('evaluator')->orderBy('id');
        if (! $user->canManagePenandaan() && (int) $dataset->uploaded_by !== (int) $user->id) {
            $query->where('evaluator_id', $user->id);
        }
        $query->filterSamples($filters);

        match ($filters['tab'] ?? null) {
            'saya' => $query->where('evaluator_id', $user->id),
            'menunggu' => $query->whereNull('waktu_evaluasi'),
            'selesai' => $query->whereNotNull('waktu_evaluasi'),
            default => null,
        };
        if (($filters['sembunyikan_selesai'] ?? false) && ($filters['tab'] ?? null) !== 'selesai') {
            $query->whereNull('waktu_evaluasi');
        }

        return $query;
    }
}
