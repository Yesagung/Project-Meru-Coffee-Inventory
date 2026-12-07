<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpecialDayRequest;
use App\Models\SpecialDay;
use App\Services\AuditService;
use App\Services\CalcService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpecialDayController extends Controller
{
    public function index(): View
    {
        $specialDays = SpecialDay::query()
            ->with('user')
            ->orderByDesc('tanggal')
            ->get();

        return view('special_days.index', [
            'specialDays' => $specialDays,
        ]);
    }

    public function store(StoreSpecialDayRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $day = SpecialDay::query()->create([
            'tanggal' => $validated['tanggal'],
            'keterangan' => $validated['keterangan'],
            'user_id' => $request->user()->id,
        ]);

        AuditService::log(
            'tambah_hari_khusus',
            $day,
            null,
            $day->toArray(),
            null,
            null,
            $request->user()->id
        );

        CalcService::recalculate($day->tanggal->format('Y-m'));

        return redirect()
            ->route('special-days.index')
            ->with('success', 'Hari khusus berhasil ditambahkan.');
    }

    public function destroy(Request $request, SpecialDay $specialDay): RedirectResponse
    {
        $bulan = $specialDay->tanggal->format('Y-m');
        $oldData = $specialDay->toArray();
        $id = $specialDay->id;

        $specialDay->delete();

        AuditService::log(
            'hapus_hari_khusus',
            null,
            $oldData,
            null,
            'special_days',
            $id,
            $request->user()->id
        );

        CalcService::recalculate($bulan);

        return redirect()
            ->route('special-days.index')
            ->with('success', 'Hari khusus berhasil dihapus.');
    }
}
