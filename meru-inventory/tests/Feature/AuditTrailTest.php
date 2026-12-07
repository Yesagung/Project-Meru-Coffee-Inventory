<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Material;
use App\Models\User;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, MaterialSeeder::class]);
    }

    public function test_important_actions_create_audit_logs_and_audit_is_read_only(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $barista = User::where('username', 'barista1')->firstOrFail();
        $beans = Material::where('nama', 'Beans')->firstOrFail();

        // Login creates audit log
        $this->post('/login', [
            'username' => 'owner',
            'password' => (string) config('meru.seed_owner_password'),
        ])->assertRedirect('/');

        $this->assertTrue(AuditLog::where('aksi', 'login')->where('user_id', $owner->id)->exists());

        // Special day creates & deletes audit logs
        $this->actingAs($owner)->post('/hari-khusus', [
            'tanggal' => '2026-11-15',
            'keterangan' => 'Event akustik',
        ])->assertRedirect('/hari-khusus');
        $this->assertTrue(AuditLog::where('aksi', 'tambah_hari_khusus')->exists());

        // Material create creates audit log
        $this->actingAs($owner)->post('/master-bahan', [
            'nama' => 'Sirup Pandan',
            'kategori' => 'minuman',
            'kelompok' => 'Sirup',
            'is_kritis' => '0',
            'satuan_catat' => 'botol',
        ])->assertRedirect('/master-bahan');
        $this->assertTrue(AuditLog::where('aksi', 'tambah_bahan')->exists());

        // Daily entry creates audit log
        $this->actingAs($barista)->post('/entri-harian', [
            'material_id' => $beans->id,
            'tanggal' => now()->toDateString(),
            'input_mode' => 'stok_akhir',
            'stok_awal' => 10,
            'penerimaan' => 0,
            'terbuang' => 0,
            'stok_akhir' => 9,
        ])->assertRedirect();
        $this->assertTrue(AuditLog::where('aksi', 'buat_entri_harian')->where('user_id', $barista->id)->exists());

        // Logout creates audit log
        $this->actingAs($barista)->post('/logout')->assertRedirect('/login');
        $this->assertTrue(AuditLog::where('aksi', 'logout')->where('user_id', $barista->id)->exists());

        // Audit page is read-only; no PUT/PATCH/DELETE route exists on /audit
        $this->actingAs($owner)->get('/audit')->assertOk();
        $this->actingAs($owner)->delete('/audit/1')->assertStatus(404);
        $this->actingAs($owner)->put('/audit/1', [])->assertStatus(404);

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'audit')) {
                $this->assertSame(['GET', 'HEAD'], $route->methods());
            }
        }
    }
}
