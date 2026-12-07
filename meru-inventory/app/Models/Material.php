<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'no',
        'kategori',
        'kelompok',
        'nama',
        'is_kritis',
        'mode_catat',
        'satuan_beli',
        'isi_per_satuan_beli',
        'satuan_catat',
        'konversi_ke_satuan_catat',
        'pic_kategori',
        'lead_time_hari',
        'status_data',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'no' => 'integer',
            'is_kritis' => 'boolean',
            'konversi_ke_satuan_catat' => 'float',
            'lead_time_hari' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function dailyEntries(): HasMany
    {
        return $this->hasMany(DailyEntry::class);
    }

    public function weeklyEntries(): HasMany
    {
        return $this->hasMany(WeeklyEntry::class);
    }

    public function opnameItems(): HasMany
    {
        return $this->hasMany(OpnameItem::class);
    }

    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function adjustmentRequests(): HasMany
    {
        return $this->hasMany(AdjustmentRequest::class);
    }

    public function calcResults(): HasMany
    {
        return $this->hasMany(CalcResult::class);
    }

    public function hasTransactions(): bool
    {
        return $this->dailyEntries()->exists()
            || $this->weeklyEntries()->exists()
            || $this->opnameItems()->exists()
            || $this->stockAdjustments()->exists();
    }

    public function defaultInputMode(): string
    {
        return in_array($this->nama, config('meru.default_usage_input_materials', []), true)
            ? 'pemakaian'
            : 'stok_akhir';
    }

    public function picLabel(): string
    {
        return $this->pic_kategori === 'minuman' ? 'Barista' : 'Chef';
    }

    public function kategoriLabel(): string
    {
        return ucfirst($this->kategori);
    }
}
