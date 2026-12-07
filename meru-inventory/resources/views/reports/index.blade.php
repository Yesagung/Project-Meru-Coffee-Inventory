@extends('layouts.app')

@section('title', 'Laporan Persediaan')

@section('content')
@php
    /** @var \App\Models\Material|null $selectedMaterial */
    $selectedMaterial ??= null;
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h4 mb-0">Laporan Persediaan Bahan Baku</h1>
    <a href="{{ route('reports.export', ['bulan' => $bulan, 'kategori' => $user->isOwner() ? $kategoriFilter : null, 'material_id' => $selectedMaterialId]) }}" class="btn btn-outline-dark">
        <i class="bi bi-download me-1"></i> Ekspor CSV
    </a>
</div>

<form id="report-filter-form" method="GET" action="{{ route('reports.index') }}" class="card card-body mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label for="filter_bulan" class="form-label small">Bulan (YYYY-MM)</label>
            <input id="filter_bulan" type="month" name="bulan" value="{{ $bulan }}" class="form-control report-filter-control">
        </div>
        @if($user->isOwner())
            <div class="col-6 col-md-3">
                <label for="filter_kategori" class="form-label small">Kategori</label>
                <select id="filter_kategori" name="kategori" class="form-select report-filter-control">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoriList as $kat)
                        <option value="{{ $kat }}" {{ $kategoriFilter === $kat ? 'selected' : '' }}>{{ ucfirst($kat) }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-12 col-md-4">
            <label for="filter_material_id" class="form-label small">Filter Bahan (Riwayat)</label>
            <select id="filter_material_id" name="material_id" class="form-select report-filter-control">
                <option value="">Semua Bahan</option>
                @foreach($materials as $m)
                    <option value="{{ $m->id }}" {{ $selectedMaterialId === $m->id ? 'selected' : '' }}>
                        {{ $m->nama }} ({{ $m->kategoriLabel() }} - {{ $m->is_kritis ? 'Harian' : 'Mingguan' }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100">Tampilkan</button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

@if($selectedMaterial !== null)
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            Menampilkan laporan &amp; riwayat khusus bahan:
            <strong>{{ $selectedMaterial->nama }}</strong>
            ({{ $selectedMaterial->kategoriLabel() }},
            {{ $selectedMaterial->is_kritis ? 'Kritis / Dicatat Harian' : 'Non-kritis / Dicatat Mingguan' }})
            — Periode <strong>{{ $bulan }}</strong>.
        </div>
        <a href="{{ route('reports.index', ['bulan' => $bulan, 'kategori' => $user->isOwner() ? $kategoriFilter : null]) }}" class="btn btn-sm btn-outline-dark">
            Tampilkan Semua Bahan
        </a>
    </div>
@endif

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">1. Kepatuhan Jadwal Stock Opname</div>
    <div class="card-body">
        <div class="row g-3 text-center mb-3">
            <div class="col-6 col-md-3">
                <div class="border rounded p-2">
                    <div class="small text-muted">Total Jadwal</div>
                    <div class="fs-5 fw-bold">{{ $compliance['total'] }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2">
                    <div class="small text-muted">Selesai</div>
                    <div class="fs-5 fw-bold text-success">{{ $compliance['selesai'] }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2">
                    <div class="small text-muted">Terlewat</div>
                    <div class="fs-5 fw-bold text-danger">{{ $compliance['terlewat'] }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2">
                    <div class="small text-muted">Terjadwal</div>
                    <div class="fs-5 fw-bold text-primary">{{ $compliance['terjadwal'] }}</div>
                </div>
            </div>
        </div>
        @if($opnameDiscrepancies->isNotEmpty())
            <h2 class="h6">Selisih Hasil Opname {{ $selectedMaterial ? '— '.$selectedMaterial->nama : '' }}</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Bahan</th>
                            <th class="text-end">Sistem</th>
                            <th class="text-end">Fisik</th>
                            <th class="text-end">Selisih</th>
                            <th>Status Penyesuaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($opnameDiscrepancies as $item)
                            <tr>
                                <td>{{ \App\Support\Format::date($item->opname->tanggal_pelaksanaan ?? $item->opname->tanggal_jadwal) }}</td>
                                <td>{{ $item->material->nama }}</td>
                                <td class="text-end">{{ \App\Support\Format::qty($item->stok_sistem) }}</td>
                                <td class="text-end">{{ \App\Support\Format::qty($item->stok_fisik) }}</td>
                                <td class="text-end text-danger fw-bold">{{ \App\Support\Format::signedQty($item->selisih) }}</td>
                                <td>{{ $item->adjustmentRequest ? $item->adjustmentRequest->statusLabel() : 'Belum diajukan' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span>2. Rekap Kebutuhan &amp; Stok Terkini ({{ $bulan }})</span>
        <span class="badge text-bg-secondary">{{ $monthlyRecap->count() }} bahan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Bahan</th>
                    <th>Kategori</th>
                    <th>Sifat</th>
                    <th class="text-end">Stok Terkini</th>
                    <th class="text-end">Total Terima</th>
                    <th class="text-end">Total Terbuang</th>
                    <th class="text-end">Total Pemakaian</th>
                    <th class="text-end">Hari Stok Kosong</th>
                    <th class="text-end">ROP (Versi {{ $ropVersi }})</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyRecap as $recap)
                    @php $m = $recap['material']; @endphp
                    <tr>
                        <td class="fw-semibold">{{ $m->nama }}</td>
                        <td>{{ $m->kategoriLabel() }}</td>
                        <td>{{ $m->is_kritis ? 'Kritis' : 'Non-kritis' }}</td>
                        <td class="text-end">{{ \App\Support\Format::qty($recap['stok_terkini']) }} {{ $m->satuan_catat }}</td>
                        <td class="text-end">{{ \App\Support\Format::qty($recap['total_penerimaan']) }}</td>
                        <td class="text-end">{{ \App\Support\Format::qty($recap['total_terbuang']) }}</td>
                        <td class="text-end fw-semibold">{{ \App\Support\Format::qty($recap['total_pemakaian']) }}</td>
                        <td class="text-end">
                            @if($recap['hari_stok_kosong'] > 0)
                                <span class="badge text-bg-warning">{{ $recap['hari_stok_kosong'] }} hari (permintaan tidak terukur)</span>
                            @else
                                0
                            @endif
                        </td>
                        <td class="text-end">{{ $recap['calc'] ? \App\Support\Format::qty($recap['calc']->rop) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span>3. Riwayat Transaksi Harian {{ $selectedMaterial ? '— '.$selectedMaterial->nama : '' }} ({{ $bulan }})</span>
        <span class="badge text-bg-secondary">{{ $dailyTransactions->count() }} entri</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Bahan</th>
                    <th class="text-end">Stok Awal</th>
                    <th class="text-end">Terima</th>
                    <th class="text-end">Terbuang</th>
                    <th class="text-end">Pemakaian</th>
                    <th class="text-end">Stok Akhir</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dailyTransactions as $entry)
                    <tr>
                        <td>{{ \App\Support\Format::date($entry->tanggal) }}</td>
                        <td>{{ $entry->material->nama }}</td>
                        <td class="text-end">{{ $entry->stok_awal !== null ? \App\Support\Format::qty($entry->stok_awal) : '-' }}</td>
                        <td class="text-end">{{ \App\Support\Format::qty($entry->penerimaan) }}</td>
                        <td class="text-end">
                            {{ \App\Support\Format::qty($entry->terbuang) }}
                            @if($entry->alasan_terbuang)
                                <small class="text-muted">({{ $entry->alasan_terbuang }})</small>
                            @endif
                        </td>
                        <td class="text-end fw-semibold">{{ \App\Support\Format::qty($entry->pemakaian) }} {{ $entry->material->satuan_catat }}</td>
                        <td class="text-end">{{ $entry->stok_akhir !== null ? \App\Support\Format::qty($entry->stok_akhir) : '-' }}</td>
                        <td>
                            @if($entry->is_stok_kosong)
                                <span class="badge text-bg-warning">Stok kosong (data permintaan tidak terukur)</span>
                            @elseif($entry->is_import)
                                <span class="badge text-bg-secondary">Impor</span>
                            @else
                                {{ $entry->catatan ?? '-' }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-3">
                            @if($selectedMaterial && $selectedMaterial->mode_catat === 'mingguan')
                                Bahan <strong>{{ $selectedMaterial->nama }}</strong> bertipe Non-kritis (dicatat mingguan pada Bagian 4 di bawah).
                            @else
                                Tidak ada entri harian pada periode ini.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span>4. Riwayat Transaksi Mingguan Non-Kritis {{ $selectedMaterial ? '— '.$selectedMaterial->nama : '' }} ({{ $bulan }})</span>
        <span class="badge text-bg-secondary">{{ $weeklyTransactions->count() }} entri</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Minggu</th>
                    <th>Bahan</th>
                    <th class="text-end">Stok Awal</th>
                    <th class="text-end">Terima</th>
                    <th class="text-end">Terbuang</th>
                    <th class="text-end">Stok Akhir</th>
                    <th class="text-end">Pemakaian</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($weeklyTransactions as $entry)
                    <tr>
                        <td>{{ \App\Support\Format::date($entry->tanggal) }}</td>
                        <td>{{ $entry->minggu_ke }}</td>
                        <td>{{ $entry->material->nama }}</td>
                        <td class="text-end">{{ \App\Support\Format::qty($entry->stok_awal) }}</td>
                        <td class="text-end">{{ \App\Support\Format::qty($entry->penerimaan) }}</td>
                        <td class="text-end">{{ \App\Support\Format::qty($entry->terbuang) }}</td>
                        <td class="text-end">{{ \App\Support\Format::qty($entry->stok_akhir) }}</td>
                        <td class="text-end fw-semibold">{{ \App\Support\Format::qty($entry->pemakaian) }} {{ $entry->material->satuan_catat }}</td>
                        <td>
                            @if($entry->selisih_flag)
                                <span class="badge text-bg-warning">Selisih</span>
                            @else
                                <span class="badge text-bg-success">Normal</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-3">
                            @if($selectedMaterial && $selectedMaterial->mode_catat === 'harian')
                                Bahan <strong>{{ $selectedMaterial->nama }}</strong> bertipe Kritis (dicatat harian pada Bagian 3 di atas).
                            @else
                                Tidak ada entri mingguan pada periode ini.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('report-filter-form');
    if (!form) return;

    const kategoriSelect = document.getElementById('filter_kategori');
    const materialSelect = document.getElementById('filter_material_id');

    form.querySelectorAll('.report-filter-control').forEach(function (control) {
        control.addEventListener('change', function () {
            if (control === kategoriSelect && materialSelect) {
                materialSelect.value = '';
            }
            form.submit();
        });
    });
});
</script>
@endpush