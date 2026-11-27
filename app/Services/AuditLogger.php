<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AuditLogger
{
    /**
     * Catat aktivitas penting sistem ke tabel audit_logs.
     */
    public static function log(
        string $action,
        string $description,
        string $module = 'system',
        ?Model $target = null,
        array $metadata = [],
        ?int $userId = null,
        ?string $username = null
    ): void {
        try {
            $user = Auth::user();
            $request = app()->bound('request') ? request() : null;

            AuditLog::create([
                'user_id' => $userId ?? $user?->id,
                'username' => $username ?? $user?->username,
                'action' => $action,
                'module' => $module,
                'target_type' => $target ? class_basename($target) : null,
                'target_id' => $target?->getKey(),
                'description' => $description,
                'metadata' => $metadata !== [] ? $metadata : null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? substr((string) $request->userAgent(), 0, 500) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Jangan sampai kegagalan logging menggagalkan transaksi utama pengguna
        }
    }
}
