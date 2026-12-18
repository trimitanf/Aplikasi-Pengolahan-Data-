<?php

namespace App\Services\Penandaan;

use App\Models\DataMentahPenandaan;
use App\Models\DatasetPenandaan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class PenandaanDashboardService
{
    public const MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private const STAGES = [
        'Pengawasan → Kirim UPT' => ['tanggal_pengawasan', 'tanggal_kirim_upt'],
        'Kirim UPT → Operator ke SPV' => ['tanggal_kirim_upt', 'tanggal_operator_ke_spv'],
        'Operator ke SPV → Laporan selesai' => ['tanggal_operator_ke_spv', 'tanggal_penyelesaian_laporan'],
    ];

    public const DETAIL_PAGE_SIZE = 20;

    public function summarize(User $user, array $filters): array
    {
        $query = DataMentahPenandaan::query()
            ->select(['id', 'dataset_penandaan_id', 'payload', 'rincian_tmk', 'upt', 'nama_produk', 'nomor_izin_edar', 'hasil_evaluasi_sipt', 'kesimpulan_pusat'])
            ->whereHas('dataset', fn ($query) => $query->visibleTo($user)->where('status', '!=', 'Gagal'))
            ->with('dataset:id,nama_file_asli,komoditi,periode_tahun,periode_bulan');

        $choices = ['tahun' => [], 'periode' => [], 'komoditi' => array_diff_key(DatasetPenandaan::COMMODITIES, ['SEMUA' => true]), 'upt' => DataMentahPenandaan::uptOptions(), 'metode' => []];
        if (isset($filters['upt'])) {
            $filters['upt'] = DataMentahPenandaan::uptKey($filters['upt']);
        }
        foreach (self::MONTHS as $month => $label) {
            $choices['periode'][sprintf('%02d', $month)] = $label;
        }
        $choices['asal_produk'] = ['lokal' => 'Lokal', 'impor' => 'Impor'];
        $summary = ['total' => 0, 'mk' => 0, 'tmk' => 0, 'unknown' => 0, 'pending' => 0, 'openReports' => 0];
        $byCommodity = array_fill_keys(array_keys($choices['komoditi']), [
            'total' => 0, 'mk' => 0, 'tmk' => 0, 'other' => 0,
        ]);
        $byOrigin = array_fill_keys(array_keys($choices['komoditi']),
            array_fill_keys(array_keys($choices['asal_produk']), [
                'total' => 0, 'mk' => 0, 'tmk' => 0, 'other' => 0,
            ]));
        $tmkByCommodity = array_fill_keys(['OBA', 'SK', 'OK'], [
            'total' => 0, 'mayor' => 0, 'minor' => 0, 'online' => 0, 'offline' => 0, 'tie' => 0,
        ]);
        $originMax = 0;
        $matrix = ['MK' => ['MK' => 0, 'TMK' => 0], 'TMK' => ['MK' => 0, 'TMK' => 0]];
        $trend = [];
        $categories = [];
        $findings = array_fill_keys(DataMentahPenandaan::rincianTmkOptions(), 0);
        $findingBreakdown = array_fill_keys(array_keys($findings), [
            'OBA' => 0, 'OK' => 0, 'SK' => 0, 'SEMUA' => 0,
        ]);
        $missingFindings = 0;
        $durations = array_fill_keys(array_keys(self::STAGES), []);
        $details = [];
        $detailTotal = 0;
        $detailOffset = (($filters['kategori_page'] ?? 1) - 1) * self::DETAIL_PAGE_SIZE;

        $aliases = \Illuminate\Support\Facades\DB::table('penandaan_categories')->pluck('kategori', 'alias');
        foreach ($query->lazyByIdDesc() as $row) {
            if ($row->dataset === null) {
                continue;
            }

            $period = $this->period($row);
            $commodity = $row->dataset->resolvedCommodityCode();
            $upt = $this->text($row->sourceValue('upt')) ?: 'UPT belum tercatat';
            $method = match (Str::lower($this->text($row->sourceValue('metode_pengambilan_sampel')))) {
                'online' => 'Online',
                'offline' => 'Offline',
                default => 'Metode belum tercatat',
            };
            $dimensions = [
                'tahun' => [substr($period, 0, 4), substr($period, 0, 4)],
                'periode' => [substr($period, -2), self::MONTHS[(int) substr($period, -2)] ?? $period],
                'upt' => [Str::lower($upt), $upt],
                'metode' => [Str::lower($method), $method],
            ];
            $matches = ! isset($filters['komoditi']) || $filters['komoditi'] === $commodity;
            foreach ($dimensions as $field => [$key, $label]) {
                $choices[$field][$key] ??= $label;
                if (isset($filters[$field]) && (string) $filters[$field] !== (string) $key) {
                    $matches = false;
                }
            }
            $origin = Str::lower(trim($row->sourceValue('jenis') ?? ''));
            if (isset($filters['asal_produk']) && $origin !== $filters['asal_produk']) {
                continue;
            }
            if (! $matches) {
                continue;
            }

            $uptResult = $row->sourceConclusion('kesimpulan_upt');
            $centralResult = $row->sourceConclusion('kesimpulan_pusat');
            $dates = [];
            foreach (['tanggal_pengawasan', 'tanggal_kirim_upt', 'tanggal_operator_ke_spv', 'tanggal_penyelesaian_laporan'] as $key) {
                $dates[$key] = $this->date($row->sourceValue($key));
            }

            if (isset($byCommodity[$commodity])) {
                $status = match ($centralResult) {
                    'MK' => 'mk',
                    'TMK' => 'tmk',
                    default => 'other',
                };
                $byCommodity[$commodity]['total']++;
                $byCommodity[$commodity][$status]++;
                if (isset($byOrigin[$commodity][$origin])) {
                    $byOrigin[$commodity][$origin]['total']++;
                    $byOrigin[$commodity][$origin][$status]++;
                    $originMax = max($originMax, $byOrigin[$commodity][$origin]['total']);
                }
            }
            $summary['total']++;
            $summary[strtolower($centralResult)]++;
            $summary['openReports'] += (int) ($dates['tanggal_penyelesaian_laporan'] === null);

            $trend[$period] ??= ['MK' => 0, 'TMK' => 0, 'pending' => 0, 'unknown' => 0];
            $trend[$period][$centralResult]++;
            if (isset($matrix[$uptResult][$centralResult])) {
                $matrix[$uptResult][$centralResult]++;
            }

            foreach (self::STAGES as $stage => [$startKey, $endKey]) {
                $start = $dates[$startKey];
                $end = $dates[$endKey];
                if ($start && $end && $end >= $start) {
                    $days = (int) $start->diffInDays($end);
                    $durations[$stage][$days] = ($durations[$stage][$days] ?? 0) + 1;
                }
            }

            if ($centralResult === 'TMK') {
                $label = $this->text($row->sourceValue('kategori_tmk'));
                $label = $aliases[Str::lower(Str::squish($label))] ?? $label;
                $label = $label === '' || $label === '-' ? 'Kategori belum tercatat' : $label;
                if (isset($tmkByCommodity[$commodity])) {
                    ['severity' => $severity, 'tie' => $isTie] = PenandaanTmkCategory::classify($label);
                    $tmkByCommodity[$commodity]['total']++;
                    if ($severity !== null) {
                        $tmkByCommodity[$commodity][$severity]++;
                    }
                    if ($method === 'Online' || $method === 'Offline') {
                        $tmkByCommodity[$commodity][Str::lower($method)]++;
                    }
                    $tmkByCommodity[$commodity]['tie'] += (int) $isTie;
                }

                $category = Str::lower($label);
                $categories[$category] ??= ['key' => $category, 'label' => $label, 'count' => 0];
                $categories[$category]['count']++;

                $selected = array_intersect_key($findings, array_flip($row->rincian_tmk ?? []));
                if (! $selected) {
                    $missingFindings++;
                }
                foreach (array_keys($selected) as $finding) {
                    $findings[$finding]++;
                    $findingBreakdown[$finding][$commodity]++;
                }

                $matchesDetail = isset($filters['rincian_tmk'])
                    ? isset($selected[$filters['rincian_tmk']])
                    : ($filters['kategori_tmk'] ?? null) === $category;
                if ($matchesDetail) {
                    if ($detailTotal >= $detailOffset && count($details) < self::DETAIL_PAGE_SIZE) {
                        $details[] = $row;
                    }
                    $detailTotal++;
                }
            }
        }

        $years = DatasetPenandaan::yearOptions($choices['tahun']);
        $choices['tahun'] = $years->combine($years)->all();
        natcasesort($choices['upt']);
        ksort($trend);
        $categories = array_values($categories);
        usort($categories, fn ($a, $b) => ($b['count'] <=> $a['count']) ?: strcasecmp($a['label'], $b['label']));

        return [
            'choices' => $choices,
            'summary' => $summary,
            'originMax' => $originMax,
            'tmkByCommodity' => $tmkByCommodity,
            'byOrigin' => array_map(fn ($origins) => array_map(fn ($counts) => [
                ...$counts, 'percentages' => $this->percentages($counts),
            ], $origins), $byOrigin),
            'byCommodity' => array_map(fn ($counts) => [
                ...$counts, 'percentages' => $this->percentages($counts),
            ], $byCommodity),
            'percentages' => $this->percentages($summary),
            'trend' => $trend,
            'trendLabels' => array_map($this->periodLabel(...), array_keys($trend)),
            'categories' => $categories,
            'findings' => $this->findingRows($findings),
            'findingBreakdown' => $findingBreakdown,
            'findingTotal' => array_sum($findings),
            'missingFindings' => $missingFindings,
            'matrix' => $matrix,
            'durations' => array_map($this->median(...), $durations),
            'details' => $details,
            'detailTotal' => $detailTotal,
        ];
    }

    private function findingRows(array $counts): array
    {
        if (! $counts) {
            return [];
        }

        arsort($counts);
        $total = array_sum($counts);
        $rows = [];
        $remainders = [];
        if ($total === 0) {
            return array_fill_keys(array_keys($counts), ['count' => 0, 'basisPoints' => 0]);
        }
        $remaining = 10000;
        foreach ($counts as $label => $count) {
            $units = intdiv($count * 10000, $total);
            $remaining -= $units;
            $remainders[$label] = ($count * 10000) % $total;
            $rows[$label] = ['count' => $count, 'basisPoints' => $units];
        }

        // Allocate the remaining hundredths to the largest remainders for an exact 100%.
        arsort($remainders);
        foreach (array_slice(array_keys($remainders), 0, $remaining) as $label) {
            $rows[$label]['basisPoints']++;
        }

        return $rows;
    }

    private function percentages(array $summary): array
    {
        if (! $summary['total']) {
            return ['total' => null, 'mk' => null, 'tmk' => null, 'other' => null];
        }

        // Use hundredths of a percent so rounding both cards cannot produce 100.01%.
        $units = fn (int $count) => (int) round(10000 * $count / $summary['total']);
        $mk = min(10000, $units($summary['mk']));
        $tmk = min(10000 - $mk, $units($summary['tmk']));

        return ['total' => 100, 'mk' => $mk / 100, 'tmk' => $tmk / 100, 'other' => (10000 - $mk - $tmk) / 100];
    }

    private function period(DataMentahPenandaan $row): string
    {
        [$year, $month] = self::budgetPeriod($this->text($row->sourceValue('bulan_anggaran')));

        return sprintf('%04d-%02d', $year ?? $row->dataset->periode_tahun, $month ?? $row->dataset->periode_bulan);
    }

    public static function budgetPeriod(string $budget): array
    {
        if (preg_match('/^(\p{L}+|\d{1,2})(?:\s+(\d{4}))?$/u', $budget, $match)) {
            $month = ctype_digit($match[1]) ? (int) $match[1] : self::month($match[1]);
            if (isset(self::MONTHS[$month])) {
                return [isset($match[2]) ? (int) $match[2] : null, $month];
            }
        } elseif (preg_match('/^(\d{4})[-\/](0?[1-9]|1[0-2])$/', $budget, $match)) {
            return [(int) $match[1], (int) $match[2]];
        }

        return [null, null];
    }

    private function periodLabel(string $period): string
    {
        [$year, $month] = explode('-', $period);

        return isset(self::MONTHS[(int) $month]) ? self::MONTHS[(int) $month].' '.$year : $period;
    }

    private static function month(string $name): int
    {
        $name = Str::lower($name);
        foreach (self::MONTHS as $number => $label) {
            if (in_array($name, [Str::lower($label), Str::lower(substr($label, 0, 3))], true)) {
                return $number;
            }
        }

        return match ($name) {
            'march' => 3, 'may' => 5, 'june' => 6, 'july' => 7,
            'aug', 'august' => 8, 'oct', 'october' => 10, 'dec', 'december' => 12,
            'january' => 1, 'february' => 2,
            default => 0,
        };
    }

    private function date(?string $source): ?CarbonImmutable
    {
        $parts = preg_split('/\s+(?:[-–—]|s\.?d\.?)\s+/iu', $this->text($source));
        $value = end($parts);
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})\b/', $value, $match)) {
            [, $year, $month, $day] = $match;
        } elseif (preg_match('/^(\d{1,2})[-\/ .]+(\d{1,2}|\p{L}+)[-\/ .]+(\d{4})\b/u', $value, $match)) {
            [, $day, $month, $year] = $match;
        } else {
            return null;
        }
        $month = ctype_digit($month) ? (int) $month : self::month($month);

        return checkdate($month, (int) $day, (int) $year)
            ? CarbonImmutable::createMidnightDate((int) $year, $month, (int) $day, 'UTC')
            : null;
    }

    private function median(array $counts): array
    {
        $total = array_sum($counts);
        if ($total === 0) {
            return ['value' => null, 'count' => 0];
        }

        ksort($counts, SORT_NUMERIC);
        $lower = intdiv($total + 1, 2);
        $upper = intdiv($total + 2, 2);
        $accumulated = 0;
        $first = null;
        foreach ($counts as $days => $count) {
            $accumulated += $count;
            if ($accumulated >= $lower) {
                $first ??= $days;
            }
            if ($accumulated >= $upper) {
                break;
            }
        }

        return ['value' => ($first + $days) / 2, 'count' => $total];
    }

    private function text(?string $value): string
    {
        $value ??= '';

        return trim(preg_replace('/[\s\p{Z}]+/u', ' ', $value) ?? $value);
    }
}
