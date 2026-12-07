@extends('layouts.app')

@section('title', 'Master Bahan Baku')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h4 mb-0">Master Bahan Baku ({{ $materials->count() }} bahan)</h1>
        <small class="text-muted">Seluruh bahan minuman dan makanan Meru Coffee</small>
    </div>
    @if($user->isOwner())
        <a href="{{ route('materials.create') }}" class="btn btn-dark">
            <i class="bi bi-plus-lg me-1"></i> Tambah Bahan
        </a>
    @endif
</div>

<form id="materials-filter-form" method="GET" action="{{ route('materials.index') }}" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        @if($user->isOwner())
            <div class="col-12 col-sm-3">
                <label for="filter_kategori" class="form-label small">Kategori</label>
                <select id="filter_kategori" name="kategori" class="form-select material-filter-select">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoriList as $kat)
                        <option value="{{ $kat }}" {{ ($filters['kategori'] ?? '') === $kat ? 'selected' : '' }}>
                            {{ ucfirst($kat) }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-12 col-sm-3">
            <label for="filter_kelompok" class="form-label small">Kelompok</label>
            <select id="filter_kelompok" name="kelompok" class="form-select material-filter-select">
                <option value="">Semua Kelompok</option>
                @foreach($kelompokList as $kel)
                    <option value="{{ $kel }}" {{ ($filters['kelompok'] ?? '') === $kel ? 'selected' : '' }}>
                        {{ $kel }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-sm-2">
            <label for="filter_is_kritis" class="form-label small">Sifat</label>
            <select id="filter_is_kritis" name="is_kritis" class="form-select material-filter-select">
                <option value="">Semua</option>
                @foreach($sifatList as $sifat)
                    <option value="{{ $sifat }}" {{ ($filters['is_kritis'] ?? '') === $sifat ? 'selected' : '' }}>
                        {{ $sifat === '1' ? 'Kritis (Harian)' : 'Non-kritis (Mingguan)' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-sm-2">
            <label for="filter_q" class="form-label small">Cari Nama</label>
            <input id="filter_q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Nama bahan...">
        </div>
        <div class="col-12 col-sm-2 d-flex gap-2">
            <button type="submit" class="btn btn-outline-dark w-100">Filter</button>
            <a href="{{ route('materials.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Kategori / PIC</th>
                    <th>Kelompok</th>
                    <th>Mode</th>
                    <th>Satuan Beli</th>
                    <th>Isi/Satuan</th>
                    <th>Satuan Catat</th>
                    <th>Lead Time</th>
                    <th>Status Data</th>
                    @if($user->isOwner())
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($materials as $m)
                    <tr>
                        <td>{{ $m->no }}</td>
                        <td class="fw-semibold">
                            {{ $m->nama }}
                            @if(!$m->is_active)
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td>{{ $m->kategoriLabel() }} ({{ $m->picLabel() }})</td>
                        <td>{{ $m->kelompok ?? '-' }}</td>
                        <td>
                            @if($m->is_kritis)
                                <span class="badge text-bg-danger">Kritis / Harian</span>
                            @else
                                <span class="badge text-bg-secondary">Non-kritis / Mingguan</span>
                            @endif
                        </td>
                        <td>{{ $m->satuan_beli ?? '-' }}</td>
                        <td>{{ $m->isi_per_satuan_beli ?? '-' }}</td>
                        <td>
                            {{ $m->satuan_catat ?? '-' }}
                            @if($m->konversi_ke_satuan_catat)
                                <div class="small text-muted">1 kg &approx; {{ \App\Support\Format::qty($m->konversi_ke_satuan_catat) }} {{ $m->satuan_catat }}</div>
                            @endif
                        </td>
                        <td>{{ $m->lead_time_hari ? $m->lead_time_hari.' hari' : '-' }}</td>
                        <td>
                            @if($m->status_data)
                                <span class="badge {{ str_contains(strtolower($m->status_data), 'terkonfirmasi') ? 'text-bg-success' : 'text-bg-warning' }}">
                                    {{ $m->status_data }}
                                </span>
                            @else
                                -
                            @endif
                        </td>
                        @if($user->isOwner())
                            <td class="text-nowrap">
                                <a href="{{ route('materials.edit', $m) }}" class="btn btn-sm btn-outline-dark">Ubah</a>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $user->isOwner() ? 11 : 10 }}" class="text-center text-muted py-3">Tidak ada bahan ditemukan.</td>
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
    const form = document.getElementById('materials-filter-form');
    if (!form) return;

    const kategoriSelect = document.getElementById('filter_kategori');
    const kelompokSelect = document.getElementById('filter_kelompok');

    form.querySelectorAll('.material-filter-select').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select === kategoriSelect && kelompokSelect) {
                kelompokSelect.value = '';
            }
            form.submit();
        });
    });
});
</script>
@endpush