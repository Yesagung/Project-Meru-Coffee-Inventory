@extends('layouts.app')

@section('title', 'Parameter Safety Stock & Reorder Point')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h4 mb-0">Parameter Safety Stock (SS) &amp; Reorder Point (ROP)</h1>
        <small class="text-muted">
            Perhitungan otomatis berjalan saat data entri atau impor berubah (11 deret bahan kritis).
            Acuan aktif di Dashboard saat ini: <strong>Versi {{ $activeRopVersi }}</strong>
            ({{ $activeRopVersi === 'A' ? 'Semua hari' : 'Tanpa hari khusus' }}).
        </small>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <form method="GET" action="{{ route('parameter.index') }}" class="d-flex gap-2">
            <select name="bulan" class="form-select" onchange="this.form.submit()">
                @forelse($months as $m)
                    <option value="{{ $m }}" {{ $selectedBulan === $m ? 'selected' : '' }}>Bulan {{ $m }}</option>
                @empty
                    <option value="{{ $selectedBulan }}">{{ $selectedBulan }}</option>
                @endforelse
            </select>
            <button type="submit" class="btn btn-outline-dark">Tampilkan</button>
        </form>

        <form method="POST" action="{{ route('parameter.version') }}" class="d-flex gap-2">
            @csrf
            <select name="rop_versi" class="form-select" onchange="this.form.submit()">
                <option value="A" {{ $activeRopVersi === 'A' ? 'selected' : '' }}>Acuan Dashboard: Versi A (Semua hari)</option>
                <option value="B" {{ $activeRopVersi === 'B' ? 'selected' : '' }}>Acuan Dashboard: Versi B (Tanpa hari khusus)</option>
            </select>
            <button type="submit" class="btn btn-dark">Terapkan</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th rowspan="2" class="align-middle">Bahan</th>
                    <th rowspan="2" class="align-middle text-center">Satuan</th>
                    <th rowspan="2" class="align-middle text-center">L (hari)</th>
                    <th colspan="5" class="text-center {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">
                        Versi A (Semua Hari)
                        @if($activeRopVersi === 'A')
                            <span class="badge text-bg-primary ms-1">Aktif di Dashboard</span>
                        @endif
                    </th>
                    <th colspan="5" class="text-center {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">
                        Versi B (Tanpa Hari Khusus)
                        @if($activeRopVersi === 'B')
                            <span class="badge text-bg-primary ms-1">Aktif di Dashboard</span>
                        @endif
                    </th>
                </tr>
                <tr>
                    <th class="text-end {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">n</th>
                    <th class="text-end {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">d&#772;</th>
                    <th class="text-end {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">d maks</th>
                    <th class="text-end {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">SS</th>
                    <th class="text-end {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">ROP</th>
                    <th class="text-end {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">n</th>
                    <th class="text-end {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">d&#772;</th>
                    <th class="text-end {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">d maks</th>
                    <th class="text-end {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">SS</th>
                    <th class="text-end {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">ROP</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    @php
                        $m = $row['material'];
                        $a = $row['A'];
                        $b = $row['B'];
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $m->nama }}</td>
                        <td class="text-center">{{ $m->satuan_catat }}</td>
                        <td class="text-center">{{ $m->lead_time_hari }}</td>
                        <td class="text-end {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">{{ $a?->n_hari ?? '-' }}</td>
                        <td class="text-end {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">{{ $a ? \App\Support\Format::qty($a->d_rata, 3) : '-' }}</td>
                        <td class="text-end {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">{{ $a ? \App\Support\Format::qty($a->d_maks, 3) : '-' }}</td>
                        <td class="text-end {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">{{ $a ? \App\Support\Format::qty($a->ss, 3) : '-' }}</td>
                        <td class="text-end fw-bold {{ $activeRopVersi === 'A' ? 'table-primary' : '' }}">{{ $a ? \App\Support\Format::qty($a->rop, 3) : '-' }}</td>
                        <td class="text-end {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">{{ $b?->n_hari ?? '-' }}</td>
                        <td class="text-end {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">{{ $b ? \App\Support\Format::qty($b->d_rata, 3) : '-' }}</td>
                        <td class="text-end {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">{{ $b ? \App\Support\Format::qty($b->d_maks, 3) : '-' }}</td>
                        <td class="text-end {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">{{ $b ? \App\Support\Format::qty($b->ss, 3) : '-' }}</td>
                        <td class="text-end fw-bold {{ $activeRopVersi === 'B' ? 'table-primary' : '' }}">{{ $b ? \App\Support\Format::qty($b->rop, 3) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection