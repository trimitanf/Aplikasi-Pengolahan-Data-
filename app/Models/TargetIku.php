<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TargetIku extends Model
{
    use HasFactory;

    protected $table = 'target_iku';

    protected $fillable = [
        'tahun',
        'kelompok',
        'target',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'target' => 'float',
        ];
    }

    /**
     * Ambil target IKU untuk tahun dan kelompok tertentu dengan fallback tahun sebelumnya / terbaru / default resmi.
     */
    public static function resolveTarget(int $tahun, string $kelompok, float $default): float
    {
        $record = static::where('tahun', $tahun)->where('kelompok', $kelompok)->first()
            ?? static::where('kelompok', $kelompok)->where('tahun', '<=', $tahun)->orderByDesc('tahun')->first()
            ?? static::where('kelompok', $kelompok)->latest('tahun')->first();

        return $record ? (float) $record->target : $default;
    }
}
