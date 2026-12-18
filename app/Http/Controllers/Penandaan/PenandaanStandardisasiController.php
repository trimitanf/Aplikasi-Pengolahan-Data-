<?php

namespace App\Http\Controllers\Penandaan;

use App\Http\Controllers\Controller;
use App\Models\DataMentahPenandaan;
use App\Models\DatasetPenandaan;
use App\Models\User;
use App\Services\Penandaan\PenandaanDatasetReader;
use App\Services\Penandaan\PenandaanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenandaanStandardisasiController extends Controller
{
    public function index(Request $request): View
    {
        $pageSizes = [50, 100, 500, 1000];
        $filters = validator($request->query(), [
            'dataset' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', Rule::in($pageSizes)],
            'upt' => ['nullable', 'string', 'max:255'],
            'evaluator' => ['nullable', 'integer', 'min:1'],
            'cari' => ['nullable', 'string', 'max:100'],
        ])->validate();
        $datasetId = isset($filters['dataset']) ? (int) $filters['dataset'] : null;
        $canFilterEvaluator = $request->user()->canManagePenandaan();
        if (! $canFilterEvaluator) {
            unset($filters['evaluator']);
        }

        $datasets = DatasetPenandaan::query()->visibleTo($request->user());
        $selectedDataset = $datasetId === null ? null : (clone $datasets)->find($datasetId);
        abort_if($datasetId !== null && $selectedDataset === null, 403);

        $sampleDatasets = (clone $datasets)->when($selectedDataset, fn ($query) => $query->whereKey($selectedDataset->id));
        $samples = DataMentahPenandaan::query()
            ->whereIn('dataset_penandaan_id', $sampleDatasets->select('id'));

        // Count rows with a recognized code in every standardized evaluation column.
        $complete = clone $samples;
        foreach (PenandaanService::EVALUATION_OPTIONS as $field => $choices) {
            $complete->whereIn($field, array_keys($choices));
        }

        $rows = (clone $samples)->filterSamples($filters)
            ->with('evaluator:id,name')
            ->orderByDesc('dataset_penandaan_id')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 50))
            ->appends($filters)
            ->through(fn (DataMentahPenandaan $row) => [
                'source' => $row,
                'evaluation' => PenandaanService::standardizedEvaluation($row),
            ]);

        return view('penandaan::standarisasi.index', [
            'rows' => $rows,
            'totalRows' => $samples->count(),
            'standardizedRows' => $complete->count(),
            'columns' => PenandaanDatasetReader::COLUMNS,
            'evaluationColumns' => PenandaanService::EVALUATION_HEADERS,
            'datasets' => $datasets->latest('id')->get(['id', 'nama_file_asli', 'periode_tahun', 'periode_bulan']),
            'selectedDataset' => $selectedDataset,
            'pageSizes' => $pageSizes,
            'filters' => $filters,
            'upts' => DataMentahPenandaan::uptOptions((clone $samples)->whereNotNull('upt')->distinct()->pluck('upt')),
            'canFilterEvaluator' => $canFilterEvaluator,
            'evaluators' => $canFilterEvaluator
                ? User::whereIn('id', (clone $samples)->select('evaluator_id'))->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }
}
