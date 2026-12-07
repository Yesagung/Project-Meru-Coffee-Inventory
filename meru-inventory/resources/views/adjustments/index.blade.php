@extends('layouts.app')

@section('title', 'Pengajuan Penyesuaian Stok')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h4 mb-0">Pengajuan Penyesuaian Stok</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('adjustments.index') }}" class="btn btn-sm {{ !request('status') ? 'btn-dark' : 'btn-outline-dark' }}">Semua</a>
        <a href="{{ route('adjustments.index', ['status' => 'menunggu']) }}" class="btn btn-sm {{ request('status') === 'menunggu' ? 'btn-dark' : 'btn-outline-dark' }}">Menunggu</a>
        <a href="{{ route('adjustments.index', ['status' => 'disetujui']) }}" class="btn btn-sm {{ request('status') === 'disetujui' ? 'btn-dark' : 'btn-outline-dark' }}">Disetujui</a>
        <a href="{{ route('adjustments.index', ['status' => 'ditolak']) }}" class="btn btn-sm {{ request('status') === 'ditolak' ? 'btn-dark' : 'btn-outline-dark' }}">Ditolak</a>
    </div>
</div>

@if($user->isStaf() && $unsubmittedItems->isNotEmpty())
    <div class="card border-warning mb-4">
        <div class="card-header bg-warning-subtle fw-semibold">
            Selisih Opname Belum Diajukan
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal Opname</th>
                        <th>Bahan</th>
                        <th class="text-end">Selisih</th>
                        <th>Alasan &amp; Pengajuan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($unsubmittedItems as $item)
                        <tr>
                            <td>{{ \App\Support\Format::date($item->opname->tanggal_pelaksanaan ?? $item->opname->tanggal_jadwal) }}</td>
                            <td class="fw-semibold">{{ $item->material->nama }}</td>
                            <td class="text-end text-danger fw-bold">{{ \App\Support\Format::signedQty($item->selisih) }} {{ $item->material->satuan_catat }}</td>
                            <td>
                                <form method="POST" action="{{ route('adjustments.store') }}" class="d-flex gap-2">
                                    @csrf
                                    <input type="hidden" name="opname_item_id" value="{{ $item->id }}">
                                    <input type="text" name="alasan" class="form-control" placeholder="Wajib isi alasan selisih..." required>
                                    <button type="submit" class="btn btn-dark text-nowrap">Ajukan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header bg-white fw-semibold">Daftar Pengajuan Penyesuaian</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Bahan</th>
                    <th>Sumber</th>
                    <th class="text-end">Selisih</th>
                    <th>Alasan</th>
                    <th>Pengaju</th>
                    <th>Status</th>
                    <th>Keputusan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $adj)
                    <tr>
                        <td>{{ \App\Support\Format::date($adj->created_at) }}</td>
                        <td class="fw-semibold">{{ $adj->material->nama }}</td>
                        <td>{{ $adj->opname_item_id ? 'Stock Opname' : 'Entri Mingguan' }}</td>
                        <td class="text-end fw-bold">{{ \App\Support\Format::signedQty($adj->selisih) }} {{ $adj->material->satuan_catat }}</td>
                        <td>{{ $adj->alasan }}</td>
                        <td>{{ $adj->pengaju->name }}</td>
                        <td>
                            @if($adj->status === 'menunggu')
                                <span class="badge text-bg-warning">Menunggu</span>
                            @elseif($adj->status === 'disetujui')
                                <span class="badge text-bg-success">Disetujui</span>
                            @else
                                <span class="badge text-bg-danger">Ditolak</span>
                            @endif
                        </td>
                        <td>
                            @if($adj->status === 'menunggu' && $user->isOwner() && $adj->diajukan_oleh !== $user->id)
                                <form method="POST" action="{{ route('adjustments.decide', $adj) }}" class="d-flex flex-column gap-1">
                                    @csrf
                                    <input type="text" name="catatan_keputusan" class="form-control form-control-sm" placeholder="Catatan keputusan (opsional)">
                                    <div class="d-flex gap-1">
                                        <button type="submit" name="keputusan" value="disetujui" class="btn btn-sm btn-success w-50">Setujui</button>
                                        <button type="submit" name="keputusan" value="ditolak" class="btn btn-sm btn-danger w-50">Tolak</button>
                                    </div>
                                </form>
                            @else
                                <div class="small">
                                    {{ $adj->pemutus?->name ?? '-' }}
                                    @if($adj->catatan_keputusan)
                                        <div class="text-muted">{{ $adj->catatan_keputusan }}</div>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-3">Belum ada pengajuan penyesuaian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
