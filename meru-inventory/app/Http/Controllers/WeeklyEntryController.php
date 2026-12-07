<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWeeklyEntryRequest;
use App\Models\Material;
use App\Models\WeeklyEntry;
use App\Services\AdjustmentService;
use App\Services\AuditService;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WeeklyEntryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($request->filled('material_id')) {
            $requestedMaterial = Material::query()->findOrFail($request->integer('material_id'));
            if (! $user->canAccessKategori($requestedMaterial->kategori)) {
                abort(403, 'Anda tidak memiliki akses ke bahan kategori lain.');
            }
        }

        $tanggal = $request->input('tanggal', now()->toDateString());
        try {
            $tanggal = Carbon::parse($tanggal)->toDateString();
        } catch (\Throwable) {
            $tanggal = now()->toDateString();
        }

        $mingguKe = Carbon::parse($tanggal)->isoWeek();

        $materials = Material::query()
            ->where('kategori', $user->pic_kategori)
            ->where('mode_catat', 'mingguan')
            ->where('is_active', true)
            ->orderBy('no')
            ->get();

        $entries = WeeklyEntry::query()
            ->with('adjustmentRequest')
            ->whereIn('material_id', $materials->pluck('id'))
            ->whereDate('tanggal', $tanggal)
            ->get()
            ->keyBy('material_id');

        $materialStates = $materials->map(function (Material $material) use ($entries, $tanggal) {
            return [
                'material' => $material,
                'entry' => $entries->get($material->id),
                'auto_stok_awal' => StockService::stockBeforeDate($material, $tanggal),
            ];
        });

        return view('weekly.index', [
            'tanggal' => $tanggal,
            'today' => now()->toDateString(),
            'mingguKe' => $mingguKe,
            'materialStates' => $materialStates,
            'filledCount' => $entries->count(),
            'totalCount' => $materials->count(),
        ]);
    }

    public function store(StoreWeeklyEntryRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $material = Material::query()->findOrFail($validated['material_id']);
        if (! $user->canAccessKategori($material->kategori)) {
            abort(403, 'Anda tidak memiliki akses ke bahan kategori lain.');
        }

        if ($material->mode_catat !== 'mingguan') {
            return back()->withErrors(['material_id' => 'Bahan ini bukan bahan non-kritis pencatatan mingguan.'])->withInput();
        }

        $tanggal = Carbon::parse($validated['tanggal'])->toDateString();

        $duplicate = WeeklyEntry::query()
            ->where('material_id', $material->id)
            ->whereDate('tanggal', $tanggal)
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['tanggal' => "Entri mingguan untuk {$material->nama} pada tanggal ".Carbon::parse($tanggal)->format('d/m/Y').' sudah ada.'])
                ->withInput();
        }

        $autoStokAwal = StockService::stockBeforeDate($material, $tanggal);
        if ($autoStokAwal !== null) {
            $stokAwal = $autoStokAwal;
        } else {
            if (! isset($validated['stok_awal']) || $validated['stok_awal'] === null || $validated['stok_awal'] === '') {
                return back()
                    ->withErrors(['stok_awal' => 'Stok awal wajib diisi untuk entri minggu pertama bahan ini.'])
                    ->withInput();
            }
            $stokAwal = round((float) $validated['stok_awal'], 3);
        }

        $penerimaan = round((float) $validated['penerimaan'], 3);
        $terbuang = round((float) $validated['terbuang'], 3);
        $alasanTerbuang = $terbuang > 0 ? trim((string) ($validated['alasan_terbuang'] ?? '')) : null;
        $stokAkhir = round((float) $validated['stok_akhir'], 3);

        $pemakaian = round($stokAwal + $penerimaan - $terbuang - $stokAkhir, 3);
        $selisihFlag = $pemakaian < 0;
        $alasanPenyesuaian = trim((string) ($validated['alasan_penyesuaian'] ?? ''));

        if ($selisihFlag && $alasanPenyesuaian === '') {
            return back()
                ->withErrors(['alasan_penyesuaian' => 'Pemakaian mingguan bernilai negatif (selisih stok). Alasan pengajuan penyesuaian wajib diisi.'])
                ->withInput();
        }

        $mingguKe = Carbon::parse($tanggal)->isoWeek();

        DB::transaction(function () use ($material, $mingguKe, $tanggal, $stokAwal, $penerimaan, $terbuang, $alasanTerbuang, $stokAkhir, $pemakaian, $selisihFlag, $alasanPenyesuaian, $user) {
            $entry = WeeklyEntry::query()->create([
                'material_id' => $material->id,
                'minggu_ke' => $mingguKe,
                'tanggal' => $tanggal,
                'stok_awal' => $stokAwal,
                'penerimaan' => $penerimaan,
                'terbuang' => $terbuang,
                'alasan_terbuang' => $alasanTerbuang,
                'stok_akhir' => $stokAkhir,
                'pemakaian' => $pemakaian,
                'selisih_flag' => $selisihFlag,
                'user_id' => $user->id,
            ]);

            AuditService::log(
                'buat_entri_mingguan',
                $entry,
                null,
                $entry->toArray(),
                null,
                null,
                $user->id
            );

            if ($selisihFlag) {
                AdjustmentService::submitFromWeeklyEntry($entry, $alasanPenyesuaian, $user);
            }
        });

        $msg = $selisihFlag
            ? "Entri mingguan {$material->nama} disimpan dengan tanda selisih dan pengajuan penyesuaian dikirim ke Owner."
            : "Entri mingguan untuk {$material->nama} berhasil disimpan.";

        return redirect()
            ->route('weekly.index', ['tanggal' => $tanggal])
            ->with('success', $msg);
    }
}
