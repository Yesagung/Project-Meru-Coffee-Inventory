<?php

namespace App\Http\Controllers;

use App\Http\Requests\DecideAdjustmentRequest;
use App\Http\Requests\StoreAdjustmentRequest;
use App\Models\AdjustmentRequest;
use App\Models\OpnameItem;
use App\Models\WeeklyEntry;
use App\Services\AdjustmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdjustmentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = AdjustmentRequest::query()
            ->with(['material', 'opnameItem.opname', 'weeklyEntry', 'pengaju', 'pemutus'])
            ->latest();

        if ($user->isStaf()) {
            $query->whereHas('material', fn ($q) => $q->where('kategori', $user->pic_kategori));
        }

        if ($request->filled('status') && in_array($request->input('status'), ['menunggu', 'disetujui', 'ditolak'], true)) {
            $query->where('status', $request->input('status'));
        }

        $requests = $query->get();

        $unsubmittedItems = collect();
        if ($user->isStaf()) {
            $unsubmittedItems = OpnameItem::query()
                ->with(['material', 'opname'])
                ->where('selisih', '!=', 0)
                ->whereHas('material', fn ($q) => $q->where('kategori', $user->pic_kategori))
                ->whereDoesntHave('adjustmentRequest', fn ($q) => $q->whereIn('status', ['menunggu', 'disetujui']))
                ->latest()
                ->get();
        }

        return view('adjustments.index', [
            'requests' => $requests,
            'unsubmittedItems' => $unsubmittedItems,
            'user' => $user,
        ]);
    }

    public function store(StoreAdjustmentRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if (! empty($validated['opname_item_id'])) {
            $item = OpnameItem::query()->with('material')->findOrFail($validated['opname_item_id']);
            if (! $user->canAccessKategori($item->material->kategori)) {
                abort(403, 'Anda tidak memiliki akses untuk bahan kategori lain.');
            }

            try {
                AdjustmentService::submitFromOpnameItem($item, $validated['alasan'], $user);
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['alasan' => $e->getMessage()])->withInput();
            }
        } else {
            $entry = WeeklyEntry::query()->with('material')->findOrFail($validated['weekly_entry_id']);
            if (! $user->canAccessKategori($entry->material->kategori)) {
                abort(403, 'Anda tidak memiliki akses untuk bahan kategori lain.');
            }

            try {
                AdjustmentService::submitFromWeeklyEntry($entry, $validated['alasan'], $user);
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['alasan' => $e->getMessage()])->withInput();
            }
        }

        return redirect()
            ->route('adjustments.index')
            ->with('success', 'Pengajuan penyesuaian stok berhasil dikirim ke Owner.');
    }

    public function decide(DecideAdjustmentRequest $request, AdjustmentRequest $adjustment): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isOwner() || $adjustment->diajukan_oleh === $user->id) {
            abort(403, 'Anda tidak berwenang memutuskan pengajuan ini.');
        }

        $validated = $request->validated();

        try {
            AdjustmentService::decide(
                $adjustment,
                $validated['keputusan'],
                $validated['catatan_keputusan'] ?? null,
                $user
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['keputusan' => $e->getMessage()]);
        }

        $label = $validated['keputusan'] === 'disetujui' ? 'disetujui' : 'ditolak';

        return redirect()
            ->route('adjustments.index')
            ->with('success', "Pengajuan penyesuaian telah {$label}.");
    }
}
