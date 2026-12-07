<?php

namespace Tests\Feature;

use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\User;
use App\Services\ImportService;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportAndMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, MaterialSeeder::class]);
    }

    public function test_import_october_is_idempotent_and_keeps_341_rows(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $path = database_path('seed-data/daily_october_2026.csv');

        ImportService::importDailyCsv($path, $owner->id, true);
        $this->assertSame(341, DailyEntry::count());

        ImportService::importDailyCsv($path, $owner->id, true);
        $this->assertSame(341, DailyEntry::count());

        $this->artisan('inventory:recalculate', ['bulan' => '2026-10'])
            ->assertExitCode(0);
    }

    public function test_import_rejects_unknown_material_and_reports_errors(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $csvContent = "tanggal,bahan,satuan_hitung,pemakaian_hitung,hari_event\n"
            ."2026-11-01,Beans,kg,0.25,0\n"
            ."2026-11-01,Taro,gram,100,0\n";

        $file = UploadedFile::fake()->createWithContent('test.csv', $csvContent);

        $response = $this->actingAs($owner)->post('/impor', ['file' => $file]);
        $response->assertRedirect('/impor');
        $response->assertSessionHas('import_report', function ($report) {
            return $report['berhasil'] === 1 && $report['gagal'] === 1;
        });
    }

    public function test_satuan_catat_is_locked_when_material_has_transactions(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $beans = Material::where('nama', 'Beans')->firstOrFail();

        DailyEntry::create([
            'material_id' => $beans->id,
            'tanggal' => now()->toDateString(),
            'stok_awal' => 5,
            'penerimaan' => 0,
            'terbuang' => 0,
            'pemakaian' => 1,
            'stok_akhir' => 4,
        ]);

        $this->actingAs($owner)
            ->put("/master-bahan/{$beans->id}", [
                'nama' => 'Beans',
                'kategori' => 'minuman',
                'kelompok' => 'Susu, Pemanis, dan Kopi',
                'is_kritis' => '1',
                'satuan_catat' => 'gram',
                'lead_time_hari' => 8,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('satuan_catat');
    }

    public function test_report_csv_export_succeeds(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $this->actingAs($owner)
            ->get('/laporan/ekspor-csv?bulan=2026-10')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
