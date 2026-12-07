<?php

namespace Tests\Feature;

use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\User;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockEmptyAndWasteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, MaterialSeeder::class]);
    }

    public function test_stok_kosong_is_recorded_with_zero_usage_and_flagged_in_report(): void
    {
        $barista = User::where('username', 'barista1')->firstOrFail();
        $beans = Material::where('nama', 'Beans')->firstOrFail();
        $today = now()->toDateString();

        $this->actingAs($barista)
            ->post('/entri-harian', [
                'material_id' => $beans->id,
                'tanggal' => $today,
                'input_mode' => 'stok_akhir',
                'stok_awal' => 0,
                'penerimaan' => 0,
                'terbuang' => 0,
                'stok_akhir' => 0,
            ])
            ->assertRedirect();

        $entry = DailyEntry::where('material_id', $beans->id)->whereDate('tanggal', $today)->firstOrFail();
        $this->assertTrue($entry->is_stok_kosong);
        $this->assertEquals(0.0, $entry->pemakaian);

        $this->actingAs($barista)
            ->get('/laporan?bulan='.substr($today, 0, 7))
            ->assertOk()
            ->assertSee('Stok kosong');
    }

    public function test_waste_is_excluded_from_pemakaian(): void
    {
        $barista = User::where('username', 'barista1')->firstOrFail();
        $susu = Material::where('nama', 'Susu FM')->firstOrFail();
        $today = now()->toDateString();

        // stok_awal=10, penerimaan=0, terbuang=2, stok_akhir=5 -> pemakaian = 10 + 0 - 2 - 5 = 3 (NOT 5)
        $this->actingAs($barista)
            ->post('/entri-harian', [
                'material_id' => $susu->id,
                'tanggal' => $today,
                'input_mode' => 'stok_akhir',
                'stok_awal' => 10,
                'penerimaan' => 0,
                'terbuang' => 2,
                'alasan_terbuang' => 'Susu basi',
                'stok_akhir' => 5,
            ])
            ->assertRedirect();

        $entry = DailyEntry::where('material_id', $susu->id)->whereDate('tanggal', $today)->firstOrFail();
        $this->assertEquals(2.0, $entry->terbuang);
        $this->assertEquals(3.0, $entry->pemakaian);
        $this->assertEquals(5.0, $entry->stok_akhir);
    }
}
