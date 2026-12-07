<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDailyEntryRequest;
use App\Http\Requests\UpdateDailyEntryRequest;
use App\Models\DailyEntry;
use App\Models\Material;
use App\Models\SpecialDay;
use App\Services\AuditService;
use App\Services\CalcService;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DailyEntryController extends Controller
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

        $materials = Material::query()
            ->where('kategori', $user->pic_kategori)
            ->where('is_kritis', true)
            ->where('mode_catat', 'harian')
            ->where('is_active', true)
            ->orderBy('no')
            ->get();

        $entries = DailyEntry::query()
            ->whereIn('material_id', $materials->pluck('id'))
            ->whereDate('tanggal', $tanggal)
            ->get()
            ->keyBy('material_id');

        $materialStates = $materials->map(function (Material $material) use ($entries, $tanggal) {
            $entry = $entries->get($material->id);
            $autoStokAwal = StockService::stockBeforeDate($material, $tanggal);

            return [
                'material' => $material,
                'entry' => $entry,
                'auto_stok_awal' => $autoStokAwal,
                'default_mode' => $material->defaultInputMode(),
                'can_edit' => $entry !== null && ! $entry->is_import && ! $entry->tanggal->lt(now()->subDay()->startOfDay()),
            ];
        });

        $isSpecialDay = SpecialDay::query()->whereDate('tanggal', $tanggal)->exists();

        return view('daily.index', [
            'tanggal' => $tanggal,
            'today' => now()->toDateString(),
            'isSpecialDay' => $isSpecialDay,
            'materialStates' => $materialStates,
            'filledCount' => $entries->count(),
            'totalCount' => $materials->count(),
        ]);
    }

    public function store(StoreDailyEntryRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $material = Material::query()->findOrFail($validated['material_id']);
        if (! $user->canAccessKategori($material->kategori)) {
            abort(403, 'Anda tidak memiliki akses ke bahan kategori lain.');
        }

        if (! $material->is_kritis || $material->mode_catat !== 'harian') {
            return back()->withErrors(['material_id' => 'Bahan ini bukan bahan kritis pencatatan harian.'])->withInput();
        }

        $tanggal = Carbon::parse($validated['tanggal'])->toDateString();

        $duplicate = DailyEntry::query()
            ->where('material_id', $material->id)
            ->whereDate('tanggal', $tanggal)
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['tanggal' => "Entri untuk {$material->nama} pada tanggal ".Carbon::parse($tanggal)->format('d/m/Y').' sudah ada.'])
                ->withInput();
        }

        $autoStokAwal = StockService::stockBeforeDate($material, $tanggal);
        if ($autoStokAwal !== null) {
            $stokAwal = $autoStokAwal;
        } else {
            if (! isset($validated['stok_awal']) || $validated['stok_awal'] === null || $validated['stok_awal'] === '') {
                return back()
                    ->withErrors(['stok_awal' => 'Stok awal wajib diisi untuk entri pertama bahan ini.'])
                    ->withInput();
            }
            $stokAwal = round((float) $validated['stok_awal'], 3);
        }

        $penerimaan = round((float) $validated['penerimaan'], 3);
        $terbuang = round((float) $validated['terbuang'], 3);
        $alasanTerbuang = $terbuang > 0 ? trim((string) ($validated['alasan_terbuang'] ?? '')) : null;

        $available = round($stokAwal + $penerimaan, 3);
        $isStokKosong = abs($available) < 1e-9;

        if ($validated['input_mode'] === 'stok_akhir') {
            $stokAkhir = round((float) $validated['stok_akhir'], 3);
            $pemakaian = round($available - $terbuang - $stokAkhir, 3);
        } else {
            $pemakaian = round((float) $validated['pemakaian'], 3);
            $stokAkhir = round($available - $terbuang - $pemakaian, 3);
        }

        if ($stokAkhir < 0) {
            return back()
                ->withErrors(['stok_akhir' => 'Stok akhir tidak boleh negatif.'])
                ->withInput();
        }

        if ($pemakaian < 0) {
            return back()
                ->withErrors(['pemakaian' => 'Pemakaian tidak boleh negatif.'])
                ->withInput();
        }

        if ($isStokKosong) {
            $pemakaian = 0.0;
            $stokAkhir = 0.0;
        }

        DB::transaction(function () use ($material, $tanggal, $stokAwal, $penerimaan, $terbuang, $alasanTerbuang, $pemakaian, $stokAkhir, $isStokKosong, $validated, $user) {
            $entry = DailyEntry::query()->create([
                'material_id' => $material->id,
                'tanggal' => $tanggal,
                'stok_awal' => $stokAwal,
                'penerimaan' => $penerimaan,
                'terbuang' => $terbuang,
                'alasan_terbuang' => $alasanTerbuang,
                'pemakaian' => $pemakaian,
                'stok_akhir' => $stokAkhir,
                'is_stok_kosong' => $isStokKosong,
                'catatan' => $validated['catatan'] ?? null,
                'is_import' => false,
                'user_id' => $user->id,
            ]);

            AuditService::log(
                'buat_entri_harian',
                $entry,
                null,
                $entry->toArray(),
                null,
                null,
                $user->id
            );
        });

        CalcService::recalculate(substr($tanggal, 0, 7));

        return redirect()
            ->route('daily.index', ['tanggal' => $tanggal])
            ->with('success', "Entri harian untuk {$material->nama} berhasil disimpan.");
    }

    public function update(UpdateDailyEntryRequest $request, DailyEntry $dailyEntry): RedirectResponse
    {
        $user = $request->user();
        $material = $dailyEntry->material;

        if (! $user->canAccessKategori($material->kategori)) {
            abort(403, 'Anda tidak memiliki akses ke bahan kategori lain.');
        }

        if ($dailyEntry->is_import || $dailyEntry->tanggal->lt(now()->subDay()->startOfDay())) {
            abort(403, 'Entri berumur lebih dari 1 hari tidak dapat diubah langsung. Ajukan penyesuaian melalui opname.');
        }

        $validated = $request->validated();
        $tanggal = $dailyEntry->tanggal->toDateString();

        $autoStokAwal = StockService::stockBeforeDate($material, $tanggal);
        $stokAwal = $autoStokAwal !== null
            ? $autoStokAwal
            : round((float) ($validated['stok_awal'] ?? $dailyEntry->stok_awal ?? 0), 3);

        $penerimaan = round((float) $validated['penerimaan'], 3);
        $terbuang = round((float) $validated['terbuang'], 3);
        $alasanTerbuang = $terbuang > 0 ? trim((string) ($validated['alasan_terbuang'] ?? '')) : null;
        $available = round($stokAwal + $penerimaan, 3);
        $isStokKosong = abs($available) < 1e-9;

        if ($validated['input_mode'] === 'stok_akhir') {
            $stokAkhir = round((float) $validated['stok_akhir'], 3);
            $pemakaian = round($available - $terbuang - $stokAkhir, 3);
        } else {
            $pemakaian = round((float) $validated['pemakaian'], 3);
            $stokAkhir = round($available - $terbuang - $pemakaian, 3);
        }

        if ($stokAkhir < 0) {
            return back()->withErrors(['stok_akhir' => 'Stok akhir tidak boleh negatif.'])->withInput();
        }

        if ($pemakaian < 0) {
            return back()->withErrors(['pemakaian' => 'Pemakaian tidak boleh negatif.'])->withInput();
        }

        if ($isStokKosong) {
            $pemakaian = 0.0;
            $stokAkhir = 0.0;
        }

        DB::transaction(function () use ($dailyEntry, $stokAwal, $penerimaan, $terbuang, $alasanTerbuang, $pemakaian, $stokAkhir, $isStokKosong, $validated, $user) {
            $oldData = $dailyEntry->toArray();

            $dailyEntry->update([
                'stok_awal' => $stokAwal,
                'penerimaan' => $penerimaan,
                'terbuang' => $terbuang,
                'alasan_terbuang' => $alasanTerbuang,
                'pemakaian' => $pemakaian,
                'stok_akhir' => $stokAkhir,
                'is_stok_kosong' => $isStokKosong,
                'catatan' => $validated['catatan'] ?? null,
                'user_id' => $user->id,
            ]);

            AuditService::log(
                'ubah_entri_harian',
                $dailyEntry,
                $oldData,
                $dailyEntry->fresh()->toArray(),
                null,
                null,
                $user->id
            );
        });

        CalcService::recalculate(substr($tanggal, 0, 7));

        return redirect()
            ->route('daily.index', ['tanggal' => $tanggal])
            ->with('success', "Entri harian untuk {$material->nama} berhasil diperbarui.");
    }
}
