@extends('layouts.app')

@section('title', 'Impor Data Harian')

@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Unggah CSV Pemakaian Harian</div>
            <div class="card-body">
                <p class="small text-muted">
                    Format kolom CSV wajib: <code>tanggal, bahan, satuan_hitung, pemakaian_hitung, hari_event</code>.
                    Nama bahan harus cocok persis dengan master bahan. Impor bersifat idempoten dan otomatis menghitung SS &amp; ROP.
                </p>
                <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Berkas CSV</label>
                        <input type="file" name="file" accept=".csv,.txt" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-dark w-100">Impor CSV</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Impor Data Acuan Oktober 2026</div>
            <div class="card-body d-flex flex-column justify-content-between">
                <p class="small text-muted">
                    Jalankan impor ulang dari berkas bawaan <code>database/seed-data/daily_october_2026.csv</code> (341 baris = 11 bahan &times; 31 hari).
                    Aman dijalankan berulang kali (upsert pada material dan tanggal).
                </p>
                <form method="POST" action="{{ route('import.seed') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-dark w-100">Jalankan Impor Data Oktober 2026</button>
                </form>
            </div>
        </div>
    </div>
</div>

@if($importReport)
    <div class="card mt-4">
        <div class="card-header bg-white fw-semibold">
            Laporan Hasil Impor: {{ $importReport['berhasil'] }} Berhasil, {{ $importReport['gagal'] }} Ditolak
        </div>
        @if(!empty($importReport['errors']))
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Baris CSV</th>
                            <th>Bahan</th>
                            <th>Alasan Penolakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($importReport['errors'] as $err)
                            <tr>
                                <td>{{ $err['baris'] }}</td>
                                <td>{{ $err['bahan'] }}</td>
                                <td class="text-danger">{{ $err['alasan'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="card-body text-success">
                Seluruh baris berhasil diimpor tanpa kesalahan.
            </div>
        @endif
    </div>
@endif
@endsection
