<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaterialRequest;
use App\Http\Requests\UpdateMaterialRequest;
use App\Models\Material;
use App\Services\AuditService;
use App\Services\CalcService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isStaf() && $request->filled('kategori') && $request->input('kategori') !== $user->pic_kategori) {
            abort(403, 'Anda hanya dapat melihat bahan kategori Anda.');
        }

        $kategori = $user->isStaf()
            ? $user->pic_kategori
            : ($request->filled('kategori') ? trim((string) $request->input('kategori')) : null);

        $kelompok = $request->filled('kelompok') ? trim((string) $request->input('kelompok')) : null;
        $isKritisRaw = $request->input('is_kritis');
        $isKritis = ($isKritisRaw !== null && $isKritisRaw !== '' && in_array((string) $isKritisRaw, ['0', '1'], true))
            ? (string) $isKritisRaw
            : null;
        $search = $request->filled('q') ? trim((string) $request->input('q')) : null;

        // Ambil daftar kategori aktual dari database sesuai hak akses
        $kategoriList = Material::query()
            ->when($user->isStaf(), fn ($q) => $q->where('kategori', $user->pic_kategori))
            ->whereNotNull('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        if ($kategori !== null && ! $kategoriList->contains($kategori)) {
            $kategori = null;
        }

        // Ambil daftar kelompok aktual dari database mengikuti kategori yang dipilih
        $kelompokList = Material::query()
            ->when($kategori !== null, fn ($q) => $q->where('kategori', $kategori))
            ->whereNotNull('kelompok')
            ->where('kelompok', '!=', '')
            ->distinct()
            ->orderBy('kelompok')
            ->pluck('kelompok');

        // Jika kelompok sebelumnya tidak termasuk dalam kategori yang baru dipilih, abaikan kelompok lama
        if ($kelompok !== null && $kategori !== null && ! $kelompokList->contains($kelompok)) {
            $kelompok = null;
        }

        // Ambil daftar sifat (is_kritis) aktual dari database
        $sifatList = Material::query()
            ->when($kategori !== null, fn ($q) => $q->where('kategori', $kategori))
            ->select('is_kritis')
            ->distinct()
            ->orderByDesc('is_kritis')
            ->pluck('is_kritis')
            ->map(fn ($val) => (bool) $val ? '1' : '0')
            ->unique()
            ->values();

        $query = Material::query()
            ->withCount(['dailyEntries', 'weeklyEntries', 'opnameItems', 'stockAdjustments'])
            ->orderBy('no');

        if ($kategori !== null) {
            $query->where('kategori', $kategori);
        }

        if ($kelompok !== null) {
            $query->where('kelompok', $kelompok);
        }

        if ($isKritis !== null) {
            $query->where('is_kritis', (int) $isKritis);
        }

        if ($search !== null) {
            $query->where('nama', 'like', "%{$search}%");
        }

        $materials = $query->get();

        return view('materials.index', [
            'materials' => $materials,
            'kategoriList' => $kategoriList,
            'kelompokList' => $kelompokList,
            'sifatList' => $sifatList,
            'filters' => [
                'kategori' => $user->isOwner() ? $kategori : null,
                'kelompok' => $kelompok,
                'is_kritis' => $isKritis,
                'q' => $search,
            ],
            'user' => $user,
        ]);
    }

    public function create(): View
    {
        return view('materials.form', [
            'material' => null,
            'lockedUnit' => false,
        ]);
    }

    public function store(StoreMaterialRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isKritis = (bool) $validated['is_kritis'];
        $nextNo = (int) Material::withTrashed()->max('no') + 1;

        $material = DB::transaction(function () use ($validated, $isKritis, $nextNo, $request) {
            $material = Material::query()->create([
                'no' => $nextNo,
                'kategori' => $validated['kategori'],
                'kelompok' => $validated['kelompok'] ?? null,
                'nama' => $validated['nama'],
                'is_kritis' => $isKritis,
                'mode_catat' => $isKritis ? 'harian' : 'mingguan',
                'satuan_beli' => $validated['satuan_beli'] ?? null,
                'isi_per_satuan_beli' => $validated['isi_per_satuan_beli'] ?? null,
                'satuan_catat' => $validated['satuan_catat'],
                'konversi_ke_satuan_catat' => $validated['konversi_ke_satuan_catat'] ?? null,
                'pic_kategori' => $validated['kategori'],
                'lead_time_hari' => $isKritis ? (int) $validated['lead_time_hari'] : null,
                'status_data' => $validated['status_data'] ?? 'Terkonfirmasi',
                'is_active' => true,
            ]);

            AuditService::log(
                'tambah_bahan',
                $material,
                null,
                $material->toArray(),
                null,
                null,
                $request->user()->id
            );

            return $material;
        });

        return redirect()
            ->route('materials.index')
            ->with('success', "Bahan {$material->nama} berhasil ditambahkan.");
    }

    public function edit(Material $material): View
    {
        return view('materials.form', [
            'material' => $material,
            'lockedUnit' => $material->hasTransactions(),
        ]);
    }

    public function update(UpdateMaterialRequest $request, Material $material): RedirectResponse
    {
        $validated = $request->validated();
        $hasTransactions = $material->hasTransactions();

        if ($hasTransactions && isset($validated['satuan_catat']) && $validated['satuan_catat'] !== $material->satuan_catat) {
            return back()
                ->withErrors(['satuan_catat' => 'Satuan catat terkunci karena bahan ini sudah memiliki transaksi.'])
                ->withInput();
        }

        $isKritis = (bool) $validated['is_kritis'];
        $satuanCatat = $hasTransactions ? $material->satuan_catat : ($validated['satuan_catat'] ?? $material->satuan_catat);

        if (! $hasTransactions && empty($satuanCatat)) {
            return back()
                ->withErrors(['satuan_catat' => 'Satuan catat wajib diisi.'])
                ->withInput();
        }

        DB::transaction(function () use ($material, $validated, $isKritis, $satuanCatat, $request) {
            $oldData = $material->toArray();

            $material->update([
                'nama' => $validated['nama'],
                'kategori' => $validated['kategori'],
                'kelompok' => $validated['kelompok'] ?? null,
                'is_kritis' => $isKritis,
                'mode_catat' => $isKritis ? 'harian' : 'mingguan',
                'satuan_beli' => $validated['satuan_beli'] ?? null,
                'isi_per_satuan_beli' => $validated['isi_per_satuan_beli'] ?? null,
                'satuan_catat' => $satuanCatat,
                'konversi_ke_satuan_catat' => $validated['konversi_ke_satuan_catat'] ?? null,
                'pic_kategori' => $validated['kategori'],
                'lead_time_hari' => $isKritis ? (int) $validated['lead_time_hari'] : null,
                'status_data' => $validated['status_data'] ?? $material->status_data,
                'is_active' => (bool) $validated['is_active'],
            ]);

            AuditService::log(
                'ubah_bahan',
                $material,
                $oldData,
                $material->fresh()->toArray(),
                null,
                null,
                $request->user()->id
            );
        });

        if ($isKritis) {
            CalcService::recalculate(now()->format('Y-m'));
        }

        return redirect()
            ->route('materials.index')
            ->with('success', "Data bahan {$material->nama} berhasil diperbarui.");
    }

    public function destroy(Request $request, Material $material): RedirectResponse
    {
        DB::transaction(function () use ($material, $request) {
            $oldData = $material->toArray();
            $material->update(['is_active' => false]);
            $material->delete();

            AuditService::log(
                'nonaktifkan_bahan',
                $material,
                $oldData,
                $material->fresh()->toArray(),
                null,
                null,
                $request->user()->id
            );
        });

        return redirect()
            ->route('materials.index')
            ->with('success', "Bahan {$material->nama} dinonaktifkan.");
    }
}