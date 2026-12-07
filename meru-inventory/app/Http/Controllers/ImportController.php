<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportCsvRequest;
use App\Services\ImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function index(): View
    {
        return view('import.index', [
            'importReport' => session('import_report'),
        ]);
    }

    public function store(ImportCsvRequest $request): RedirectResponse
    {
        try {
            $report = ImportService::importDailyCsv(
                $request->file('file')->getRealPath(),
                $request->user()->id,
                true
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()
            ->route('import.index')
            ->with('import_report', $report)
            ->with('success', "Impor selesai: {$report['berhasil']} baris berhasil, {$report['gagal']} baris ditolak.");
    }

    public function seedOctober(Request $request): RedirectResponse
    {
        $path = database_path('seed-data/daily_october_2026.csv');
        $report = ImportService::importDailyCsv($path, $request->user()->id, true);

        return redirect()
            ->route('import.index')
            ->with('import_report', $report)
            ->with('success', "Impor data Oktober 2026 selesai: {$report['berhasil']} baris berhasil, {$report['gagal']} baris ditolak.");
    }
}
