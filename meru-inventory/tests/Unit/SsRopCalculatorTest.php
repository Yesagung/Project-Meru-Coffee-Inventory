<?php

namespace Tests\Unit;

use App\Services\SsRopCalculator;
use Tests\TestCase;

class SsRopCalculatorTest extends TestCase
{
    public function test_october_2026_calculations_match_expected_csv_for_version_a_and_b(): void
    {
        $dailyPath = database_path('seed-data/daily_october_2026.csv');
        $expectedPath = database_path('seed-data/expected_ss_rop_october_2026.csv');

        $usagesAll = [];
        $usagesNoEvent = [];

        $handle = fopen($dailyPath, 'r');
        $header = fgetcsv($handle);
        $col = array_flip($header);

        while (($row = fgetcsv($handle)) !== false) {
            $bahan = trim($row[$col['bahan']]);
            $val = (float) $row[$col['pemakaian_hitung']];
            $isEvent = trim($row[$col['hari_event']]) === '1';

            $usagesAll[$bahan][] = $val;
            if (! $isEvent) {
                $usagesNoEvent[$bahan][] = $val;
            }
        }
        fclose($handle);

        $expHandle = fopen($expectedPath, 'r');
        $expHeader = fgetcsv($expHandle);
        $expCol = array_flip($expHeader);

        $checked = 0;
        while (($row = fgetcsv($expHandle)) !== false) {
            $bahan = trim($row[$expCol['bahan']]);
            $leadTime = (int) $row[$expCol['L']];

            $resA = SsRopCalculator::compute($usagesAll[$bahan], $leadTime);
            $this->assertSame((int) $row[$expCol['A_n']], $resA['n'], "A_n mismatch for {$bahan}");
            $this->assertEqualsWithDelta((float) $row[$expCol['A_d_rata']], $resA['dAvg'], 0.001, "A_d_rata mismatch for {$bahan}");
            $this->assertEqualsWithDelta((float) $row[$expCol['A_d_maks']], $resA['dMax'], 0.001, "A_d_maks mismatch for {$bahan}");
            $this->assertEqualsWithDelta((float) $row[$expCol['A_SS']], $resA['ss'], 0.001, "A_SS mismatch for {$bahan}");
            $this->assertEqualsWithDelta((float) $row[$expCol['A_ROP']], $resA['rop'], 0.001, "A_ROP mismatch for {$bahan}");

            $resB = SsRopCalculator::compute($usagesNoEvent[$bahan], $leadTime);
            $this->assertSame((int) $row[$expCol['B_n']], $resB['n'], "B_n mismatch for {$bahan}");
            $this->assertEqualsWithDelta((float) $row[$expCol['B_d_rata']], $resB['dAvg'], 0.001, "B_d_rata mismatch for {$bahan}");
            $this->assertEqualsWithDelta((float) $row[$expCol['B_d_maks']], $resB['dMax'], 0.001, "B_d_maks mismatch for {$bahan}");
            $this->assertEqualsWithDelta((float) $row[$expCol['B_SS']], $resB['ss'], 0.001, "B_SS mismatch for {$bahan}");
            $this->assertEqualsWithDelta((float) $row[$expCol['B_ROP']], $resB['rop'], 0.001, "B_ROP mismatch for {$bahan}");

            $checked++;
        }
        fclose($expHandle);

        $this->assertSame(11, $checked);
    }
}
