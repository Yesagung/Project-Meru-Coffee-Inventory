@extends('layouts.app')

@section('title', 'Jadwal & Pelaksanaan Stock Opname')

@section('content')
<div class="row g-3">
    @if($user->isOwner())
        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-header bg-white fw-semibold">Buat Jadwal Opname Mingguan</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('opname.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Tanggal Jadwal</label>
                            <input type="date" name="tanggal_jadwal" value="{{ old('tanggal_jadwal', now()->toDateString()) }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="kategori" class="form-select" required>
                                <option value="minuman">Minuman (Barista)</option>
                                <option value="makanan">Makanan (Chef)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-dark w-100">Simpan Jadwal</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="col-12 {{ $user->isOwner() ? 'col-lg-8' : '' }}">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Daftar Jadwal Stock Opname</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal Jadwal</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Tanggal Pelaksanaan</th>
                            <th>Petugas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($opnames as $op)
                            <tr>
                                <td>{{ \App\Support\Format::date($op->tanggal_jadwal) }}</td>
                                <td>{{ $op->kategoriLabel() }}</td>
                                <td>
                                    @if($op->status === 'terjadwal')
                                        <span class="badge text-bg-primary">Terjadwal</span>
                                    @elseif($op->status === 'selesai')
                                        <span class="badge text-bg-success">Selesai</span>
                                    @else
                                        <span class="badge text-bg-danger">Terlewat</span>
                                    @endif
                                </td>
                                <td>{{ \App\Support\Format::date($op->tanggal_pelaksanaan) }}</td>
                                <td>{{ $op->user?->name ?? '-' }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('opname.show', $op) }}" class="btn btn-sm btn-dark">
                                        {{ $op->status !== 'selesai' && $user->isStaf() ? 'Laksanakan' : 'Lihat' }}
                                    </a>
                                    @if($user->isOwner() && $op->status !== 'selesai')
                                        <form method="POST" action="{{ route('opname.destroy', $op) }}" class="d-inline" onsubmit="return confirm('Hapus jadwal ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">Belum ada jadwal opname.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
