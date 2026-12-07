@extends('layouts.app')

@section('title', 'Entri Mingguan Bahan Non-Kritis')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h4 mb-0">Entri Mingguan Non-Kritis ({{ ucfirst(auth()->user()->pic_kategori) }})</h1>
        <small class="text-muted">Minggu ke-{{ $mingguKe }} | Tanggal {{ \App\Support\Format::date($tanggal) }} | Terisi {{ $filledCount }} dari {{ $totalCount }} bahan</small>
    </div>
    <form method="GET" action="{{ route('weekly.index') }}" class="d-flex align-items-center gap-2">
        <label for="tanggal_filter" class="form-label mb-0 small">Tanggal:</label>
        <input type="date" id="tanggal_filter" name="tanggal" value="{{ $tanggal }}" max="{{ $today }}" class="form-control" style="max-width: 180px;">
        <button type="submit" class="btn btn-outline-dark">Pilih</button>
    </form>
</div>

<div class="row g-3">
    @foreach($materialStates as $state)
        @php
            $m = $state['material'];
            $entry = $state['entry'];
            $autoStokAwal = $state['auto_stok_awal'];
        @endphp
        <div class="col-12 col-lg-6">
            <div class="card h-100 {{ $entry ? ($entry->selisih_flag ? 'border-warning' : 'border-success') : '' }}">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold">{{ $m->nama }}</span>
                        <span class="text-muted small">({{ $m->satuan_catat }})</span>
                    </div>
                    @if($entry)
                        @if($entry->selisih_flag)
                            <span class="badge text-bg-warning">Tercatat (Selisih / Menunggu Persetujuan)</span>
                        @else
                            <span class="badge text-bg-success">Sudah diisi</span>
                        @endif
                    @else
                        <span class="badge text-bg-secondary">Belum diisi</span>
                    @endif
                </div>
                <div class="card-body">
                    @if($entry)
                        <dl class="row mb-0 small">
                            <dt class="col-5">Stok Awal</dt>
                            <dd class="col-7">{{ \App\Support\Format::qty($entry->stok_awal) }} {{ $m->satuan_catat }}</dd>
                            <dt class="col-5">Penerimaan</dt>
                            <dd class="col-7">{{ \App\Support\Format::qty($entry->penerimaan) }} {{ $m->satuan_catat }}</dd>
                            <dt class="col-5">Terbuang</dt>
                            <dd class="col-7">{{ \App\Support\Format::qty($entry->terbuang) }} {{ $m->satuan_catat }}</dd>
                            <dt class="col-5">Stok Akhir Fisik</dt>
                            <dd class="col-7">{{ \App\Support\Format::qty($entry->stok_akhir) }} {{ $m->satuan_catat }}</dd>
                            <dt class="col-5">Pemakaian Hitung</dt>
                            <dd class="col-7 fw-bold {{ $entry->selisih_flag ? 'text-danger' : '' }}">{{ \App\Support\Format::qty($entry->pemakaian) }} {{ $m->satuan_catat }}</dd>
                        </dl>
                    @else
                        <form method="POST" action="{{ route('weekly.store') }}">
                            @csrf
                            <input type="hidden" name="material_id" value="{{ $m->id }}">
                            <input type="hidden" name="tanggal" value="{{ $tanggal }}">

                            <div class="row g-2 mb-2">
                                <div class="col-6 col-sm-3">
                                    <label class="form-label small">Stok Awal</label>
                                    @if($autoStokAwal !== null)
                                        <input type="text" class="form-control" value="{{ \App\Support\Format::qty($autoStokAwal) }}" disabled>
                                        <input type="hidden" name="stok_awal" value="{{ $autoStokAwal }}">
                                    @else
                                        <input type="number" step="0.001" min="0" name="stok_awal" class="form-control" required>
                                    @endif
                                </div>
                                <div class="col-6 col-sm-3">
                                    <label class="form-label small">Penerimaan</label>
                                    <input type="number" step="0.001" min="0" name="penerimaan" value="0" class="form-control" required>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <label class="form-label small">Terbuang</label>
                                    <input type="number" step="0.001" min="0" name="terbuang" value="0" class="form-control" required>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <label class="form-label small">Stok Akhir Fisik</label>
                                    <input type="number" step="0.001" min="0" name="stok_akhir" class="form-control" required>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small">Alasan Terbuang (bila &gt; 0)</label>
                                <input type="text" name="alasan_terbuang" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label class="form-label small">Alasan Penyesuaian (wajib bila stok akhir melebihi stok tersedia)</label>
                                <input type="text" name="alasan_penyesuaian" class="form-control" placeholder="Isi bila pemakaian hitung negatif">
                            </div>

                            <button type="submit" class="btn btn-dark w-100">Simpan Entri Mingguan</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
