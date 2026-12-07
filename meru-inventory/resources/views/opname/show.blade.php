@extends('layouts.app')

@section('title', 'Detail Stock Opname')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h4 mb-0">Stock Opname Kategori {{ $opname->kategoriLabel() }}</h1>
        <small class="text-muted">
            Jadwal: {{ \App\Support\Format::date($opname->tanggal_jadwal) }} |
            Status: <strong>{{ $opname->statusLabel() }}</strong>
            @if($opname->tanggal_pelaksanaan)
                | Dilaksanakan: {{ \App\Support\Format::date($opname->tanggal_pelaksanaan) }}
            @endif
        </small>
    </div>
    <a href="{{ route('opname.index') }}" class="btn btn-outline-secondary">Kembali</a>
</div>

@if($opname->status !== 'selesai' && $user->isStaf())
    <form method="POST" action="{{ route('opname.execute', $opname) }}">
        @csrf
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">
                Input Hasil Hitung Fisik (Seluruh {{ $rows->count() }} Bahan Kategori {{ $opname->kategoriLabel() }})
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Bahan</th>
                            <th>Sifat</th>
                            <th class="text-end">Stok Sistem</th>
                            <th style="width: 180px;">Stok Fisik</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            @php $m = $row['material']; @endphp
                            <tr>
                                <td>{{ $m->no }}</td>
                                <td class="fw-semibold">{{ $m->nama }}</td>
                                <td>{{ $m->is_kritis ? 'Kritis' : 'Non-kritis' }}</td>
                                <td class="text-end">{{ \App\Support\Format::qty($row['stok_sistem']) }} {{ $m->satuan_catat }}</td>
                                <td>
                                    <div class="input-group">
                                        <input
                                            type="number"
                                            step="0.001"
                                            min="0"
                                            name="stok_fisik[{{ $m->id }}]"
                                            value="{{ old('stok_fisik.'.$m->id) }}"
                                            class="form-control"
                                            required
                                        >
                                        <span class="input-group-text">{{ $m->satuan_catat }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end">
                <button type="submit" class="btn btn-dark">Simpan Hasil Opname</button>
            </div>
        </div>
    </form>
@else
    <div class="card">
        <div class="card-header bg-white fw-semibold">
            Hasil Opname &amp; Penandaan Selisih
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Bahan</th>
                        <th class="text-end">Stok Sistem</th>
                        <th class="text-end">Stok Fisik</th>
                        <th class="text-end">Selisih (Fisik - Sistem)</th>
                        <th>Status / Penyesuaian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php
                            $m = $row['material'];
                            $item = $row['item'];
                        @endphp
                        @if($item)
                            <tr>
                                <td class="fw-semibold">{{ $m->nama }}</td>
                                <td class="text-end">{{ \App\Support\Format::qty($item->stok_sistem) }} {{ $m->satuan_catat }}</td>
                                <td class="text-end">{{ \App\Support\Format::qty($item->stok_fisik) }} {{ $m->satuan_catat }}</td>
                                <td class="text-end fw-bold {{ abs($item->selisih) > 0.000001 ? 'text-danger' : 'text-success' }}">
                                    {{ \App\Support\Format::signedQty($item->selisih) }} {{ $m->satuan_catat }}
                                </td>
                                <td>
                                    @if(abs($item->selisih) < 0.000001)
                                        <span class="badge text-bg-success">Sesuai</span>
                                    @elseif($item->adjustmentRequest)
                                        <span class="badge {{ $item->adjustmentRequest->status === 'disetujui' ? 'text-bg-success' : ($item->adjustmentRequest->status === 'ditolak' ? 'text-bg-danger' : 'text-bg-warning') }}">
                                            Penyesuaian: {{ $item->adjustmentRequest->statusLabel() }}
                                        </span>
                                    @elseif($user->isStaf())
                                        <form method="POST" action="{{ route('adjustments.store') }}" class="d-flex gap-2">
                                            @csrf
                                            <input type="hidden" name="opname_item_id" value="{{ $item->id }}">
                                            <input type="text" name="alasan" class="form-control form-control-sm" placeholder="Alasan selisih..." required>
                                            <button type="submit" class="btn btn-sm btn-warning text-nowrap">Ajukan</button>
                                        </form>
                                    @else
                                        <span class="badge text-bg-danger">Selisih (Belum diajukan Staf)</span>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">Belum ada hasil opname.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
