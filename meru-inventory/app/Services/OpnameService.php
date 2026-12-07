<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Opname;
use App\Models\OpnameItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OpnameService
{
    public static function refreshOverdueStatuses(): int
    {
        return Opname::query()
            ->where('status', 'terjadwal')
            ->whereDate('tanggal_jadwal', '<', now()->toDateString())
            ->update(['status' => 'terlewat']);
    }

    /**
     * @param  array<int, float|string>  $physicalStocks  map of material_id => stok_fisik
     */
    public static function execute(Opname $opname, array $physicalStocks, User $user): Opname
    {
        return DB::transaction(function () use ($opname, $physicalStocks, $user) {
            $oldData = $opname->toArray();

            $materials = Material::query()
                ->where('kategori', $opname->kategori)
                ->where('is_active', true)
                ->orderBy('no')
                ->get();

            $itemsSummary = [];

            foreach ($materials as $material) {
                if (! array_key_exists($material->id, $physicalStocks)) {
                    throw new \InvalidArgumentException("Stok fisik untuk bahan {$material->nama} wajib diisi.");
                }

                $stokSistem = StockService::current($material);
                $stokFisik = round((float) $physicalStocks[$material->id], 3);
                $selisih = round($stokFisik - $stokSistem, 3);

                $item = OpnameItem::query()->updateOrCreate(
                    [
                        'opname_id' => $opname->id,
                        'material_id' => $material->id,
                    ],
                    [
                        'stok_sistem' => $stokSistem,
                        'stok_fisik' => $stokFisik,
                        'selisih' => $selisih,
                    ]
                );

                $itemsSummary[] = [
                    'material_id' => $material->id,
                    'stok_sistem' => $stokSistem,
                    'stok_fisik' => $stokFisik,
                    'selisih' => $selisih,
                    'opname_item_id' => $item->id,
                ];
            }

            $opname->update([
                'tanggal_pelaksanaan' => now()->toDateString(),
                'status' => 'selesai',
                'user_id' => $user->id,
            ]);

            AuditService::log(
                'pelaksanaan_opname',
                $opname,
                $oldData,
                array_merge($opname->fresh()->toArray(), ['items' => $itemsSummary]),
                null,
                null,
                $user->id
            );

            return $opname->fresh(['items.material']);
        });
    }
}
