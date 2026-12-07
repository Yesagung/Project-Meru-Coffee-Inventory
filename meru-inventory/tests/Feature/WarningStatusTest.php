<?php

namespace Tests\Feature;

use App\Models\CalcResult;
use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarningStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_warning_statuses_aman_waspada_perlu_dipesan_and_dashboard_banner(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $beans = Material::where('nama', 'Beans')->firstOrFail(); // ROP = 3.6
        $susu = Material::where('nama', 'Susu FM')->firstOrFail(); // ROP = 20
        $gulaPasir = Material::where('nama', 'Gula Pasir')->firstOrFail(); // ROP = 1

        // Beans: stok = 5 > 3.6 -> Aman
        DailyEntry::create([
            'material_id' => $beans->id,
            'tanggal' => '2026-11-01',
            'stok_awal' => 6,
            'penerimaan' => 0,
            'terbuang' => 0,
            'pemakaian' => 1,
            'stok_akhir' => 5,
        ]);

        // Susu FM: stok = 20 == 20 -> Waspada
        DailyEntry::create([
            'material_id' => $susu->id,
            'tanggal' => '2026-11-01',
            'stok_awal' => 25,
            'penerimaan' => 0,
            'terbuang' => 0,
            'pemakaian' => 5,
            'stok_akhir' => 20,
        ]);

        // Gula Pasir: stok = 0.5 < 1 -> Perlu dipesan
        DailyEntry::create([
            'material_id' => $gulaPasir->id,
            'tanggal' => '2026-11-01',
            'stok_awal' => 1,
            'penerimaan' => 0,
            'terbuang' => 0,
            'pemakaian' => 0.5,
            'stok_akhir' => 0.5,
        ]);

        $ropBeans = CalcResult::where('material_id', $beans->id)->where('versi', 'A')->firstOrFail()->rop;
        $ropSusu = CalcResult::where('material_id', $susu->id)->where('versi', 'A')->firstOrFail()->rop;
        $ropGula = CalcResult::where('material_id', $gulaPasir->id)->where('versi', 'A')->firstOrFail()->rop;

        $this->assertSame('aman', StockService::warningStatus(StockService::current($beans), $ropBeans));
        $this->assertSame('waspada', StockService::warningStatus(StockService::current($susu), $ropSusu));
        $this->assertSame('perlu_dipesan', StockService::warningStatus(StockService::current($gulaPasir), $ropGula));

        $response = $this->actingAs($owner)->get('/');
        $response->assertOk();
        $response->assertSee('Peringatan Stok Bahan Kritis');
        $response->assertSee('Aman');
        $response->assertSee('Waspada');
        $response->assertSee('Perlu dipesan');
    }

    public function test_parameter_page_has_no_manual_recalculate_button(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $response = $this->actingAs($owner)->get('/parameter-ss-rop');
        $response->assertOk();
        $response->assertDontSee('Hitung Ulang');
    }
}
