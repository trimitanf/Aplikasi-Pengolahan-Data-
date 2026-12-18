<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DatasetPenandaan extends Model
{
    use HasFactory, SoftDeletes;

    public const COMMODITIES = [
        'OBA' => 'Obat Bahan Alam (OBA)',
        'OK' => 'Obat Kuasi (OK)',
        'SK' => 'Suplemen Kesehatan (SK)',
        'SEMUA' => 'Semua Komoditi',
    ];

    public function commodityName(): string
    {
        return self::COMMODITIES[$this->komoditi === 'OT' ? 'OBA' : $this->komoditi] ?? $this->komoditi;
    }

    public function resolvedCommodityCode(): string
    {
        $code = $this->komoditi;
        if ($code === 'SEMUA' && preg_match('/^Daftar Laporan Pengawasan Penandaan\s+(OBA|OT|OK|SK)\b/i', $this->nama_file_asli, $match)) {
            $code = strtoupper($match[1]);
        }

        return match ($code) {
            'OBA', 'OK', 'SK' => $code,
            'OT' => 'OBA',
            default => 'SEMUA',
        };
    }

    protected $table = 'datasets_penandaan';

    protected $fillable = [
        'nama_file_asli',
        'path_file',
        'komoditi',
        'periode_tahun',
        'periode_bulan',
        'periode_mulai',
        'periode_akhir',
        'jumlah_baris',
        'jumlah_menunggu_evaluasi',
        'status',
        'catatan',
        'uploaded_by',
        'uploaded_at',
        'finalized_at',
    ];

    protected $casts = [
        'periode_tahun' => 'integer',
        'periode_bulan' => 'integer',
        'periode_mulai' => 'date',
        'periode_akhir' => 'date',
        'jumlah_baris' => 'integer',
        'jumlah_menunggu_evaluasi' => 'integer',
        'uploaded_at' => 'datetime',
        'finalized_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(function (DatasetPenandaan $dataset) {
            if ($dataset->isForceDeleting()) {
                $dataset->dataMentah()->withTrashed()->forceDelete();
                $dataset->dataPenandaan()->withTrashed()->forceDelete();
            } else {
                $dataset->dataMentah()->delete();
                $dataset->dataPenandaan()->delete();
            }
        });

        static::restoring(function (DatasetPenandaan $dataset) {
            $dataset->dataMentah()->withTrashed()->restore();
            $dataset->dataPenandaan()->withTrashed()->restore();
        });
    }

    public static function yearOptions(iterable $years): \Illuminate\Support\Collection
    {
        $current = today()->year;

        return collect($years)->concat(range($current, $current - 4))
            ->filter()->map(fn ($year) => (int) $year)->unique()->sortDesc()->values();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->when(! $user->canManagePenandaan(), fn (Builder $query) => $query->where('uploaded_by', $user->id));
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function dataMentah(): HasMany
    {
        return $this->hasMany(DataMentahPenandaan::class, 'dataset_penandaan_id');
    }

    public function dataPenandaan(): HasMany
    {
        return $this->hasMany(DataPenandaan::class, 'dataset_penandaan_id');
    }

    public function isFinal(): bool
    {
        return $this->status === 'Final';
    }

    public function canBeEditedBy(?User $user): bool
    {
        if (! $user || $this->isFinal()) {
            return false;
        }

        if ($user->canManagePenandaan()) {
            return true;
        }

        return $user->isEvaluatorPenandaan() && (int) $this->uploaded_by === (int) $user->id;
    }
}
