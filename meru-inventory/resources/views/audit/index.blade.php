@extends('layouts.app')

@section('title', 'Audit Trail')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 mb-0">Audit Trail (Read-Only)</h1>
        <small class="text-muted">Seluruh catatan aktivitas perubahan stok, master, dan persetujuan</small>
    </div>
</div>

<form id="audit-filter-form" method="GET" action="{{ route('audit.index') }}" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label for="filter_user_id" class="form-label small">Pengguna</label>
            <select id="filter_user_id" name="user_id" class="form-select audit-filter-select">
                <option value="">Semua Pengguna</option>
                @if($hasSystemLogs)
                    <option value="system" {{ ($filters['user_id'] ?? '') === 'system' ? 'selected' : '' }}>
                        Sistem (Tanpa Pengguna)
                    </option>
                @endif
                @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ (string) ($filters['user_id'] ?? '') === (string) $u->id ? 'selected' : '' }}>
                        {{ $u->name }} ({{ $u->username }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="filter_aksi" class="form-label small">Aksi</label>
            <select id="filter_aksi" name="aksi" class="form-select audit-filter-select">
                <option value="">Semua Aksi</option>
                @foreach($actions as $a)
                    <option value="{{ $a }}" {{ ($filters['aksi'] ?? '') === $a ? 'selected' : '' }}>
                        {{ $a }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filter_tanggal_dari" class="form-label small">Dari Tanggal</label>
            <input id="filter_tanggal_dari" type="date" name="tanggal_dari" value="{{ $filters['tanggal_dari'] ?? '' }}" class="form-control">
        </div>
        <div class="col-6 col-md-2">
            <label for="filter_tanggal_sampai" class="form-label small">Sampai Tanggal</label>
            <input id="filter_tanggal_sampai" type="date" name="tanggal_sampai" value="{{ $filters['tanggal_sampai'] ?? '' }}" class="form-control">
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100">Filter</button>
            <a href="{{ route('audit.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Tabel</th>
                    <th>ID</th>
                    <th>IP</th>
                    <th>Perubahan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-nowrap">{{ \App\Support\Format::dateTime($log->created_at) }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td><span class="badge text-bg-secondary">{{ $log->aksi }}</span></td>
                        <td>{{ $log->tabel }}</td>
                        <td>{{ $log->record_id ?? '-' }}</td>
                        <td>{{ $log->ip ?? '-' }}</td>
                        <td class="small">
                            @if($log->data_lama)
                                <div><strong>Lama:</strong> <code>{{ json_encode($log->data_lama, JSON_UNESCAPED_UNICODE) }}</code></div>
                            @endif
                            @if($log->data_baru)
                                <div><strong>Baru:</strong> <code>{{ json_encode($log->data_baru, JSON_UNESCAPED_UNICODE) }}</code></div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-3">Belum ada catatan audit.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="card-footer bg-white">
            {{ $logs->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('audit-filter-form');
    if (!form) return;

    form.querySelectorAll('.audit-filter-select').forEach(function (select) {
        select.addEventListener('change', function () {
            form.submit();
        });
    });
});
</script>
@endpush