<?php

namespace App\Models;

use App\Casts\DateOnlyCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WeeklyEntry extends Model
{
    protected $fillable = [
        'material_id',
        'minggu_ke',
        'tanggal',
        'stok_awal',
        'penerimaan',
        'terbuang',
        'alasan_terbuang',
        'stok_akhir',
        'pemakaian',
        'selisih_flag',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'minggu_ke' => 'integer',
            'tanggal' => DateOnlyCast::class,
            'stok_awal' => 'float',
            'penerimaan' => 'float',
            'terbuang' => 'float',
            'stok_akhir' => 'float',
            'pemakaian' => 'float',
            'selisih_flag' => 'boolean',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adjustmentRequest(): HasOne
    {
        return $this->hasOne(AdjustmentRequest::class);
    }
}
