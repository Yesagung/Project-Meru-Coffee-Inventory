<?php

namespace Tests\Feature;

use App\Models\AdjustmentRequest;
use App\Models\Material;
use App\Models\User;
use App\Models\WeeklyEntry;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyNonCriticalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_negative_weekly_usage_flags_discrepancy_and_requires_adjustment_approval(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $barista = User::where('username', 'barista1')->firstOrFail();
        $sirup = Material::where('nama', 'Vanilla')->firstOrFail();
        $today = now()->toDateString();

        // Negative usage without alasan_penyesuaian is rejected
        $this->actingAs($barista)
            ->post('/entri-mingguan', [
                'material_id' => $sirup->id,
                'tanggal' => $today,
                'stok_awal' => 2,
                'penerimaan' => 0,
                'terbuang' => 0,
                'stok_akhir' => 3.5,
                'alasan_penyesuaian' => '',
            ])
            ->assertSessionHasErrors('alasan_penyesuaian');

        // With alasan_penyesuaian -> succeeds, flags selisih, creates AdjustmentRequest
        $this->actingAs($barista)
            ->post('/entri-mingguan', [
                'material_id' => $sirup->id,
                'tanggal' => $today,
                'stok_awal' => 2,
                'penerimaan' => 0,
                'terbuang' => 0,
                'stok_akhir' => 3.5,
                'alasan_penyesuaian' => 'Botol baru ditemukan di rak belakang',
            ])
            ->assertRedirect(route('weekly.index', ['tanggal' => $today]));

        $weekly = WeeklyEntry::where('material_id', $sirup->id)->whereDate('tanggal', $today)->firstOrFail();
        $this->assertTrue($weekly->selisih_flag);
        $this->assertEquals(-1.5, $weekly->pemakaian);

        // Before approval, system stock stays 2 (not 3.5)
        $this->assertEquals(2.0, StockService::current($sirup));

        $adj = AdjustmentRequest::where('weekly_entry_id', $weekly->id)->firstOrFail();
        $this->assertSame('menunggu', $adj->status);
        $this->assertEquals(1.5, $adj->selisih);

        // Owner approves -> stock becomes 3.5
        $this->actingAs($owner)
            ->post("/penyesuaian/{$adj->id}/putuskan", ['keputusan' => 'disetujui'])
            ->assertRedirect(route('adjustments.index'));

        $this->assertEquals(3.5, StockService::current($sirup));
    }

    public function test_non_critical_materials_never_appear_in_dashboard_warning_table(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $response = $this->actingAs($owner)->get('/');
        $response->assertOk();
        $response->assertDontSee('Vanilla');
        $response->assertDontSee('Air Mineral');
        $response->assertDontSee('Nugget');
    }
}
