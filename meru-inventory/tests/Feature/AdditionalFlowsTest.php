<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CalcResult;
use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\Opname;
use App\Models\Setting;
use App\Models\SpecialDay;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdditionalFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_chef_can_record_makanan_and_cannot_access_minuman(): void
    {
        $chef1 = User::where('username', 'chef1')->firstOrFail();
        $telur = Material::where('nama', 'Telur')->firstOrFail();
        $beans = Material::where('nama', 'Beans')->firstOrFail();
        $today = now()->toDateString();

        $this->actingAs($chef1)
            ->get('/entri-harian')
            ->assertOk()
            ->assertSee('Telur')
            ->assertSee('1 kg');

        $this->actingAs($chef1)
            ->post('/entri-harian', [
                'material_id' => $telur->id,
                'tanggal' => $today,
                'input_mode' => 'pemakaian',
                'stok_awal' => 48,
                'penerimaan' => 16,
                'terbuang' => 0,
                'pemakaian' => 20,
            ])
            ->assertRedirect(route('daily.index', ['tanggal' => $today]));

        $entry = DailyEntry::where('material_id', $telur->id)->whereDate('tanggal', $today)->firstOrFail();
        $this->assertEquals(44.0, $entry->stok_akhir);

        $this->actingAs($chef1)
            ->get('/entri-harian?material_id='.$beans->id)
            ->assertForbidden();
    }

    public function test_staf_can_edit_same_day_daily_entry_and_owner_can_switch_rop_version(): void
    {
        $barista = User::where('username', 'barista1')->firstOrFail();
        $owner = User::where('username', 'owner')->firstOrFail();
        $beans = Material::where('nama', 'Beans')->firstOrFail();
        $today = now()->toDateString();

        $this->actingAs($barista)->post('/entri-harian', [
            'material_id' => $beans->id,
            'tanggal' => $today,
            'input_mode' => 'stok_akhir',
            'stok_awal' => 10,
            'penerimaan' => 0,
            'terbuang' => 0,
            'stok_akhir' => 8,
        ])->assertRedirect();

        $entry = DailyEntry::where('material_id', $beans->id)->whereDate('tanggal', $today)->firstOrFail();

        $this->actingAs($barista)->put("/entri-harian/{$entry->id}", [
            'input_mode' => 'stok_akhir',
            'penerimaan' => 0,
            'terbuang' => 0,
            'stok_akhir' => 7.5,
        ])->assertRedirect(route('daily.index', ['tanggal' => $today]));

        $this->assertEquals(2.5, $entry->fresh()->pemakaian);
        $this->assertTrue(AuditLog::where('aksi', 'ubah_entri_harian')->exists());

        $this->actingAs($owner)
            ->post('/parameter-ss-rop/versi', ['rop_versi' => 'B'])
            ->assertRedirect('/parameter-ss-rop');

        $this->assertSame('B', Setting::getValue('rop_versi'));
        $this->assertTrue(AuditLog::where('aksi', 'ubah_versi_rop')->exists());
    }

    public function test_special_day_delete_recalculates_version_b_and_material_soft_delete(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $special = SpecialDay::where('tanggal', '2026-10-25')->firstOrFail();
        $beans = Material::where('nama', 'Beans')->firstOrFail();

        $this->actingAs($owner)
            ->delete("/hari-khusus/{$special->id}")
            ->assertRedirect('/hari-khusus');

        $resB = CalcResult::where('material_id', $beans->id)->where('bulan', '2026-10')->where('versi', 'B')->firstOrFail();
        $this->assertSame(31, $resB->n_hari);

        // Soft delete material with transactions keeps row in DB
        $this->actingAs($owner)
            ->delete("/master-bahan/{$beans->id}")
            ->assertRedirect('/master-bahan');

        $this->assertSoftDeleted('materials', ['id' => $beans->id]);
        $this->assertFalse(Material::withTrashed()->findOrFail($beans->id)->is_active);
    }

    public function test_opname_schedule_crud_and_staf_report_isolation(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $barista = User::where('username', 'barista1')->firstOrFail();

        $this->actingAs($owner)
            ->post('/opname', [
                'tanggal_jadwal' => now()->addDays(2)->toDateString(),
                'kategori' => 'minuman',
            ])
            ->assertRedirect('/opname');

        $opname = Opname::latest('id')->firstOrFail();
        $this->assertSame('terjadwal', $opname->status);

        $this->actingAs($barista)
            ->get('/laporan?kategori=makanan')
            ->assertForbidden();

        $this->actingAs($barista)
            ->get('/laporan?bulan=2026-10')
            ->assertOk()
            ->assertSee('Beans')
            ->assertDontSee('Dimsum');

        $this->actingAs($owner)
            ->delete("/opname/{$opname->id}")
            ->assertRedirect('/opname');

        $this->assertNull(Opname::find($opname->id));
    }
}
