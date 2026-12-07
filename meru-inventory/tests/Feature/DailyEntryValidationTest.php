<?php

namespace Tests\Feature;

use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\User;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyEntryValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, MaterialSeeder::class]);
    }

    public function test_daily_entry_validation_rules(): void
    {
        $barista = User::where('username', 'barista1')->firstOrFail();
        $beans = Material::where('nama', 'Beans')->firstOrFail();
        $esBatu = Material::where('nama', 'Es Batu')->firstOrFail();
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        // 1. Negative stok_akhir rejected
        $this->actingAs($barista)
            ->post('/entri-harian', [
                'material_id' => $beans->id,
                'tanggal' => $today,
                'input_mode' => 'stok_akhir',
                'stok_awal' => 5,
                'penerimaan' => 0,
                'terbuang' => 0,
                'stok_akhir' => -1,
            ])
            ->assertSessionHasErrors('stok_akhir');

        // 2. terbuang > 0 without alasan_terbuang rejected
        $this->actingAs($barista)
            ->post('/entri-harian', [
                'material_id' => $beans->id,
                'tanggal' => $today,
                'input_mode' => 'stok_akhir',
                'stok_awal' => 5,
                'penerimaan' => 0,
                'terbuang' => 0.5,
                'alasan_terbuang' => '',
                'stok_akhir' => 4,
            ])
            ->assertSessionHasErrors('alasan_terbuang');

        // 3. Future date rejected
        $this->actingAs($barista)
            ->post('/entri-harian', [
                'material_id' => $beans->id,
                'tanggal' => $tomorrow,
                'input_mode' => 'stok_akhir',
                'stok_awal' => 5,
                'penerimaan' => 0,
                'terbuang' => 0,
                'stok_akhir' => 4,
            ])
            ->assertSessionHasErrors('tanggal');

        // 4. Valid submission succeeds (mode a: stok_akhir)
        $this->actingAs($barista)
            ->post('/entri-harian', [
                'material_id' => $beans->id,
                'tanggal' => $today,
                'input_mode' => 'stok_akhir',
                'stok_awal' => 5,
                'penerimaan' => 1,
                'terbuang' => 0.5,
                'alasan_terbuang' => 'Biji tumpah',
                'stok_akhir' => 5,
            ])
            ->assertRedirect(route('daily.index', ['tanggal' => $today]));

        $entry = DailyEntry::where('material_id', $beans->id)->whereDate('tanggal', $today)->firstOrFail();
        $this->assertEquals(0.5, $entry->pemakaian); // 5 + 1 - 0.5 - 5 = 0.5

        // 5. Duplicate material + tanggal rejected
        $this->actingAs($barista)
            ->post('/entri-harian', [
                'material_id' => $beans->id,
                'tanggal' => $today,
                'input_mode' => 'stok_akhir',
                'stok_awal' => 5,
                'penerimaan' => 0,
                'terbuang' => 0,
                'stok_akhir' => 4,
            ])
            ->assertSessionHasErrors('tanggal');

        // 6. Mode (b) pemakaian computes stok_akhir and rejects negative computed stok_akhir
        $this->actingAs($barista)
            ->post('/entri-harian', [
                'material_id' => $esBatu->id,
                'tanggal' => $today,
                'input_mode' => 'pemakaian',
                'stok_awal' => 5,
                'penerimaan' => 0,
                'terbuang' => 0,
                'pemakaian' => 6,
            ])
            ->assertSessionHasErrors('stok_akhir');

        // 7. Staf cannot edit entry older than 1 day
        $oldEntry = DailyEntry::create([
            'material_id' => $esBatu->id,
            'tanggal' => now()->subDays(3)->toDateString(),
            'stok_awal' => 10,
            'penerimaan' => 0,
            'terbuang' => 0,
            'pemakaian' => 5,
            'stok_akhir' => 5,
            'user_id' => $barista->id,
        ]);

        $this->actingAs($barista)
            ->put("/entri-harian/{$oldEntry->id}", [
                'input_mode' => 'pemakaian',
                'penerimaan' => 0,
                'terbuang' => 0,
                'pemakaian' => 4,
            ])
            ->assertForbidden();
    }
}
