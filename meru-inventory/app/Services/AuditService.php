<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    public static function log(
        string $aksi,
        ?Model $model = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?string $tabel = null,
        ?int $recordId = null,
        ?int $userId = null
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $userId ?? Auth::id(),
            'aksi' => $aksi,
            'tabel' => $tabel ?? ($model?->getTable() ?? 'system'),
            'record_id' => $recordId ?? $model?->getKey(),
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
