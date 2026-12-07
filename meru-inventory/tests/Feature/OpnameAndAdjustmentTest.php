<?php

namespace Tests\Feature;

use App\Models\AdjustmentRequest;
use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\Opname;
use App\Models\OpnameItem;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpnameAndAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, MaterialSeeder::class]);
    }

    public function test_overdue_opname_becomes_terlewat_automatically(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $overdue = Opname::create([
            'tanggal_jadwal' => now()->subDays(2)->toDateString(),
            'kategori' => 'minuman',
            'status' => 'terjadwal',
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)->get('/opname')->assertOk();

        $this->assertSame('terlewat', $overdue->fresh()->status);
    }

    public function test_opname_discrepancy_and_owner_approval_flow(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $barista = User::where('username', 'barista1')->firstOrFail();
        $beans = Material::where('nama', 'Beans')->firstOrFail();
        $today = now()->toDateString();

        DailyEntry::create([
            'material_id' => $beans->id,
            'tanggal' => $today,
            'stok_awal' => 10,
            'penerimaan' => 0,
            'terbuang' => 0,
            'pemakaian' => 2,
            'stok_akhir' => 8,
            'user_id' => $barista->id,
        ]);

        $this->assertEquals(8.0, StockService::current($beans));

        $opname = Opname::create([
            'tanggal_jadwal' => $today,
            'kategori' => 'minuman',
            'status' => 'terjadwal',
            'user_id' => $owner->id,
        ]);

        $minumanMaterials = Material::where('kategori', 'minuman')->where('is_active', true)->get();
        $physicalStocks = [];
        foreach ($minumanMaterials as $m) {
            $physicalStocks[$m->id] = $m->id === $beans->id ? 6.5 : 0;
        }

        $this->actingAs($barista)
            ->post("/opname/{$opname->id}/laksanakan", ['stok_fisik' => $physicalStocks])
            ->assertRedirect(route('opname.show', $opname));

        $item = OpnameItem::where('opname_id', $opname->id)->where('material_id', $beans->id)->firstOrFail();
        $this->assertEquals(8.0, $item->stok_sistem);
        $this->assertEquals(6.5, $item->stok_fisik);
        $this->assertEquals(-1.5, $item->selisih);

        // Stock MUST NOT change before Owner approves
        $this->assertEquals(8.0, StockService::current($beans));

        // Staf submits adjustment request
        $this->actingAs($barista)
            ->post('/penyesuaian', [
                'opname_item_id' => $item->id,
                'alasan' => 'Susut penimbangan',
            ])
            ->assertRedirect(route('adjustments.index'));

        $adj = AdjustmentRequest::where('opname_item_id', $item->id)->firstOrFail();
        $this->assertSame('menunggu', $adj->status);

        // Staf cannot approve own request
        $this->actingAs($barista)
            ->post("/penyesuaian/{$adj->id}/putuskan", ['keputusan' => 'disetujui'])
            ->assertForbidden();

        // Owner approves -> stock becomes 6.5
        $this->actingAs($owner)
            ->post("/penyesuaian/{$adj->id}/putuskan", [
                'keputusan' => 'disetujui',
                'catatan_keputusan' => 'Disetujui sesuai opname',
            ])
            ->assertRedirect(route('adjustments.index'));

        $this->assertSame('disetujui', $adj->fresh()->status);
        $this->assertEquals(6.5, StockService::current($beans));
    }

    public function test_rejected_adjustment_keeps_system_stock_unchanged(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $barista = User::where('username', 'barista1')->firstOrFail();
        $susu = Material::where('nama', 'Susu FM')->firstOrFail();

        DailyEntry::create([
            'material_id' => $susu->id,
            'tanggal' => now()->toDateString(),
            'stok_awal' => 12,
            'penerimaan' => 0,
            'terbuang' => 0,
            'pemakaian' => 2,
            'stok_akhir' => 10,
            'user_id' => $barista->id,
        ]);

        $opname = Opname::create([
            'tanggal_jadwal' => now()->toDateString(),
            'kategori' => 'minuman',
            'status' => 'selesai',
            'user_id' => $barista->id,
        ]);

        $item = OpnameItem::create([
            'opname_id' => $opname->id,
            'material_id' => $susu->id,
            'stok_sistem' => 10,
            'stok_fisik' => 12,
            'selisih' => 2,
        ]);

        $adj = AdjustmentRequest::create([
            'opname_item_id' => $item->id,
            'material_id' => $susu->id,
            'selisih' => 2,
            'alasan' => 'Salah hitung sebelumnya',
            'status' => 'menunggu',
            'diajukan_oleh' => $barista->id,
        ]);

        $this->actingAs($owner)
            ->post("/penyesuaian/{$adj->id}/putuskan", [
                'keputusan' => 'ditolak',
                'catatan_keputusan' => 'Hitung ulang terlebih dahulu',
            ])
            ->assertRedirect(route('adjustments.index'));

        $this->assertSame('ditolak', $adj->fresh()->status);
        $this->assertEquals(10.0, StockService::current($susu));
    }
}
