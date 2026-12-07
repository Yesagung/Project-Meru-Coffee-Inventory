<?php

namespace App\Models;

use App\Casts\DateOnlyCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opname extends Model
{
    protected $fillable = [
        'tanggal_jadwal',
        'tanggal_pelaksanaan',
        'kategori',
        'status',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_jadwal' => DateOnlyCast::class,
            'tanggal_pelaksanaan' => DateOnlyCast::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OpnameItem::class);
    }

    public function kategoriLabel(): string
    {
        return ucfirst($this->kategori);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'terjadwal' => 'Terjadwal',
            'selesai' => 'Selesai',
            'terlewat' => 'Terlewat',
            default => ucfirst((string) $this->status),
        };
    }
}
