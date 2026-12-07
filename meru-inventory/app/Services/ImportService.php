<?php

namespace App\Services;

use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\SpecialDay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ImportService
{
    /**
     * @return array{berhasil: int, gagal: int, errors: array<int, array{baris: int, bahan: string, alasan: string}>, months: string[]}
     */
    public static function importDailyCsv(string $filePath, ?int $userId = null, bool $writeAudit = true): array
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new \RuntimeException('Gagal membuka berkas CSV.');
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new \RuntimeException('Berkas CSV kosong.');
        }

        $header = array_map(fn ($col) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $col)), $header);
        $expected = ['tanggal', 'bahan', 'satuan_hitung', 'pemakaian_hitung', 'hari_event'];

        if (array_diff($expected, $header) !== []) {
            fclose($handle);
            throw new \RuntimeException('Header CSV tidak sesuai format: tanggal, bahan, satuan_hitung, pemakaian_hitung, hari_event.');
        }

        $colIndex = array_flip($header);
        $materialsByName = Material::query()->get()->keyBy('nama');

        $berhasil = 0;
        $gagal = 0;
        $errors = [];
        $months = [];
        $rowsToUpsert = [];
        $specialDates = [];

        $lineNum = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $lineNum++;
            if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $tanggalRaw = trim((string) ($row[$colIndex['tanggal']] ?? ''));
            $bahan = trim((string) ($row[$colIndex['bahan']] ?? ''));
            $satuanHitung = trim((string) ($row[$colIndex['satuan_hitung']] ?? ''));
            $pemakaianRaw = trim((string) ($row[$colIndex['pemakaian_hitung']] ?? ''));
            $hariEventRaw = trim((string) ($row[$colIndex['hari_event']] ?? '0'));

            /** @var Material|null $material */
            $material = $materialsByName->get($bahan);
            if ($material === null) {
                $gagal++;
                $errors[] = [
                    'baris' => $lineNum,
                    'bahan' => $bahan !== '' ? $bahan : '(kosong)',
                    'alasan' => 'Nama bahan tidak cocok persis dengan master bahan.',
                ];

                continue;
            }

            try {
                $tanggal = Carbon::createFromFormat('Y-m-d', $tanggalRaw)->toDateString();
            } catch (\Throwable) {
                $gagal++;
                $errors[] = [
                    'baris' => $lineNum,
                    'bahan' => $bahan,
                    'alasan' => 'Format tanggal tidak valid (harus YYYY-MM-DD).',
                ];

                continue;
            }

            if (! is_numeric($pemakaianRaw) || (float) $pemakaianRaw < 0) {
                $gagal++;
                $errors[] = [
                    'baris' => $lineNum,
                    'bahan' => $bahan,
                    'alasan' => 'Nilai pemakaian_hitung harus angka >= 0.',
                ];

                continue;
            }

            if ($satuanHitung !== '' && $material->satuan_catat !== null && strcasecmp($satuanHitung, $material->satuan_catat) !== 0) {
                $gagal++;
                $errors[] = [
                    'baris' => $lineNum,
                    'bahan' => $bahan,
                    'alasan' => "Satuan hitung '{$satuanHitung}' tidak cocok dengan satuan catat '{$material->satuan_catat}'.",
                ];

                continue;
            }

            $rowsToUpsert[] = [
                'material_id' => $material->id,
                'tanggal' => $tanggal,
                'pemakaian' => round((float) $pemakaianRaw, 3),
            ];

            if ($hariEventRaw === '1') {
                $specialDates[$tanggal] = true;
            }

            $months[substr($tanggal, 0, 7)] = true;
            $berhasil++;
        }

        fclose($handle);

        DB::transaction(function () use ($rowsToUpsert, $specialDates, $userId) {
            foreach ($rowsToUpsert as $item) {
                DailyEntry::query()->updateOrCreate(
                    [
                        'material_id' => $item['material_id'],
                        'tanggal' => $item['tanggal'],
                    ],
                    [
                        'stok_awal' => null,
                        'penerimaan' => 0,
                        'terbuang' => 0,
                        'alasan_terbuang' => null,
                        'pemakaian' => $item['pemakaian'],
                        'stok_akhir' => null,
                        'is_stok_kosong' => false,
                        'is_import' => true,
                        'user_id' => null,
                    ]
                );
            }

            foreach (array_keys($specialDates) as $date) {
                SpecialDay::query()->firstOrCreate(
                    ['tanggal' => $date],
                    [
                        'keterangan' => 'Hari event',
                        'user_id' => $userId,
                    ]
                );
            }
        });

        $monthList = array_keys($months);
        foreach ($monthList as $bulan) {
            CalcService::recalculate($bulan);
        }

        if ($writeAudit) {
            AuditService::log(
                'impor_data',
                null,
                null,
                [
                    'berhasil' => $berhasil,
                    'gagal' => $gagal,
                    'bulan' => $monthList,
                ],
                'daily_entries',
                null,
                $userId
            );
        }

        return [
            'berhasil' => $berhasil,
            'gagal' => $gagal,
            'errors' => $errors,
            'months' => $monthList,
        ];
    }
}
