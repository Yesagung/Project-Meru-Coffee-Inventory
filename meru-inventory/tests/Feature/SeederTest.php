<?php

namespace Tests\Feature;

use App\Models\CalcResult;
use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\SpecialDay;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_exact_master_and_october_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertSame(54, Material::count());
        $this->assertSame(11, Material::where('is_kritis', true)->count());
        $this->assertSame(43, Material::where('is_kritis', false)->count());

        $this->assertNull(Material::where('nama', 'Sosis Kecil')->first());
        $this->assertNull(Material::where('nama', 'Taro')->first());
        $this->assertNull(Material::where('nama', 'Hazelnut')->first());
        $this->assertNotNull(Material::where('nama', 'Air Mineral')->first());

        $telur = Material::where('nama', 'Telur')->firstOrFail();
        $this->assertEquals(16, $telur->konversi_ke_satuan_catat);

        $this->assertSame(341, DailyEntry::count());
        $this->assertTrue(SpecialDay::where('tanggal', '2026-10-25')->exists());
        $this->assertSame(22, CalcResult::where('bulan', '2026-10')->count());

        // Verify stored CalcResult values against expected CSV
        $expHandle = fopen(database_path('seed-data/expected_ss_rop_october_2026.csv'), 'r');
        $header = fgetcsv($expHandle);
        $col = array_flip($header);

        while (($row = fgetcsv($expHandle)) !== false) {
            $material = Material::where('nama', trim($row[$col['bahan']]))->firstOrFail();
            $resA = CalcResult::where('material_id', $material->id)->where('bulan', '2026-10')->where('versi', 'A')->firstOrFail();
            $resB = CalcResult::where('material_id', $material->id)->where('bulan', '2026-10')->where('versi', 'B')->firstOrFail();

            $this->assertSame(31, $resA->n_hari);
            $this->assertEqualsWithDelta((float) $row[$col['A_SS']], $resA->ss, 0.001);
            $this->assertEqualsWithDelta((float) $row[$col['A_ROP']], $resA->rop, 0.001);

            $this->assertSame(30, $resB->n_hari);
            $this->assertEqualsWithDelta((float) $row[$col['B_SS']], $resB->ss, 0.001);
            $this->assertEqualsWithDelta((float) $row[$col['B_ROP']], $resB->rop, 0.001);
        }
        fclose($expHandle);
    }
}
