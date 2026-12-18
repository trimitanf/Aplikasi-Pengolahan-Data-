<?php

namespace App\Services\Penandaan;

use Illuminate\Support\Str;

class PenandaanTmkCategory
{
    /** @return array{severity: ?string, tie: bool} */
    public static function classify(string $category): array
    {
        $category = Str::lower(Str::squish($category));
        $isTie = preg_match('/^(?:(?:produk|tmk) )?(?:tie|tanpa izin edar)\b/u', $category) === 1;
        $severity = match (true) {
            $isTie, in_array($category, ['mayor', 'tmk mayor', 'mayorr', 'mayore', 'kritis', 'tmk kritis'], true) => 'mayor',
            in_array($category, ['minor', 'tmk minor'], true) => 'minor',
            default => null,
        };

        return ['severity' => $severity, 'tie' => $isTie];
    }
}
