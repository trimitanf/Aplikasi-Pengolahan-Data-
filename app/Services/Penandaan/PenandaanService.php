<?php

namespace App\Services\Penandaan;

use App\Models\DataMentahPenandaan;
use App\Models\DatasetPenandaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class PenandaanService
{
    public const BINARY_CODES = [1 => 1, 2 => 0];

    public const EVALUATION_HEADERS = ['Hasil Evaluasi', 'Kualitas Laporan', 'Ketepatan Waktu', 'Rincian TMK', 'Evaluator', 'Waktu'];

    public const EVALUATION_OPTIONS = [
        'hasil_evaluasi' => [1 => 'Sesuai', 2 => 'Tidak Sesuai'],
        'kualitas_laporan' => [1 => 'Lengkap & Benar', 2 => 'Tidak Lengkap'],
        'ketepatan_waktu' => [1 => 'Tepat Waktu', 2 => 'Tidak Tepat Waktu'],
    ];

    public function __construct(private PenandaanDatasetReader $reader) {}

    public static function standardizedEvaluation(DataMentahPenandaan $row): array
    {
        $result = [];
        foreach (array_keys(self::EVALUATION_OPTIONS) as $field) {
            $result[$field] = self::BINARY_CODES[$row->{$field}] ?? null;
        }

        return $result;
    }

    public function import(UploadedFile $file, string $period, User $user, string $commodity = 'SEMUA'): DatasetPenandaan
    {
        try {
            $samples = $this->reader->read($file->getPathname());
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        // Older clients still submit YYYY-MM. The year-only form uses the SIPT reporting month.
        if ($period === 'all' || strlen($period) === 4) {
            $reportYear = $period === 'all' ? null : (int) $period;
            $month = null;
            foreach ($samples as $line => $sample) {
                [$year, $value] = PenandaanDashboardService::budgetPeriod(trim($sample['bulan_anggaran'] ?? ''));
                $reportYear ??= $year;
                if ($year !== null && $year !== $reportYear) {
                    throw ValidationException::withMessages(['periode' => "Tahun pada baris {$line} berbeda dari tahun dataset. Gunakan satu periode per berkas."]);
                }
                if ($value !== null && $month !== null && $month !== $value) {
                    throw ValidationException::withMessages(['file' => 'Unggah satu berkas per bulan anggaran agar rekap bulanan sesuai.']);
                }
                $month ??= $value;
            }
            if ($month === null) {
                throw ValidationException::withMessages(['file' => 'Bulan Anggaran tidak terbaca. Gunakan nama atau nomor bulan pada berkas SIPT.']);
            }
            if ($reportYear === null) {
                throw ValidationException::withMessages(['periode' => 'Tahun tidak tercantum pada Bulan Anggaran. Pilih tahun berkas secara manual.']);
            }
            $period = sprintf('%04d-%02d', $reportYear, $month);
        }

        $path = $file->store('datasets/penandaan', 'private');
        if (! $path) {
            throw ValidationException::withMessages(['file' => 'File dataset gagal disimpan.']);
        }

        try {
            return DB::transaction(function () use ($file, $path, $period, $samples, $user, $commodity) {
                [$year, $month] = explode('-', $period);
                $now = now();
                $dataset = DatasetPenandaan::create([
                    'nama_file_asli' => $file->getClientOriginalName(),
                    'path_file' => $path,
                    'komoditi' => $commodity,
                    'periode_tahun' => $year,
                    'periode_bulan' => $month,
                    'jumlah_baris' => count($samples),
                    'jumlah_menunggu_evaluasi' => count($samples),
                    'uploaded_by' => $user->id,
                    'uploaded_at' => $now,
                    'status' => 'Diproses',
                ]);

                $summaryFields = [
                    'upt' => 'upt',
                    'nama_produk' => 'nama_sampel',
                    'bentuk_sediaan' => 'bentuk_sediaan',
                    'nomor_izin_edar' => 'nie',
                    'pendaftar' => 'pendaftar',
                    'hasil_evaluasi_sipt' => 'kesimpulan_upt',
                    'kesimpulan_pusat' => 'kesimpulan_pusat',
                ];

                foreach (array_chunk(array_keys($samples), 75) as $lines) {
                    $records = [];
                    foreach ($lines as $line) {
                        $sample = $samples[$line];
                        $record = [
                            'dataset_penandaan_id' => $dataset->id,
                            'baris_ke' => $line,
                            'payload' => json_encode($sample, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        foreach ($summaryFields as $field => $column) {
                            $value = $sample[$column];
                            $record[$field] = $value === null ? null : mb_substr($value, 0, 255);
                        }
                        $records[] = $record;
                    }
                    $dataset->dataMentah()->insert($records);
                }

                return $dataset;
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($path);

            throw $exception;
        }
    }
}
