<?php

namespace App\Services\Penandaan;

use App\Models\DataMentahPenandaan;
use App\Models\DatasetPenandaan;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PenandaanRekapService
{
    public function calculate(User $user, array $filters): array
    {
        $datasets = DatasetPenandaan::query()
            ->visibleTo($user)
            ->where('status', '!=', 'Gagal');
        $years = (clone $datasets)->distinct()->orderByDesc('periode_tahun')->pluck('periode_tahun');
        $year = isset($filters['tahun']) ? (int) $filters['tahun'] : null;
        $yearDatasets = (clone $datasets)->when($year, fn ($query) => $query->where('periode_tahun', $year));
        $start = (int) ($filters['bulan_awal'] ?? 1);
        $end = (int) ($filters['bulan_akhir'] ?? max($start, $yearDatasets->max('periode_bulan') ?? 12));

        if ($end < $start) {
            throw ValidationException::withMessages(['bulan_akhir' => 'Bulan Akhir harus sama atau setelah Bulan Awal.']);
        }

        $datasetIds = $yearDatasets->whereBetween('periode_bulan', [$start, $end])->select('id');
        $rows = DataMentahPenandaan::query()
            ->select(['id', 'dataset_penandaan_id', 'payload', 'kesimpulan_pusat', 'rincian_tmk'])
            ->whereIn('dataset_penandaan_id', $datasetIds)
            ->with('dataset:id,komoditi,nama_file_asli,periode_bulan,periode_tahun')
            ->lazyByIdDesc();

        $labels = [
            'OBA' => DatasetPenandaan::COMMODITIES['OBA'],
            'SK' => DatasetPenandaan::COMMODITIES['SK'],
            'OK' => DatasetPenandaan::COMMODITIES['OK'],
        ];
        $byOrigin = array_fill_keys(array_keys($labels), [
            'Lokal' => ['MK' => 0, 'TMK' => 0],
            'Impor' => ['MK' => 0, 'TMK' => 0],
        ]);
        $byDetail = array_fill_keys(array_keys($labels), array_fill_keys(DataMentahPenandaan::rincianTmkOptions(), 0));
        $monthlySections = [
            ['title' => 'Kategori TMK', 'columns' => ['mayor' => 'TMK Mayor', 'minor' => 'TMK Minor']],
            ['title' => 'Perolehan Sampel TMK', 'columns' => ['online' => 'Online', 'offline' => 'Offline']],
            ['title' => 'Jumlah Produk TIE', 'columns' => ['tie' => 'TIE']],
        ];
        $monthlyTotals = array_fill_keys(array_keys($labels), [
            'mayor' => 0,
            'minor' => 0,
            'online' => 0,
            'offline' => 0,
            'tie' => 0,
        ]);
        $monthly = array_fill_keys(range($start, $end), $monthlyTotals);
        $issues = [
            'komoditi' => 0,
            'kesimpulan' => 0,
            'asal' => 0,
            'rincian' => 0,
            'kategori' => 0,
            'metode' => 0,
        ];
        $seen = [];

        $aliases = \Illuminate\Support\Facades\DB::table('penandaan_categories')->pluck('kategori', 'alias');
        foreach ($rows as $row) {
            if ($row->dataset === null) {
                continue;
            }

            $commodity = $row->dataset->resolvedCommodityCode();
            if (! isset($labels[$commodity])) {
                $issues['komoditi']++;

                continue;
            }

            $code = Str::lower(trim($row->sourceValue('kode_sampel') ?? ''));
            if ($code !== '' && $code !== '-') {
                if (isset($seen[$row->dataset->periode_tahun][$commodity][$code])) {
                    continue;
                }
                $seen[$row->dataset->periode_tahun][$commodity][$code] = true;
            }

            $result = $row->sourceConclusion('kesimpulan_pusat');
            if ($result !== 'MK' && $result !== 'TMK') {
                $issues['kesimpulan']++;

                continue;
            }

            if ($result === 'TMK') {
                $this->countMonthlyTmk($row, $monthly[$row->dataset->periode_bulan][$commodity], $issues, $aliases);
            }

            $origin = Str::ucfirst(Str::lower(trim($row->sourceValue('jenis') ?? '')));
            if (! isset($byOrigin[$commodity][$origin])) {
                $issues['asal']++;

                continue;
            }

            $byOrigin[$commodity][$origin][$result]++;

            if ($result === 'TMK') {
                $details = array_intersect_key(
                    $byDetail[$commodity],
                    array_flip($row->rincian_tmk ?? []),
                );
                if ($details === []) {
                    $issues['rincian']++;
                }
                foreach (array_keys($details) as $detail) {
                    $byDetail[$commodity][$detail]++;
                }
            }
        }

        foreach ($monthly as $counts) {
            foreach ($counts as $commodity => $metrics) {
                foreach ($metrics as $key => $count) {
                    $monthlyTotals[$commodity][$key] += $count;
                }
            }
        }

        $tables = [];
        foreach ($labels as $commodity => $label) {
            $local = $byOrigin[$commodity]['Lokal'];
            $imported = $byOrigin[$commodity]['Impor'];
            $tables[$commodity] = [
                'label' => $label,
                'summary' => [
                    $this->summaryRow('Total Pengawasan', $local['MK'] + $imported['MK'], $local['TMK'] + $imported['TMK']),
                    $this->summaryRow('Lokal', $local['MK'], $local['TMK']),
                    $this->summaryRow('Impor', $imported['MK'], $imported['TMK']),
                ],
                'details' => $this->detailRows($byDetail[$commodity]),
            ];
        }

        $notes = [
            'komoditi' => '%s baris tanpa komoditi yang dikenali dikeluarkan dari rekap.',
            'kesimpulan' => '%s sampel dengan Kesimpulan Pusat kosong atau belum dikenali dikeluarkan dari rekap.',
            'asal' => '%s sampel tanpa Jenis Lokal atau Impor dikeluarkan dari ringkasan Hasil Pengawasan dan Uraian TMK.',
            'rincian' => '%s sampel TMK belum memiliki pilihan Rincian TMK yang dapat dihitung.',
            'kategori' => '%s sampel TMK tanpa kategori yang dikenali tidak masuk tabel Kategori TMK.',
            'metode' => '%s sampel TMK tanpa metode Online atau Offline tidak masuk tabel Perolehan Sampel TMK.',
        ];

        return [
            'filters' => ['tahun' => $year, 'bulan_awal' => $start, 'bulan_akhir' => $end],
            'years' => DatasetPenandaan::yearOptions($years->push($year))->all(),
            'tables' => $tables,
            'monthly' => $monthly,
            'monthlyTotals' => $monthlyTotals,
            'monthlySections' => $monthlySections,
            'notes' => array_values(array_map(
                fn ($key) => sprintf($notes[$key], number_format($issues[$key], 0, ',', '.')),
                array_keys(array_filter($issues)),
            )),
        ];
    }

    private function countMonthlyTmk(DataMentahPenandaan $row, array &$counts, array &$issues, \Illuminate\Support\Collection $aliases): void
    {
        $category = Str::lower(Str::squish($row->sourceValue('kategori_tmk') ?? ''));
        ['severity' => $bucket, 'tie' => $isTie] = PenandaanTmkCategory::classify($aliases[$category] ?? $category);

        if ($bucket === null) {
            $issues['kategori']++;
        } else {
            $counts[$bucket]++;
        }
        if ($isTie) {
            $counts['tie']++;
        }

        $method = Str::lower(Str::squish($row->sourceValue('metode_pengambilan_sampel') ?? ''));
        if ($method === 'online' || $method === 'offline') {
            $counts[$method]++;
        } else {
            $issues['metode']++;
        }
    }

    private function summaryRow(string $label, int $mk, int $tmk): array
    {
        $total = $mk + $tmk;

        return [
            'label' => $label,
            'total' => $total,
            'mk' => $mk,
            'mk_rate' => $this->ratio($mk, $total),
            'tmk' => $tmk,
            'tmk_rate' => $this->ratio($tmk, $total),
        ];
    }

    private function detailRows(array $counts): array
    {
        $total = array_sum($counts);
        $rows = [];
        foreach (DataMentahPenandaan::RINCIAN_TMK_GROUPS as $group => $options) {
            if ($group !== '') {
                $subtotal = array_sum(array_intersect_key($counts, array_flip($options)));
                $rows[] = $this->detailRow($group, $subtotal, $total, 'subtotal');
            }
            foreach ($options as $option) {
                $rows[] = $this->detailRow($option, $counts[$option], $total, $group === '' ? 'option' : 'child');
            }
        }
        $rows[] = $this->detailRow('Total Temuan', $total, $total, 'total');

        return $rows;
    }

    private function detailRow(string $label, int $count, int $total, string $type): array
    {
        return [
            'label' => $label,
            'count' => $count,
            'rate' => $this->ratio($count, $total),
            'type' => $type,
        ];
    }

    private function ratio(int $count, int $total): ?float
    {
        return $total > 0 ? $count / $total : null;
    }
}
