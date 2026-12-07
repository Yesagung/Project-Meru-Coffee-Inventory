<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Persediaan Bahan Baku') — Meru Coffee</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@auth
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ route('dashboard') }}">
            <i class="bi bi-cup-hot me-1"></i> Meru Coffee
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
                </li>
                @if(auth()->user()->isStaf())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('daily.*') ? 'active' : '' }}" href="{{ route('daily.index') }}">Entri Harian</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('weekly.*') ? 'active' : '' }}" href="{{ route('weekly.index') }}">Entri Mingguan</a>
                    </li>
                @endif
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('materials.*') ? 'active' : '' }}" href="{{ route('materials.index') }}">Master Bahan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('opname.*') ? 'active' : '' }}" href="{{ route('opname.index') }}">Stock Opname</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('adjustments.*') ? 'active' : '' }}" href="{{ route('adjustments.index') }}">Penyesuaian</a>
                </li>
                @if(auth()->user()->isOwner())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('special-days.*') ? 'active' : '' }}" href="{{ route('special-days.index') }}">Hari Khusus</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('parameter.*') ? 'active' : '' }}" href="{{ route('parameter.index') }}">Parameter SS &amp; ROP</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('import.*') ? 'active' : '' }}" href="{{ route('import.index') }}">Impor Data</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}" href="{{ route('audit.index') }}">Audit Trail</a>
                    </li>
                @endif
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">Laporan</a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-2 text-light">
                <span class="small">
                    <i class="bi bi-person-circle me-1"></i>
                    {{ auth()->user()->name }}
                    ({{ auth()->user()->roleLabel() }}@if(auth()->user()->pic_kategori) - {{ ucfirst(auth()->user()->pic_kategori) }}@endif)
                </span>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</nav>
@endauth

<main class="container-fluid px-3 px-md-4 pb-5">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @yield('content')
</main>

@stack('scripts')
</body>
</html>
