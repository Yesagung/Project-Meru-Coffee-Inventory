<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalcResult extends Model
{
    protected $fillable = [
        'material_id',
        'bulan',
        'versi',
        'n_hari',
        'd_rata',
        'd_maks',
        'lead_time',
        'ss',
        'rop',
        'dihitung_pada',
    ];

    protected function casts(): array
    {
        return [
            'n_hari' => 'integer',
            'd_rata' => 'float',
            'd_maks' => 'float',
            'lead_time' => 'integer',
            'ss' => 'float',
            'rop' => 'float',
            'dihitung_pada' => 'datetime',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
