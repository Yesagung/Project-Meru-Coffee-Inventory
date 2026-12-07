@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h4 mb-0">Dashboard Persediaan</h1>
        <small class="text-muted">Acuan ROP aktif: Versi {{ $ropVersi }} ({{ $ropVersi === 'A' ? 'Semua hari' : 'Tanpa hari khusus' }})</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($user->isStaf())
            <a href="{{ route('daily.index') }}" class="btn btn-dark">Entri Harian</a>
            <a href="{{ route('weekly.index') }}" class="btn btn-outline-dark">Entri Mingguan</a>
        @endif
        <a href="{{ route('opname.index') }}" class="btn btn-outline-secondary">Stock Opname</a>
    </div>
</div>

@if($warnings->isNotEmpty())
    <div class="alert alert-danger border-danger shadow-sm mb-4" role="alert">
        <div class="fw-bold mb-1">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Peringatan Stok Bahan Kritis ({{ $warnings->count() }} bahan mencapai atau di bawah ROP)
        </div>
        <ul class="mb-0 ps-3">
            @foreach($warnings as $w)
                <li>
                    <strong>{{ $w['material']->nama }}</strong> ({{ $w['status_label'] }}):
                    Stok {{ \App\Support\Format::qty($w['stok']) }} {{ $w['material']->satuan_catat }}
                    / ROP {{ \App\Support\Format::qty($w['rop']) }} {{ $w['material']->satuan_catat }}
                </li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small">Total Bahan Aktif</div>
                <div class="fs-4 fw-bold">{{ $totalActiveMaterials }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small">Bahan Kritis</div>
                <div class="fs-4 fw-bold">{{ $criticalRows->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card h-100 {{ $warnings->isNotEmpty() ? 'border-danger' : '' }}">
            <div class="card-body">
                <div class="text-muted small">Perlu Perhatian (&le; ROP)</div>
                <div class="fs-4 fw-bold {{ $warnings->isNotEmpty() ? 'text-danger' : 'text-success' }}">{{ $warnings->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small">Penyesuaian Menunggu</div>
                <div class="fs-4 fw-bold">{{ $pendingAdjustmentsCount }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">
        Status Stok Bahan Kritis (Hanya {{ $criticalRows->count() }} Deret Kritis)
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Bahan</th>
                    <th>Kategori / PIC</th>
                    <th class="text-end">Stok Sistem</th>
                    <th class="text-end">Safety Stock (SS)</th>
                    <th class="text-end">Reorder Point (ROP)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($criticalRows as $row)
                    <tr>
                        <td class="fw-semibold">{{ $row['material']->nama }}</td>
                        <td>{{ $row['material']->kategoriLabel() }} ({{ $row['material']->picLabel() }})</td>
                        <td class="text-end">{{ \App\Support\Format::qty($row['stok']) }} {{ $row['material']->satuan_catat }}</td>
                        <td class="text-end">
                            @if($row['ss'] !== null)
                                {{ \App\Support\Format::qty($row['ss']) }} {{ $row['material']->satuan_catat }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($row['rop'] !== null)
                                {{ \App\Support\Format::qty($row['rop']) }} {{ $row['material']->satuan_catat }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($row['status'] === 'aman')
                                <span class="badge text-bg-success badge-status"><i class="bi bi-check-circle me-1"></i>Aman</span>
                            @elseif($row['status'] === 'waspada')
                                <span class="badge text-bg-warning badge-status"><i class="bi bi-exclamation-circle me-1"></i>Waspada</span>
                            @elseif($row['status'] === 'perlu_dipesan')
                                <span class="badge text-bg-danger badge-status"><i class="bi bi-exclamation-triangle me-1"></i>Perlu dipesan</span>
                            @else
                                <span class="badge text-bg-secondary badge-status">Belum dihitung</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">Belum ada bahan kritis.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Jadwal Opname Terdekat</span>
                <a href="{{ route('opname.index') }}" class="small text-decoration-none">Lihat semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal Jadwal</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($upcomingOpnames as $op)
                            <tr>
                                <td>{{ \App\Support\Format::date($op->tanggal_jadwal) }}</td>
                                <td>{{ $op->kategoriLabel() }}</td>
                                <td>
                                    @if($op->status === 'terjadwal')
                                        <span class="badge text-bg-primary">Terjadwal</span>
                                    @elseif($op->status === 'terlewat')
                                        <span class="badge text-bg-danger">Terlewat</span>
                                    @else
                                        <span class="badge text-bg-success">Selesai</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('opname.show', $op) }}" class="btn btn-sm btn-outline-dark">Buka</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">Tidak ada jadwal opname aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Pengajuan Penyesuaian Menunggu</span>
                <a href="{{ route('adjustments.index') }}" class="small text-decoration-none">Lihat semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Bahan</th>
                            <th class="text-end">Selisih</th>
                            <th>Pengaju</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingAdjustments as $adj)
                            <tr>
                                <td>{{ $adj->material->nama }}</td>
                                <td class="text-end">{{ \App\Support\Format::signedQty($adj->selisih) }} {{ $adj->material->satuan_catat }}</td>
                                <td>{{ $adj->pengaju->name }}</td>
                                <td><span class="badge text-bg-warning">Menunggu</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">Tidak ada pengajuan menunggu.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
