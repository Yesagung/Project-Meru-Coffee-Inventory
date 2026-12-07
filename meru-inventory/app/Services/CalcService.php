<?php

namespace App\Services;

use App\Models\CalcResult;
use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\SpecialDay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CalcService
{
    public const MIN_DAYS_REQUIRED = 7;

    public static function recalculate(string $bulan): int
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            throw new \InvalidArgumentException('Format bulan harus YYYY-MM.');
        }

        $start = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $bulan)->endOfMonth()->toDateString();

        $specialDates = SpecialDay::query()
            ->whereBetween('tanggal', [$start, $end])
            ->pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->all();

        $materials = Material::query()
            ->where('is_kritis', true)
            ->whereNotNull('lead_time_hari')
            ->get();

        $calculatedCount = 0;

        DB::transaction(function () use ($materials, $bulan, $start, $end, $specialDates, &$calculatedCount) {
            $now = now();

            foreach ($materials as $material) {
                $entries = DailyEntry::query()
                    ->where('material_id', $material->id)
                    ->whereBetween('tanggal', [$start, $end])
                    ->orderBy('tanggal')
                    ->get();

                if ($entries->count() < self::MIN_DAYS_REQUIRED) {
                    CalcResult::query()
                        ->where('material_id', $material->id)
                        ->where('bulan', $bulan)
                        ->delete();

                    continue;
                }

                $usagesA = $entries->map(fn (DailyEntry $e) => (float) $e->pemakaian)->all();
                $resA = SsRopCalculator::compute($usagesA, (int) $material->lead_time_hari);

                CalcResult::query()->updateOrCreate(
                    [
                        'material_id' => $material->id,
                        'bulan' => $bulan,
                        'versi' => 'A',
                    ],
                    [
                        'n_hari' => $resA['n'],
                        'd_rata' => round($resA['dAvg'], 6),
                        'd_maks' => round($resA['dMax'], 3),
                        'lead_time' => (int) $material->lead_time_hari,
                        'ss' => round($resA['ss'], 6),
                        'rop' => round($resA['rop'], 6),
                        'dihitung_pada' => $now,
                    ]
                );

                $entriesB = $entries->reject(
                    fn (DailyEntry $e) => in_array($e->tanggal->toDateString(), $specialDates, true)
                );

                if ($entriesB->isNotEmpty()) {
                    $usagesB = $entriesB->map(fn (DailyEntry $e) => (float) $e->pemakaian)->all();
                    $resB = SsRopCalculator::compute($usagesB, (int) $material->lead_time_hari);

                    CalcResult::query()->updateOrCreate(
                        [
                            'material_id' => $material->id,
                            'bulan' => $bulan,
                            'versi' => 'B',
                        ],
                        [
                            'n_hari' => $resB['n'],
                            'd_rata' => round($resB['dAvg'], 6),
                            'd_maks' => round($resB['dMax'], 3),
                            'lead_time' => (int) $material->lead_time_hari,
                            'ss' => round($resB['ss'], 6),
                            'rop' => round($resB['rop'], 6),
                            'dihitung_pada' => $now,
                        ]
                    );
                }

                $calculatedCount++;
            }
        });

        return $calculatedCount;
    }
}
