@extends('layouts.app')

@section('title', $material ? 'Ubah Bahan' : 'Tambah Bahan')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold">
                {{ $material ? 'Ubah Data Bahan: '.$material->nama : 'Tambah Bahan Baku Baru' }}
            </div>
            <div class="card-body">
                <form method="POST" action="{{ $material ? route('materials.update', $material) : route('materials.store') }}">
                    @csrf
                    @if($material)
                        @method('PUT')
                    @endif

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label">Nama Bahan</label>
                            <input type="text" name="nama" value="{{ old('nama', $material?->nama) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label">Kategori (PIC)</label>
                            <select name="kategori" class="form-select" required>
                                <option value="minuman" {{ old('kategori', $material?->kategori) === 'minuman' ? 'selected' : '' }}>Minuman (Barista)</option>
                                <option value="makanan" {{ old('kategori', $material?->kategori) === 'makanan' ? 'selected' : '' }}>Makanan (Chef)</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label">Kelompok</label>
                            <input type="text" name="kelompok" value="{{ old('kelompok', $material?->kelompok) }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label">Sifat Bahan</label>
                            <select name="is_kritis" class="form-select" required>
                                <option value="0" {{ (string) old('is_kritis', $material?->is_kritis ? '1' : '0') === '0' ? 'selected' : '' }}>Non-kritis (Catat Mingguan)</option>
                                <option value="1" {{ (string) old('is_kritis', $material?->is_kritis ? '1' : '0') === '1' ? 'selected' : '' }}>Kritis (Catat Harian + SS/ROP)</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Satuan Beli</label>
                            <input type="text" name="satuan_beli" value="{{ old('satuan_beli', $material?->satuan_beli) }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Isi per Satuan Beli</label>
                            <input type="text" name="isi_per_satuan_beli" value="{{ old('isi_per_satuan_beli', $material?->isi_per_satuan_beli) }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Satuan Catat @if($lockedUnit) <span class="badge text-bg-secondary">Terkunci</span> @endif</label>
                            @if($lockedUnit)
                                <input type="text" class="form-control" value="{{ $material->satuan_catat }}" disabled>
                                <input type="hidden" name="satuan_catat" value="{{ $material->satuan_catat }}">
                            @else
                                <input type="text" name="satuan_catat" value="{{ old('satuan_catat', $material?->satuan_catat) }}" class="form-control" required>
                            @endif
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Lead Time (hari, wajib bila kritis)</label>
                            <input type="number" min="1" max="255" name="lead_time_hari" value="{{ old('lead_time_hari', $material?->lead_time_hari) }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Konversi ke Satuan Catat</label>
                            <input type="number" step="0.001" min="0.001" name="konversi_ke_satuan_catat" value="{{ old('konversi_ke_satuan_catat', $material?->konversi_ke_satuan_catat) }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Status Data</label>
                            <input type="text" name="status_data" value="{{ old('status_data', $material?->status_data ?? 'Terkonfirmasi') }}" class="form-control">
                        </div>
                        @if($material)
                            <div class="col-12 col-md-4">
                                <label class="form-label">Status Aktif</label>
                                <select name="is_active" class="form-select">
                                    <option value="1" {{ old('is_active', $material->is_active ? '1' : '0') === '1' ? 'selected' : '' }}>Aktif</option>
                                    <option value="0" {{ old('is_active', $material->is_active ? '1' : '0') === '0' ? 'selected' : '' }}>Nonaktif</option>
                                </select>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('materials.index') }}" class="btn btn-outline-secondary">Kembali</a>
                        <button type="submit" class="btn btn-dark">Simpan</button>
                    </div>
                </form>

                @if($material)
                    <hr class="my-4">
                    <form method="POST" action="{{ route('materials.destroy', $material) }}" onsubmit="return confirm('Nonaktifkan bahan ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">Nonaktifkan Bahan (Soft Delete)</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
