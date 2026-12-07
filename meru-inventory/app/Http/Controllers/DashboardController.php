<?php

namespace App\Http\Controllers;

use App\Models\AdjustmentRequest;
use App\Models\Material;
use App\Models\Opname;
use App\Models\Setting;
use App\Services\OpnameService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        OpnameService::refreshOverdueStatuses();

        $user = $request->user();
        $ropVersi = Setting::getValue('rop_versi', 'A') ?? 'A';

        $criticalQuery = Material::query()
            ->where('is_kritis', true)
            ->where('is_active', true)
            ->orderBy('no');

        $allActiveMaterialsQuery = Material::query()->where('is_active', true);

        if ($user->isStaf()) {
            $criticalQuery->where('kategori', $user->pic_kategori);
            $allActiveMaterialsQuery->where('kategori', $user->pic_kategori);
        }

        $criticalMaterials = $criticalQuery->get();
        $totalActiveMaterials = $allActiveMaterialsQuery->count();

        $criticalRows = $criticalMaterials->map(function (Material $material) use ($ropVersi) {
            $stok = StockService::current($material);
            $calc = StockService::activeRopFor($material, $ropVersi);
            $rop = $calc?->rop;
            $ss = $calc?->ss;
            $status = StockService::warningStatus($stok, $rop);

            return [
                'material' => $material,
                'stok' => $stok,
                'ss' => $ss,
                'rop' => $rop,
                'bulan' => $calc?->bulan,
                'status' => $status,
                'status_label' => StockService::warningLabel($status),
            ];
        });

        $warnings = $criticalRows->whereIn('status', ['waspada', 'perlu_dipesan'])->values();

        $opnameQuery = Opname::query()
            ->whereIn('status', ['terjadwal', 'terlewat'])
            ->orderBy('tanggal_jadwal');

        if ($user->isStaf()) {
            $opnameQuery->where('kategori', $user->pic_kategori);
        }
        $upcomingOpnames = $opnameQuery->limit(5)->get();

        $pendingAdjustmentsQuery = AdjustmentRequest::query()
            ->with(['material', 'pengaju'])
            ->where('status', 'menunggu')
            ->latest();

        if ($user->isStaf()) {
            $pendingAdjustmentsQuery->whereHas('material', fn ($q) => $q->where('kategori', $user->pic_kategori));
        }

        $pendingAdjustments = $pendingAdjustmentsQuery->limit(5)->get();
        $pendingAdjustmentsCount = (clone $pendingAdjustmentsQuery)->count();

        return view('dashboard.index', [
            'user' => $user,
            'ropVersi' => $ropVersi,
            'totalActiveMaterials' => $totalActiveMaterials,
            'criticalRows' => $criticalRows,
            'warnings' => $warnings,
            'upcomingOpnames' => $upcomingOpnames,
            'pendingAdjustments' => $pendingAdjustments,
            'pendingAdjustmentsCount' => $pendingAdjustmentsCount,
        ]);
    }
}
