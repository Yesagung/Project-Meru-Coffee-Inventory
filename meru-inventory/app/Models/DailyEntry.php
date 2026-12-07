<?php

namespace App\Models;

use App\Casts\DateOnlyCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyEntry extends Model
{
    protected $fillable = [
        'material_id',
        'tanggal',
        'stok_awal',
        'penerimaan',
        'terbuang',
        'alasan_terbuang',
        'pemakaian',
        'stok_akhir',
        'is_stok_kosong',
        'catatan',
        'is_import',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => DateOnlyCast::class,
            'stok_awal' => 'float',
            'penerimaan' => 'float',
            'terbuang' => 'float',
            'pemakaian' => 'float',
            'stok_akhir' => 'float',
            'is_stok_kosong' => 'boolean',
            'is_import' => 'boolean',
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
}
