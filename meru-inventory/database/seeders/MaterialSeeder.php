<?php

namespace Database\Seeders;

use App\Models\Material;
use Illuminate\Database\Seeder;

class MaterialSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seed-data/materials.csv');
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new \RuntimeException("File {$path} tidak ditemukan.");
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new \RuntimeException('File materials.csv kosong.');
        }

        $header = array_map(fn ($col) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $col)), $header);
        $colIndex = array_flip($header);

        $nullIfEmpty = static fn (?string $val): ?string => ($val !== null && trim($val) !== '') ? trim($val) : null;

        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $nama = trim((string) $row[$colIndex['nama']]);
            $kategori = strtolower(trim((string) $row[$colIndex['kategori']]));
            $picRaw = strtolower(trim((string) $row[$colIndex['pic_kategori']]));
            $picKategori = $picRaw === 'barista' ? 'minuman' : ($picRaw === 'chef' ? 'makanan' : $kategori);
            $leadTime = $nullIfEmpty($row[$colIndex['lead_time_hari']] ?? null);

            Material::query()->updateOrCreate(
                ['nama' => $nama],
                [
                    'no' => (int) $row[$colIndex['no']],
                    'kategori' => $kategori,
                    'kelompok' => $nullIfEmpty($row[$colIndex['kelompok']] ?? null),
                    'is_kritis' => ((int) $row[$colIndex['is_kritis']]) === 1,
                    'mode_catat' => strtolower(trim((string) $row[$colIndex['mode_catat']])),
                    'satuan_beli' => $nullIfEmpty($row[$colIndex['satuan_beli']] ?? null),
                    'isi_per_satuan_beli' => $nullIfEmpty($row[$colIndex['isi_per_satuan_beli']] ?? null),
                    'satuan_catat' => $nullIfEmpty($row[$colIndex['satuan_catat']] ?? null),
                    'konversi_ke_satuan_catat' => $nama === 'Telur' ? 16 : null,
                    'pic_kategori' => $picKategori,
                    'lead_time_hari' => $leadTime !== null ? (int) $leadTime : null,
                    'status_data' => $nullIfEmpty($row[$colIndex['status_data']] ?? null),
                    'is_active' => true,
                ]
            );
        }

        fclose($handle);
    }
}
