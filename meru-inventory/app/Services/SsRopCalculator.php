<?php

namespace App\Services;

use InvalidArgumentException;

final class SsRopCalculator
{
    /**
     * @param  float[]  $usages  pemakaian harian satu bulan
     * @return array{n: int, dAvg: float, dMax: float, ss: float, rop: float}
     */
    public static function compute(array $usages, int $leadTime): array
    {
        $n = count($usages);
        if ($n === 0) {
            throw new InvalidArgumentException('Data pemakaian harian tidak boleh kosong.');
        }

        $dAvg = array_sum($usages) / $n;
        $dMax = max($usages);
        $ss = ($dMax - $dAvg) * $leadTime;
        $rop = ($dAvg * $leadTime) + $ss;

        return compact('n', 'dAvg', 'dMax', 'ss', 'rop');
    }
}
