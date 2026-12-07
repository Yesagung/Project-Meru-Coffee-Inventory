<?php

namespace App\Http\Controllers;

use App\Models\CalcResult;
use App\Models\Material;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParameterController extends Controller
{
    public function index(Request $request): View
    {
        $months = CalcResult::query()
            ->select('bulan')
            ->distinct()
            ->orderByDesc('bulan')
            ->pluck('bulan');

        $selectedBulan = $request->input('bulan', $months->first() ?? '2026-10');

        $materials = Material::query()
            ->where('is_kritis', true)
            ->orderBy('no')
            ->get();

        $results = CalcResult::query()
            ->where('bulan', $selectedBulan)
            ->get()
            ->groupBy('material_id');

        $rows = $materials->map(function (Material $material) use ($results) {
            $matResults = $results->get($material->id, collect())->keyBy('versi');

            return [
                'material' => $material,
                'A' => $matResults->get('A'),
                'B' => $matResults->get('B'),
            ];
        });

        $activeRopVersi = Setting::getValue('rop_versi', 'A') ?? 'A';

        return view('parameter.index', [
            'months' => $months,
            'selectedBulan' => $selectedBulan,
            'rows' => $rows,
            'activeRopVersi' => $activeRopVersi,
        ]);
    }

    public function updateVersion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rop_versi' => ['required', 'in:A,B'],
        ]);

        $old = Setting::getValue('rop_versi', 'A');
        Setting::setValue('rop_versi', $validated['rop_versi']);

        AuditService::log(
            'ubah_versi_rop',
            null,
            ['rop_versi' => $old],
            ['rop_versi' => $validated['rop_versi']],
            'settings',
            null,
            $request->user()->id
        );

        return redirect()
            ->route('parameter.index')
            ->with('success', "Versi acuan ROP dashboard diubah ke Versi {$validated['rop_versi']}.");
    }
}
