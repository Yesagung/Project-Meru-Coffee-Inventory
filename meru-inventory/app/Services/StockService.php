<?php

namespace App\Services;

use App\Models\CalcResult;
use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\WeeklyEntry;
use Carbon\Carbon;
use App\Models\SpecialDay;

class StockService
{
    public static function current(Material $material): float
    {
        $latestDaily = DailyEntry::query()
            ->where('material_id', $material->id)
            ->whereNotNull('stok_akhir')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        $latestWeekly = WeeklyEntry::query()
            ->where('material_id', $material->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        $latestEntry = self::pickLatestEntry($latestDaily, $latestWeekly, $material);

        if ($latestEntry === null) {
            return (float) StockAdjustment::query()
                ->where('material_id', $material->id)
                ->sum('jumlah');
        }

        $baseStock = self::entryClosingStock($latestEntry);
        $entryDate = $latestEntry->tanggal->toDateString();
        $entryCreatedAt = $latestEntry->created_at;

        $adjustments = (float) StockAdjustment::query()
            ->where('material_id', $material->id)
            ->where(function ($query) use ($entryDate, $entryCreatedAt) {
                $query->whereDate('tanggal', '>', $entryDate)
                    ->orWhere(function ($sub) use ($entryDate, $entryCreatedAt) {
                        $sub->whereDate('tanggal', '=', $entryDate)
                            ->where('created_at', '>=', $entryCreatedAt);
                    });
            })
            ->sum('jumlah');

        return round($baseStock + $adjustments, 3);
    }

    public static function stockBeforeDate(Material $material, string $tanggal): ?float
    {
        $latestDaily = DailyEntry::query()
            ->where('material_id', $material->id)
            ->whereNotNull('stok_akhir')
            ->whereDate('tanggal', '<', $tanggal)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        $latestWeekly = WeeklyEntry::query()
            ->where('material_id', $material->id)
            ->whereDate('tanggal', '<', $tanggal)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        $latestEntry = self::pickLatestEntry($latestDaily, $latestWeekly, $material);

        if ($latestEntry === null) {
            return null;
        }

        $baseStock = self::entryClosingStock($latestEntry);
        $entryDate = $latestEntry->tanggal->toDateString();
        $entryCreatedAt = $latestEntry->created_at;

        $adjustments = (float) StockAdjustment::query()
            ->where('material_id', $material->id)
            ->whereDate('tanggal', '<', $tanggal)
            ->where(function ($query) use ($entryDate, $entryCreatedAt) {
                $query->whereDate('tanggal', '>', $entryDate)
                    ->orWhere(function ($sub) use ($entryDate, $entryCreatedAt) {
                        $sub->whereDate('tanggal', '=', $entryDate)
                            ->where('created_at', '>=', $entryCreatedAt);
                    });
            })
            ->sum('jumlah');

        return round($baseStock + $adjustments, 3);
    }

    public static function activeRopFor(Material $material, ?string $versi = null): ?CalcResult
    {
        $versi ??= Setting::getValue('rop_versi', 'A') ?? 'A';

        $results = CalcResult::query()
            ->where('material_id', $material->id)
            ->where('versi', $versi)
            ->orderByDesc('bulan')
            ->get();

        foreach ($results as $result) {
            $month = Carbon::createFromFormat('Y-m', $result->bulan);
            $daysInMonth = $month->daysInMonth;

            $excludedSpecialDays = 0;
            if ($versi === 'B') {
                $excludedSpecialDays = SpecialDay::query()
                    ->whereBetween('tanggal', [
                        $month->copy()->startOfMonth()->toDateString(),
                        $month->copy()->endOfMonth()->toDateString(),
                    ])
                    ->count();
            }

            $expectedDays = max(1, $daysInMonth - $excludedSpecialDays);
            if ($result->n_hari >= $expectedDays) {
                return $result;
            }
        }

        return $results->first();
    }

    public static function warningStatus(float $stok, ?float $rop): string
    {
        if ($rop === null) {
            return 'belum_dihitung';
        }

        if (abs($stok - $rop) < 0.000001) {
            return 'waspada';
        }

        if ($stok < $rop) {
            return 'perlu_dipesan';
        }

        return 'aman';
    }

    public static function warningLabel(string $status): string
    {
        return match ($status) {
            'aman' => 'Aman',
            'waspada' => 'Waspada',
            'perlu_dipesan' => 'Perlu dipesan',
            default => 'Belum dihitung',
        };
    }

    private static function pickLatestEntry(?DailyEntry $daily, ?WeeklyEntry $weekly, Material $material): DailyEntry|WeeklyEntry|null
    {
        if ($daily === null) {
            return $weekly;
        }

        if ($weekly === null) {
            return $daily;
        }

        $dailyDate = $daily->tanggal->toDateString();
        $weeklyDate = $weekly->tanggal->toDateString();

        if ($dailyDate > $weeklyDate) {
            return $daily;
        }

        if ($weeklyDate > $dailyDate) {
            return $weekly;
        }

        return $material->mode_catat === 'harian' ? $daily : $weekly;
    }

    private static function entryClosingStock(DailyEntry|WeeklyEntry $entry): float
    {
        if ($entry instanceof WeeklyEntry && $entry->selisih_flag) {
            return (float) $entry->stok_awal + (float) $entry->penerimaan - (float) $entry->terbuang;
        }

        return (float) $entry->stok_akhir;
    }
}
