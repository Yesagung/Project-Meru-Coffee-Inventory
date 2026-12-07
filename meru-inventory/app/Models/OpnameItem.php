<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OpnameItem extends Model
{
    protected $fillable = [
        'opname_id',
        'material_id',
        'stok_sistem',
        'stok_fisik',
        'selisih',
    ];

    protected function casts(): array
    {
        return [
            'stok_sistem' => 'float',
            'stok_fisik' => 'float',
            'selisih' => 'float',
        ];
    }

    public function opname(): BelongsTo
    {
        return $this->belongsTo(Opname::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function adjustmentRequest(): HasOne
    {
        return $this->hasOne(AdjustmentRequest::class);
    }
}
