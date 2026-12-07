<?php

namespace App\Models;

use App\Casts\DateOnlyCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustment extends Model
{
    protected $fillable = [
        'material_id',
        'tanggal',
        'jumlah',
        'adjustment_request_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => DateOnlyCast::class,
            'jumlah' => 'float',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function adjustmentRequest(): BelongsTo
    {
        return $this->belongsTo(AdjustmentRequest::class);
    }
}
