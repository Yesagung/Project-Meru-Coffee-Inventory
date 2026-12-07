<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExecuteOpnameRequest;
use App\Http\Requests\StoreOpnameRequest;
use App\Models\Material;
use App\Models\Opname;
use App\Services\AuditService;
use App\Services\OpnameService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpnameController extends Controller
{
    public function index(Request $request): View
    {
        OpnameService::refreshOverdueStatuses();

        $user = $request->user();

        $query = Opname::query()
            ->with('user')
            ->withCount('items')
            ->orderByDesc('tanggal_jadwal');

        if ($user->isStaf()) {
            $query->where('kategori', $user->pic_kategori);
        }

        return view('opname.index', [
            'opnames' => $query->get(),
            'user' => $user,
        ]);
    }

    public function store(StoreOpnameRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $opname = Opname::query()->create([
            'tanggal_jadwal' => $validated['tanggal_jadwal'],
            'kategori' => $validated['kategori'],
            'status' => 'terjadwal',
            'user_id' => $request->user()->id,
        ]);

        AuditService::log(
            'buat_jadwal_opname',
            $opname,
            null,
            $opname->toArray(),
            null,
            null,
            $request->user()->id
        );

        return redirect()
            ->route('opname.index')
            ->with('success', 'Jadwal stock opname berhasil dibuat.');
    }

    public function show(Request $request, Opname $opname): View
    {
        $user = $request->user();
        if (! $user->canAccessKategori($opname->kategori)) {
            abort(403, 'Anda tidak memiliki akses ke opname kategori lain.');
        }

        OpnameService::refreshOverdueStatuses();
        $opname->refresh();

        $materials = Material::query()
            ->where('kategori', $opname->kategori)
            ->where('is_active', true)
            ->orderBy('no')
            ->get();

        $items = $opname->items()
            ->with(['material', 'adjustmentRequest'])
            ->get()
            ->keyBy('material_id');

        $rows = $materials->map(function (Material $material) use ($items) {
            $item = $items->get($material->id);

            return [
                'material' => $material,
                'item' => $item,
                'stok_sistem' => $item ? $item->stok_sistem : StockService::current($material),
            ];
        });

        return view('opname.show', [
            'opname' => $opname,
            'rows' => $rows,
            'user' => $user,
        ]);
    }

    public function execute(ExecuteOpnameRequest $request, Opname $opname): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isStaf() || ! $user->canAccessKategori($opname->kategori)) {
            abort(403, 'Hanya Staf PIC kategori ini yang dapat melaksanakan opname.');
        }

        if ($opname->status === 'selesai') {
            return back()->withErrors(['opname' => 'Opname ini sudah selesai dilaksanakan.']);
        }

        OpnameService::execute($opname, $request->validated('stok_fisik'), $user);

        return redirect()
            ->route('opname.show', $opname)
            ->with('success', 'Stock opname selesai dicatat. Periksa selisih untuk pengajuan penyesuaian.');
    }

    public function destroy(Request $request, Opname $opname): RedirectResponse
    {
        if ($opname->status === 'selesai') {
            return back()->withErrors(['opname' => 'Jadwal opname yang sudah selesai tidak dapat dihapus.']);
        }

        $oldData = $opname->toArray();
        $id = $opname->id;
        $opname->delete();

        AuditService::log(
            'hapus_jadwal_opname',
            null,
            $oldData,
            null,
            'opnames',
            $id,
            $request->user()->id
        );

        return redirect()
            ->route('opname.index')
            ->with('success', 'Jadwal opname berhasil dihapus.');
    }
}
