<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->filled('user_id') ? trim((string) $request->input('user_id')) : null;
        $aksi = $request->filled('aksi') ? trim((string) $request->input('aksi')) : null;
        $tanggalDari = $request->filled('tanggal_dari') ? trim((string) $request->input('tanggal_dari')) : null;
        $tanggalSampai = $request->filled('tanggal_sampai') ? trim((string) $request->input('tanggal_sampai')) : null;

        $query = AuditLog::query()->with('user')->latest('id');

        if ($userId === 'system') {
            $query->whereNull('user_id');
        } elseif ($userId !== null && ctype_digit($userId)) {
            $query->where('user_id', (int) $userId);
        } else {
            $userId = null;
        }

        if ($aksi !== null) {
            $query->where('aksi', $aksi);
        }

        if ($tanggalDari !== null) {
            $query->whereDate('created_at', '>=', $tanggalDari);
        }

        if ($tanggalSampai !== null) {
            $query->whereDate('created_at', '<=', $tanggalSampai);
        }

        $logs = $query->paginate(30)->withQueryString();

        // Daftar pengguna diambil dari tabel users yang tercatat di audit_logs atau seluruh users aktif
        $users = User::query()
            ->whereIn('id', AuditLog::query()->whereNotNull('user_id')->select('user_id'))
            ->orderBy('name')
            ->get();

        $hasSystemLogs = AuditLog::query()->whereNull('user_id')->exists();

        // Daftar aksi unik langsung dari tabel audit_logs
        $actions = AuditLog::query()
            ->select('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        return view('audit.index', [
            'logs' => $logs,
            'users' => $users,
            'hasSystemLogs' => $hasSystemLogs,
            'actions' => $actions,
            'filters' => [
                'user_id' => $userId,
                'aksi' => $aksi,
                'tanggal_dari' => $tanggalDari,
                'tanggal_sampai' => $tanggalSampai,
            ],
        ]);
    }
}