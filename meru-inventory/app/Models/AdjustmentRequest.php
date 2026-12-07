<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AdjustmentRequest extends Model
{
    protected $fillable = [
        'opname_item_id',
        'weekly_entry_id',
        'material_id',
        'selisih',
        'alasan',
        'status',
        'diajukan_oleh',
        'diputuskan_oleh',
        'catatan_keputusan',
        'waktu_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'selisih' => 'float',
            'waktu_keputusan' => 'datetime',
        ];
    }

    public function opnameItem(): BelongsTo
    {
        return $this->belongsTo(OpnameItem::class);
    }

    public function weeklyEntry(): BelongsTo
    {
        return $this->belongsTo(WeeklyEntry::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function stockAdjustment(): HasOne
    {
        return $this->hasOne(StockAdjustment::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }
}
