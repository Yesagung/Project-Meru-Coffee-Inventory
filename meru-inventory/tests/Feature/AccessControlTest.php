<?php

namespace Tests\Feature;

use App\Models\AdjustmentRequest;
use App\Models\Material;
use App\Models\Opname;
use App\Models\OpnameItem;
use App\Models\User;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, MaterialSeeder::class]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/entri-harian')->assertRedirect('/login');
        $this->get('/master-bahan')->assertRedirect('/login');
    }

    public function test_staf_minuman_cannot_access_makanan_entries_or_owner_pages(): void
    {
        $barista = User::where('username', 'barista1')->firstOrFail();
        $makananKritis = Material::where('kategori', 'makanan')->where('is_kritis', true)->firstOrFail();
        $makananNonKritis = Material::where('kategori', 'makanan')->where('is_kritis', false)->firstOrFail();

        $this->actingAs($barista)
            ->get('/entri-harian?material_id='.$makananKritis->id)
            ->assertForbidden();

        $this->actingAs($barista)
            ->post('/entri-harian', [
                'material_id' => $makananKritis->id,
                'tanggal' => now()->toDateString(),
                'input_mode' => 'stok_akhir',
                'stok_awal' => 10,
                'penerimaan' => 0,
                'terbuang' => 0,
                'stok_akhir' => 8,
            ])
            ->assertForbidden();

        $this->actingAs($barista)
            ->get('/entri-mingguan?material_id='.$makananNonKritis->id)
            ->assertForbidden();

        $this->actingAs($barista)
            ->get('/master-bahan?kategori=makanan')
            ->assertForbidden();

        $this->actingAs($barista)->get('/master-bahan/tambah')->assertForbidden();
        $this->actingAs($barista)->get('/hari-khusus')->assertForbidden();
        $this->actingAs($barista)->get('/parameter-ss-rop')->assertForbidden();
        $this->actingAs($barista)->get('/audit')->assertForbidden();
        $this->actingAs($barista)->get('/impor')->assertForbidden();
    }

    public function test_staf_cannot_approve_adjustment_and_owner_cannot_post_daily_entry(): void
    {
        $barista = User::where('username', 'barista1')->firstOrFail();
        $owner = User::where('username', 'owner')->firstOrFail();
        $beans = Material::where('nama', 'Beans')->firstOrFail();

        $opname = Opname::create([
            'tanggal_jadwal' => now()->toDateString(),
            'kategori' => 'minuman',
            'status' => 'selesai',
            'user_id' => $barista->id,
        ]);

        $item = OpnameItem::create([
            'opname_id' => $opname->id,
            'material_id' => $beans->id,
            'stok_sistem' => 5,
            'stok_fisik' => 4,
            'selisih' => -1,
        ]);

        $adj = AdjustmentRequest::create([
            'opname_item_id' => $item->id,
            'material_id' => $beans->id,
            'selisih' => -1,
            'alasan' => 'Tumpah',
            'status' => 'menunggu',
            'diajukan_oleh' => $barista->id,
        ]);

        $this->actingAs($barista)
            ->post("/penyesuaian/{$adj->id}/putuskan", ['keputusan' => 'disetujui'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post('/entri-harian', [
                'material_id' => $beans->id,
                'tanggal' => now()->toDateString(),
                'input_mode' => 'stok_akhir',
                'stok_awal' => 5,
                'penerimaan' => 0,
                'terbuang' => 0,
                'stok_akhir' => 4,
            ])
            ->assertForbidden();
    }

    public function test_login_throttle_and_generic_error_message(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $res = $this->post('/login', [
                'username' => 'owner',
                'password' => 'wrong-password',
            ]);
            $res->assertSessionHasErrors('username');
        }

        $throttled = $this->post('/login', [
            'username' => 'owner',
            'password' => 'wrong-password',
        ]);
        $throttled->assertSessionHasErrors('username');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', session('errors')->first('username'));
    }
}
