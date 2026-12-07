<?php

namespace App\Services;

use App\Models\AdjustmentRequest;
use App\Models\OpnameItem;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Models\WeeklyEntry;
use Illuminate\Support\Facades\DB;

class AdjustmentService
{
    public static function submitFromOpnameItem(OpnameItem $item, string $alasan, User $user): AdjustmentRequest
    {
        if (abs((float) $item->selisih) < 0.000001) {
            throw new \InvalidArgumentException('Tidak ada selisih pada item opname ini.');
        }

        $existing = AdjustmentRequest::query()
            ->where('opname_item_id', $item->id)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->first();

        if ($existing !== null) {
            throw new \InvalidArgumentException('Pengajuan penyesuaian untuk item opname ini sudah ada.');
        }

        return DB::transaction(function () use ($item, $alasan, $user) {
            $request = AdjustmentRequest::query()->create([
                'opname_item_id' => $item->id,
                'material_id' => $item->material_id,
                'selisih' => $item->selisih,
                'alasan' => $alasan,
                'status' => 'menunggu',
                'diajukan_oleh' => $user->id,
            ]);

            AuditService::log(
                'ajukan_penyesuaian',
                $request,
                null,
                $request->toArray(),
                null,
                null,
                $user->id
            );

            return $request;
        });
    }

    public static function submitFromWeeklyEntry(WeeklyEntry $entry, string $alasan, User $user): AdjustmentRequest
    {
        if (! $entry->selisih_flag || (float) $entry->pemakaian >= 0) {
            throw new \InvalidArgumentException('Entri mingguan ini tidak memiliki selisih negatif.');
        }

        $existing = AdjustmentRequest::query()
            ->where('weekly_entry_id', $entry->id)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->first();

        if ($existing !== null) {
            throw new \InvalidArgumentException('Pengajuan penyesuaian untuk entri mingguan ini sudah ada.');
        }

        $selisih = round(-((float) $entry->pemakaian), 3);

        return DB::transaction(function () use ($entry, $selisih, $alasan, $user) {
            $request = AdjustmentRequest::query()->create([
                'weekly_entry_id' => $entry->id,
                'material_id' => $entry->material_id,
                'selisih' => $selisih,
                'alasan' => $alasan,
                'status' => 'menunggu',
                'diajukan_oleh' => $user->id,
            ]);

            AuditService::log(
                'ajukan_penyesuaian',
                $request,
                null,
                $request->toArray(),
                null,
                null,
                $user->id
            );

            return $request;
        });
    }

    public static function decide(
        AdjustmentRequest $request,
        string $decision,
        ?string $catatan,
        User $owner
    ): AdjustmentRequest {
        if (! $owner->isOwner()) {
            throw new \RuntimeException('Hanya Owner yang dapat memutuskan pengajuan penyesuaian.');
        }

        if ($request->diajukan_oleh === $owner->id) {
            throw new \RuntimeException('Pengaju tidak dapat menyetujui pengajuannya sendiri.');
        }

        if ($request->status !== 'menunggu') {
            throw new \InvalidArgumentException('Pengajuan penyesuaian ini sudah diputuskan.');
        }

        if (! in_array($decision, ['disetujui', 'ditolak'], true)) {
            throw new \InvalidArgumentException('Keputusan tidak valid.');
        }

        return DB::transaction(function () use ($request, $decision, $catatan, $owner) {
            $oldData = $request->toArray();

            $request->update([
                'status' => $decision,
                'diputuskan_oleh' => $owner->id,
                'catatan_keputusan' => $catatan,
                'waktu_keputusan' => now(),
            ]);

            if ($decision === 'disetujui') {
                StockAdjustment::query()->create([
                    'material_id' => $request->material_id,
                    'tanggal' => now()->toDateString(),
                    'jumlah' => $request->selisih,
                    'adjustment_request_id' => $request->id,
                ]);
            }

            $fresh = $request->fresh();

            AuditService::log(
                $decision === 'disetujui' ? 'setujui_penyesuaian' : 'tolak_penyesuaian',
                $fresh,
                $oldData,
                $fresh->toArray(),
                null,
                null,
                $owner->id
            );

            return $fresh;
        });
    }
}
