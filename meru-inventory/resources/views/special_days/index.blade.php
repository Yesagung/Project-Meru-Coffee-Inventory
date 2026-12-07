@extends('layouts.app')

@section('title', 'Hari Khusus (Event)')

@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Tambah Hari Khusus</div>
            <div class="card-body">
                <form method="POST" action="{{ route('special-days.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ old('tanggal') }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="keterangan" value="{{ old('keterangan') }}" class="form-control" required placeholder="Misal: Hari event">
                    </div>
                    <button type="submit" class="btn btn-dark w-100">Simpan Hari Khusus</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Daftar Hari Khusus (Dikecualikan pada Versi B)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Dicatat Oleh</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($specialDays as $day)
                            <tr>
                                <td>{{ \App\Support\Format::date($day->tanggal) }}</td>
                                <td>{{ $day->keterangan }}</td>
                                <td>{{ $day->user?->name ?? '-' }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('special-days.destroy', $day) }}" onsubmit="return confirm('Hapus hari khusus ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">Belum ada hari khusus.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
