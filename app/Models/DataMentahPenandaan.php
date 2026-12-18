<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DataMentahPenandaan extends Model
{
    use HasFactory, SoftDeletes;

    public const RINCIAN_TMK_GROUPS = [
        'Penandaan tidak lengkap / tidak sesuai' => [
            'Informasi bentuk sediaan',
            'Informasi produsen',
            'Informasi alamat produsen',
            'Informasi Importir',
            'Informasi alamat Importir',
            'Informasi kemasan isi/bobot',
            'Informasi No. Reg.',
            'Informasi No. batch/kode prod',
            'Informasi exp. date',
            'Informasi komposisi',
            'Informasi 2D Barcode / Kemasan Lama',
            'Informasi cara penggunaan',
            'Informasi cara penyimpanan',
            'Informasi peringatan',
        ],
        '' => [
            'Klaim tidak sesuai',
            'Tidak menggunakan bahasa Indonesia',
            'Penandaan tidak tercetak langsung',
            'NIE Lama',
            'Brosur tidak terdaftar',
            'TMK Gambar',
        ],
    ];

    protected $table = 'data_mentah_penandaan';

    protected $fillable = [
        'dataset_penandaan_id',
        'baris_ke',
        'upt',
        'nama_produk',
        'bentuk_sediaan',
        'nomor_izin_edar',
        'produsen',
        'pendaftar',
        'hasil_evaluasi_sipt',
        'kesimpulan_pusat',
        'payload',
        'evaluator_id',
        'hasil_evaluasi',
        'rincian_tmk',
        'waktu_evaluasi',
        'kualitas_laporan',
        'ketepatan_waktu',
        'kesesuaian_evaluasi',
    ];

    protected $casts = [
        'baris_ke' => 'integer',
        'payload' => 'array',
        'hasil_evaluasi' => 'integer',
        'rincian_tmk' => 'array',
        'waktu_evaluasi' => 'date',
        'waktu_pengerjaan' => 'datetime',
        'evaluator_id' => 'integer',
        'kualitas_laporan' => 'integer',
        'ketepatan_waktu' => 'integer',
        'kesesuaian_evaluasi' => 'integer',
    ];

    public static function rincianTmkOptions(): array
    {
        return array_merge(...array_values(self::RINCIAN_TMK_GROUPS));
    }

    public function sourceValue(string $key): ?string
    {
        $payload = $this->payload ?? [];
        if (array_key_exists($key, $payload)) {
            return $payload[$key];
        }

        return match ($key) {
            'no' => $this->baris_ke === null ? null : (string) $this->baris_ke,
            'nama_sampel' => $this->nama_produk,
            'nie' => $this->nomor_izin_edar,
            'kesimpulan_upt' => $this->hasil_evaluasi_sipt,
            'upt', 'bentuk_sediaan', 'pendaftar', 'kesimpulan_pusat' => $this->{$key},
            default => null,
        };
    }

    public function sourceConclusion(string $key): string
    {
        $source = $this->sourceValue($key) ?? '';
        $value = trim(preg_replace('/[\s\p{Z}]+/u', ' ', $source) ?? $source);

        return match (Str::lower($value)) {
            'mk', 'memenuhi ketentuan', 'mk (memenuhi ketentuan)' => 'MK',
            'tmk', 'tidak memenuhi ketentuan', 'tmk (tidak memenuhi ketentuan)' => 'TMK',
            '', '-' => 'pending',
            default => 'unknown',
        };
    }

    public function evaluationTimeLabel(): ?string
    {
        return $this->waktu_pengerjaan?->format('d/m/Y H:i:s') ?? $this->waktu_evaluasi?->format('d/m/Y');
    }

    public static function uptKey(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    /** Prefer master spelling, retaining unmatched names from accessible samples. */
    public static function uptOptions(iterable $sampleNames = []): array
    {
        $options = [];
        foreach ([Upt::orderBy('kode')->pluck('nama'), $sampleNames] as $names) {
            foreach ($names as $name) {
                $label = Str::squish($name);
                if ($label !== '') {
                    $options[Str::lower($label)] ??= $label;
                }
            }
        }
        natcasesort($options);

        return $options;
    }

    public function scopeFilterUpt(Builder $query, ?string $upt): Builder
    {
        if ($upt === null || $upt === '') {
            return $query;
        }

        return $query->whereRaw("LOWER(TRIM(REPLACE(upt, '  ', ' '))) = ?", [self::uptKey($upt)]);
    }

    public function scopeFilterSamples(Builder $query, array $filters): Builder
    {
        return $query->filterUpt($filters['upt'] ?? null)
            ->when($filters['evaluator'] ?? null, fn ($rows, $evaluator) => $rows->where('evaluator_id', $evaluator))
            ->when($filters['cari'] ?? null, function ($rows, $search) {
                $pattern = '%'.$search.'%';
                $rows->where(fn ($match) => $match
                    ->whereLike('nama_produk', $pattern)
                    ->orWhereLike('nomor_izin_edar', $pattern)
                    ->orWhereLike('upt', $pattern)
                    ->orWhereLike('payload->kode_sampel', $pattern));
            });
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(DatasetPenandaan::class, 'dataset_penandaan_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function dataPenandaan(): HasOne
    {
        return $this->hasOne(DataPenandaan::class, 'data_mentah_penandaan_id');
    }
}
