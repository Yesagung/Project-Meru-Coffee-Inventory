<?php

namespace App\Http\Controllers;

use App\Models\CalcResult;
use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\Opname;
use App\Models\OpnameItem;
use App\Models\Setting;
use App\Models\WeeklyEntry;
use App\Services\OpnameService;
use App\Services\StockService;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        OpnameService::refreshOverdueStatuses();

        $user = $request->user();
        if ($user->isStaf() && $request->filled('kategori') && $request->input('kategori') !== $user->pic_kategori) {
            abort(403, 'Anda tidak memiliki akses laporan kategori lain.');
        }

        $bulan = $request->input('bulan', '2026-10');
        if (! preg_match('/^\d{4}-\d{2}$/', (string) $bulan)) {
            $bulan = '2026-10';
        }

        $start = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $bulan)->endOfMonth()->toDateString();

        $kategoriList = Material::query()
            ->where('is_active', true)
            ->when($user->isStaf(), fn ($q) => $q->where('kategori', $user->pic_kategori))
            ->whereNotNull('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        $kategoriRaw = $request->filled('kategori') ? trim((string) $request->input('kategori')) : null;
        $kategoriFilter = $user->isStaf()
            ? $user->pic_kategori
            : ($kategoriRaw !== null && $kategoriList->contains($kategoriRaw) ? $kategoriRaw : null);

        $materials = Material::query()
            ->where('is_active', true)
            ->when($kategoriFilter !== null, fn ($q) => $q->where('kategori', $kategoriFilter))
            ->orderBy('no')
            ->get();

        $selectedMaterial = null;
        $selectedMaterialId = null;
        $rawMaterialId = $request->input('material_id');
        if ($rawMaterialId !== null && $rawMaterialId !== '' && ctype_digit((string) $rawMaterialId)) {
            $foundMat = Material::query()->where('is_active', true)->find((int) $rawMaterialId);
            if ($foundMat !== null) {
                if (! $user->canAccessKategori($foundMat->kategori)) {
                    abort(403, 'Anda tidak memiliki akses ke bahan kategori lain.');
                }

                // Pastikan bahan yang dipilih tetap konsisten dengan kategori yang sedang aktif
                if ($kategoriFilter === null || $foundMat->kategori === $kategoriFilter) {
                    $selectedMaterial = $foundMat;
                    $selectedMaterialId = $foundMat->id;
                }
            }
        }

        $targetMaterials = $selectedMaterialId !== null
            ? $materials->where('id', $selectedMaterialId)->values()
            : $materials;
        $targetMaterialIds = $targetMaterials->pluck('id')->all();

        $ropVersi = Setting::getValue('rop_versi', 'A') ?? 'A';

        $dailyTransactions = DailyEntry::query()
            ->with(['material', 'user'])
            ->whereIn('material_id', $targetMaterialIds)
            ->whereBetween('tanggal', [$start, $end])
            ->orderByDesc('tanggal')
            ->orderBy('material_id')
            ->get();

        $weeklyTransactions = WeeklyEntry::query()
            ->with(['material', 'user'])
            ->whereIn('material_id', $targetMaterialIds)
            ->whereBetween('tanggal', [$start, $end])
            ->orderByDesc('tanggal')
            ->orderBy('material_id')
            ->get();

        $opnamesQuery = Opname::query()
            ->with(['items.material', 'user'])
            ->orderByDesc('tanggal_jadwal');
        if ($kategoriFilter !== null) {
            $opnamesQuery->where('kategori', $kategoriFilter);
        }
        $opnames = $opnamesQuery->get();

        $opnameDiscrepancies = OpnameItem::query()
            ->with(['opname', 'material', 'adjustmentRequest'])
            ->where('selisih', '!=', 0)
            ->whereIn('material_id', $targetMaterialIds)
            ->latest()
            ->get();

        $compliance = [
            'total' => $opnames->count(),
            'selesai' => $opnames->where('status', 'selesai')->count(),
            'terlewat' => $opnames->where('status', 'terlewat')->count(),
            'terjadwal' => $opnames->where('status', 'terjadwal')->count(),
        ];

        $calcResults = CalcResult::query()
            ->where('bulan', $bulan)
            ->where('versi', $ropVersi)
            ->whereIn('material_id', $targetMaterialIds)
            ->get()
            ->keyBy('material_id');

        $monthlyRecap = $targetMaterials->map(function (Material $material) use ($dailyTransactions, $weeklyTransactions, $calcResults) {
            $daily = $dailyTransactions->where('material_id', $material->id);
            $weekly = $weeklyTransactions->where('material_id', $material->id);
            $stokTerkini = StockService::current($material);

            $totalPemakaian = $material->mode_catat === 'harian'
                ? $daily->sum('pemakaian')
                : $weekly->sum('pemakaian');
            $totalPenerimaan = $material->mode_catat === 'harian'
                ? $daily->sum('penerimaan')
                : $weekly->sum('penerimaan');
            $totalTerbuang = $material->mode_catat === 'harian'
                ? $daily->sum('terbuang')
                : $weekly->sum('terbuang');

            return [
                'material' => $material,
                'stok_terkini' => $stokTerkini,
                'jumlah_entri' => $material->mode_catat === 'harian' ? $daily->count() : $weekly->count(),
                'hari_stok_kosong' => $daily->where('is_stok_kosong', true)->count(),
                'total_penerimaan' => $totalPenerimaan,
                'total_pemakaian' => $totalPemakaian,
                'total_terbuang' => $totalTerbuang,
                'calc' => $calcResults->get($material->id),
            ];
        });

        return view('reports.index', [
            'bulan' => $bulan,
            'kategoriList' => $kategoriList,
            'kategoriFilter' => $kategoriFilter,
            'selectedMaterial' => $selectedMaterial,
            'selectedMaterialId' => $selectedMaterialId,
            'materials' => $materials,
            'dailyTransactions' => $dailyTransactions,
            'weeklyTransactions' => $weeklyTransactions,
            'opnames' => $opnames,
            'opnameDiscrepancies' => $opnameDiscrepancies,
            'compliance' => $compliance,
            'monthlyRecap' => $monthlyRecap,
            'ropVersi' => $ropVersi,
            'user' => $user,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        if ($user->isStaf() && $request->filled('kategori') && $request->input('kategori') !== $user->pic_kategori) {
            abort(403, 'Anda tidak memiliki akses ekspor kategori lain.');
        }

        $bulan = $request->input('bulan', '2026-10');
        if (! preg_match('/^\d{4}-\d{2}$/', (string) $bulan)) {
            $bulan = '2026-10';
        }

        $start = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $bulan)->endOfMonth()->toDateString();
        $kategoriRaw = $request->filled('kategori') ? trim((string) $request->input('kategori')) : null;
        $kategoriFilter = $user->isStaf() ? $user->pic_kategori : $kategoriRaw;

        $materials = Material::query()
            ->where('is_active', true)
            ->when($kategoriFilter !== null, fn ($q) => $q->where('kategori', $kategoriFilter))
            ->orderBy('no')
            ->get();

        $selectedMaterialId = null;
        $rawMaterialId = $request->input('material_id');
        if ($rawMaterialId !== null && $rawMaterialId !== '' && ctype_digit((string) $rawMaterialId)) {
            $selectedMat = Material::query()->where('is_active', true)->find((int) $rawMaterialId);
            if ($selectedMat !== null) {
                if (! $user->canAccessKategori($selectedMat->kategori)) {
                    abort(403, 'Anda tidak memiliki akses ekspor bahan kategori lain.');
                }
                if ($kategoriFilter === null || $selectedMat->kategori === $kategoriFilter) {
                    $selectedMaterialId = $selectedMat->id;
                }
            }
        }

        $exportMaterials = $selectedMaterialId !== null
            ? $materials->where('id', $selectedMaterialId)->values()
            : $materials;
        $historyIds = $exportMaterials->pluck('id')->all();

        $daily = DailyEntry::query()
            ->with('material')
            ->whereIn('material_id', $historyIds)
            ->whereBetween('tanggal', [$start, $end])
            ->orderBy('tanggal')
            ->orderBy('material_id')
            ->get();

        $weekly = WeeklyEntry::query()
            ->with('material')
            ->whereIn('material_id', $historyIds)
            ->whereBetween('tanggal', [$start, $end])
            ->orderBy('tanggal')
            ->orderBy('material_id')
            ->get();

        $filename = "laporan-persediaan-{$bulan}.csv";

        return response()->streamDownload(function () use ($daily, $weekly, $exportMaterials) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Jenis',
                'Tanggal',
                'Bahan',
                'Kategori',
                'Satuan',
                'Stok Awal',
                'Penerimaan',
                'Terbuang',
                'Alasan Terbuang',
                'Pemakaian',
                'Stok Akhir',
                'Stok Kosong',
                'Sumber',
            ]);

            foreach ($daily as $entry) {
                fputcsv($out, [
                    'Harian',
                    $entry->tanggal->format('d/m/Y'),
                    $entry->material->nama,
                    $entry->material->kategoriLabel(),
                    $entry->material->satuan_catat,
                    $entry->stok_awal !== null ? Format::qty($entry->stok_awal) : '-',
                    Format::qty($entry->penerimaan),
                    Format::qty($entry->terbuang),
                    $entry->alasan_terbuang ?? '-',
                    Format::qty($entry->pemakaian),
                    $entry->stok_akhir !== null ? Format::qty($entry->stok_akhir) : '-',
                    $entry->is_stok_kosong ? 'Ya' : 'Tidak',
                    $entry->is_import ? 'Impor' : 'Entri',
                ]);
            }

            foreach ($weekly as $entry) {
                fputcsv($out, [
                    'Mingguan (M'.$entry->minggu_ke.')',
                    $entry->tanggal->format('d/m/Y'),
                    $entry->material->nama,
                    $entry->material->kategoriLabel(),
                    $entry->material->satuan_catat,
                    Format::qty($entry->stok_awal),
                    Format::qty($entry->penerimaan),
                    Format::qty($entry->terbuang),
                    $entry->alasan_terbuang ?? '-',
                    Format::qty($entry->pemakaian),
                    Format::qty($entry->stok_akhir),
                    'Tidak',
                    $entry->selisih_flag ? 'Selisih' : 'Entri Mingguan',
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Ringkasan Stok Terkini', 'Kategori', 'Kritis', 'Satuan', 'Stok Sistem']);
            foreach ($exportMaterials as $m) {
                 /** @var \App\Models\Material $m */
                fputcsv($out, [
                    $m->nama,
                    $m->kategoriLabel(),
                    $m->is_kritis ? 'Kritis' : 'Non-kritis',
                    $m->satuan_catat,
                    Format::qty(StockService::current($m)),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}