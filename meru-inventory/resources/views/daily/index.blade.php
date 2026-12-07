@extends('layouts.app')

@section('title', 'Entri Harian Bahan Kritis')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h4 mb-0">Entri Harian Bahan Kritis ({{ ucfirst(auth()->user()->pic_kategori) }})</h1>
        <small class="text-muted">Terisi {{ $filledCount }} dari {{ $totalCount }} bahan pada {{ \App\Support\Format::date($tanggal) }}</small>
    </div>
    <form method="GET" action="{{ route('daily.index') }}" class="d-flex align-items-center gap-2">
        <label for="tanggal_filter" class="form-label mb-0 small">Tanggal:</label>
        <input type="date" id="tanggal_filter" name="tanggal" value="{{ $tanggal }}" max="{{ $today }}" class="form-control" style="max-width: 180px;">
        <button type="submit" class="btn btn-outline-dark">Pilih</button>
    </form>
</div>

@if($isSpecialDay)
    <div class="alert alert-info">
        <i class="bi bi-calendar-event me-1"></i> Tanggal {{ \App\Support\Format::date($tanggal) }} ditandai sebagai <strong>Hari Khusus (Event)</strong>.
    </div>
@endif

<div class="row g-3">
    @foreach($materialStates as $state)
        @php
            $m = $state['material'];
            $entry = $state['entry'];
            $autoStokAwal = $state['auto_stok_awal'];
            $defaultMode = $state['default_mode'];
        @endphp
        <div class="col-12 col-lg-6">
            <div class="card h-100 {{ $entry ? 'border-success' : '' }}">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold">{{ $m->nama }}</span>
                        <span class="text-muted small">({{ $m->satuan_catat }})</span>
                    </div>
                    @if($entry)
                        @if($entry->is_stok_kosong)
                            <span class="badge text-bg-warning">Sudah diisi (Stok kosong)</span>
                        @else
                            <span class="badge text-bg-success">Sudah diisi</span>
                        @endif
                    @else
                        <span class="badge text-bg-secondary">Belum diisi</span>
                    @endif
                </div>
                <div class="card-body">
                    @if($m->konversi_ke_satuan_catat)
                        <div class="alert alert-light border small py-2 mb-3">
                            Bantuan konversi {{ $m->nama }}: 1 {{ $m->satuan_beli ?? 'kg' }} &approx; {{ \App\Support\Format::qty($m->konversi_ke_satuan_catat) }} {{ $m->satuan_catat }}. Input tetap dalam {{ $m->satuan_catat }}.
                        </div>
                    @endif

                    @if($entry && !$state['can_edit'])
                        <dl class="row mb-0 small">
                            <dt class="col-5">Stok Awal</dt>
                            <dd class="col-7">{{ $entry->stok_awal !== null ? \App\Support\Format::qty($entry->stok_awal).' '.$m->satuan_catat : '-' }}</dd>
                            <dt class="col-5">Penerimaan</dt>
                            <dd class="col-7">{{ \App\Support\Format::qty($entry->penerimaan) }} {{ $m->satuan_catat }}</dd>
                            <dt class="col-5">Terbuang/Rusak</dt>
                            <dd class="col-7">{{ \App\Support\Format::qty($entry->terbuang) }} {{ $m->satuan_catat }} @if($entry->alasan_terbuang) ({{ $entry->alasan_terbuang }}) @endif</dd>
                            <dt class="col-5">Pemakaian</dt>
                            <dd class="col-7 fw-bold">{{ \App\Support\Format::qty($entry->pemakaian) }} {{ $m->satuan_catat }}</dd>
                            <dt class="col-5">Stok Akhir</dt>
                            <dd class="col-7">{{ $entry->stok_akhir !== null ? \App\Support\Format::qty($entry->stok_akhir).' '.$m->satuan_catat : '-' }}</dd>
                        </dl>
                        <div class="text-muted small mt-2">Entri berumur &gt; 1 hari atau hasil impor tidak dapat diubah langsung.</div>
                    @else
                        <form method="POST" action="{{ $entry ? route('daily.update', $entry) : route('daily.store') }}">
                            @csrf
                            @if($entry)
                                @method('PUT')
                            @else
                                <input type="hidden" name="material_id" value="{{ $m->id }}">
                                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                            @endif

                            <div class="row g-2 mb-2">
                                <div class="col-12 col-sm-4">
                                    <label class="form-label small">Stok Awal ({{ $m->satuan_catat }})</label>
                                    @if($autoStokAwal !== null)
                                        <input type="text" class="form-control" value="{{ \App\Support\Format::qty($autoStokAwal) }}" disabled>
                                        <input type="hidden" name="stok_awal" value="{{ $autoStokAwal }}">
                                    @else
                                        <input type="number" step="0.001" min="0" name="stok_awal" value="{{ $entry?->stok_awal ?? '' }}" class="form-control" required placeholder="Manual hari pertama">
                                    @endif
                                </div>
                                <div class="col-6 col-sm-4">
                                    <label class="form-label small">Penerimaan</label>
                                    <input type="number" step="0.001" min="0" name="penerimaan" value="{{ $entry?->penerimaan ?? 0 }}" class="form-control" required>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <label class="form-label small">Terbuang/Rusak</label>
                                    <input type="number" step="0.001" min="0" name="terbuang" value="{{ $entry?->terbuang ?? 0 }}" class="form-control" required>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small">Alasan Terbuang (wajib bila terbuang &gt; 0)</label>
                                <input type="text" name="alasan_terbuang" value="{{ $entry?->alasan_terbuang ?? '' }}" class="form-control" placeholder="Misal: basi, tumpah, rusak">
                            </div>

                            <div class="mb-2">
                                <label class="form-label small">Cara Input</label>
                                <select name="input_mode" class="form-select daily-mode-select" data-target="mat-{{ $m->id }}">
                                    <option value="stok_akhir" {{ $defaultMode === 'stok_akhir' ? 'selected' : '' }}>Isi Stok Akhir (hitung pemakaian)</option>
                                    <option value="pemakaian" {{ $defaultMode === 'pemakaian' ? 'selected' : '' }}>Isi Pemakaian (hitung stok akhir)</option>
                                </select>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-12 col-sm-6 mode-stok-akhir-{{ $m->id }}" style="{{ $defaultMode === 'pemakaian' ? 'display:none;' : '' }}">
                                    <label class="form-label small">Stok Akhir ({{ $m->satuan_catat }})</label>
                                    <input type="number" step="0.001" min="0" name="stok_akhir" value="{{ $entry?->stok_akhir ?? '' }}" class="form-control">
                                </div>
                                <div class="col-12 col-sm-6 mode-pemakaian-{{ $m->id }}" style="{{ $defaultMode === 'stok_akhir' ? 'display:none;' : '' }}">
                                    <label class="form-label small">Pemakaian ({{ $m->satuan_catat }})</label>
                                    <input type="number" step="0.001" min="0" name="pemakaian" value="{{ $entry?->pemakaian ?? '' }}" class="form-control">
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small">Catatan</label>
                                    <input type="text" name="catatan" value="{{ $entry?->catatan ?? '' }}" class="form-control">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-dark w-100">
                                {{ $entry ? 'Perbarui Entri' : 'Simpan Entri' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.daily-mode-select').forEach(function (select) {
    const target = select.dataset.target.replace('mat-', '');
    const toggleFields = function () {
        const isStokAkhir = select.value === 'stok_akhir';
        const stokWrap = document.querySelector('.mode-stok-akhir-' + target);
        const pemWrap = document.querySelector('.mode-pemakaian-' + target);
        if (stokWrap && pemWrap) {
            stokWrap.style.display = isStokAkhir ? '' : 'none';
            pemWrap.style.display = isStokAkhir ? 'none' : '';
        }
    };
    select.addEventListener('change', toggleFields);
});
</script>
@endpush
