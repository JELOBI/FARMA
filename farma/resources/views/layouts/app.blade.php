<!DOCTYPE html>
<html lang="bs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>FARMA - @yield('title', 'Upravljanje farmom ovaca')</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --farma-green: #2d6a4f;
            --farma-light: #74c69d;
            --farma-bg: #f8f9fa;
        }
        body {
            background-color: var(--farma-bg);
            font-family: 'Segoe UI', sans-serif;
        }
        .navbar-farma {
            background: linear-gradient(135deg, var(--farma-green), #1b4332);
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        .navbar-farma .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff !important;
            letter-spacing: 1px;
        }
        .navbar-farma .nav-link {
            color: rgba(255,255,255,0.85) !important;
            white-space: nowrap;
        }
        .navbar-farma .nav-link:hover,
        .navbar-farma .nav-link.active {
            color: #fff !important;
        }
        .card-farma {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        .card-farma .card-header {
            background: linear-gradient(135deg, var(--farma-green), #40916c);
            color: #fff;
            border-radius: 12px 12px 0 0 !important;
            font-weight: 600;
        }
        .badge-uginula {
            background-color: #6c757d;
        }
        .badge-ziva {
            background-color: #198754;
        }
        .search-hero {
            background: linear-gradient(135deg, #1b4332, #2d6a4f);
            color: #fff;
            padding: 4rem 0 3rem;
            margin-bottom: 2rem;
        }
        .search-hero h1 {
            font-size: 2.5rem;
            font-weight: 700;
        }
        .search-box {
            max-width: 550px;
            margin: 0 auto;
        }
        .search-box .form-control {
            border-radius: 30px 0 0 30px;
            border: none;
            padding: 0.75rem 1.5rem;
            font-size: 1.1rem;
        }
        .search-box .btn {
            border-radius: 0 30px 30px 0;
            padding: 0.75rem 2rem;
        }
        .stat-card {
            border-left: 4px solid var(--farma-green);
            border-radius: 8px;
        }
        footer {
            background: #1b4332;
            color: rgba(255,255,255,0.7);
            padding: 1rem 0;
            margin-top: 3rem;
        }
        body main nav svg {
            width: 30px;
        }
        .card-header a.text-decoration-none.text-dark {
            color: white !important;
        }
        .nav-skener .form-control {
            min-width: 170px;
            border-radius: 20px 0 0 20px;
        }
        .nav-skener .btn {
            border-radius: 0;
        }
        .nav-skener .btn:last-child {
            border-radius: 0 20px 20px 0;
        }
        @media print {
            .navbar, footer, .no-print, .alert .btn-close { display: none !important; }
            body { background: #fff; }
            .card-farma { box-shadow: none; border: 1px solid #ccc; }
            .card-farma .card-header { color: #000; background: #eee !important; }
            a { color: #000 !important; text-decoration: none !important; }
            .table { font-size: 11px; }
        }
    </style>
    @stack('styles')
</head>
<body>

<nav class="navbar navbar-expand-xl navbar-farma">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            <i class="bi bi-house-heart-fill me-2"></i>FARMA
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarFarma">
            <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarFarma">
            <ul class="navbar-nav me-auto">
                @auth
                @php
                    $u = auth()->user();
                    $aktivan = fn (...$rute) => request()->routeIs(...$rute) ? 'active fw-bold' : '';
                @endphp
                @if($u->isFarmer())
                    <li class="nav-item">
                        <a class="nav-link {{ $aktivan('pregled.index') }}" href="{{ route('pregled.index') }}">
                            <i class="bi bi-speedometer2 me-1"></i>Pregled
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $aktivan('pregled.janjad') }}" href="{{ route('pregled.janjad') }}">
                            <i class="bi bi-plus-circle me-1"></i>Janjad
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $aktivan('pregled.uginuca') }}" href="{{ route('pregled.uginuca') }}">
                            <i class="bi bi-dash-circle me-1"></i>Uginuća
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $aktivan('admin.ovce', 'ovca.pretraga', 'ovca.detalji') }}"
                           href="{{ $u->isAdmin() ? route('admin.ovce') : route('ovca.pretraga') }}">
                            <i class="bi bi-list-ul me-1"></i>Ovce
                        </a>
                    </li>
                @endif
                <li class="nav-item">
                    <a class="nav-link {{ $aktivan('stala.*') }}" href="{{ route('stala.index') }}">
                        <i class="bi bi-house-door me-1"></i>Štala
                    </a>
                </li>
                @if($u->isFarmer())
                    <li class="nav-item">
                        <a class="nav-link {{ $aktivan('izvjestaji.*') }}" href="{{ route('izvjestaji.index') }}">
                            <i class="bi bi-file-earmark-bar-graph me-1"></i>Izvještaji
                        </a>
                    </li>
                @else
                    <li class="nav-item">
                        <a class="nav-link {{ $aktivan('ovca.pretraga', 'ovca.detalji') }}" href="{{ route('ovca.pretraga') }}">
                            <i class="bi bi-search me-1"></i>Pretraga
                        </a>
                    </li>
                @endif
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ $aktivan('skeniranje.*', 'rfid.*', 'ovca.janje.forma', 'admin.*') && !request()->routeIs('admin.ovce') ? 'active fw-bold' : '' }}"
                       href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-three-dots me-1"></i>Više
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="{{ route('skeniranje.index') }}"><i class="bi bi-upc-scan me-2"></i>Režim štale (popis, lijek, težina)</a></li>
                        <li><a class="dropdown-item" href="{{ route('rfid.uparivanje') }}"><i class="bi bi-broadcast me-2"></i>RFID markice</a></li>
                        <li><a class="dropdown-item" href="{{ route('ovca.janje.forma') }}"><i class="bi bi-journal-plus me-2"></i>Registruj janje (puna forma)</a></li>
                        @if($u->isFarmer())
                            <li><a class="dropdown-item" href="{{ route('ovca.pretraga') }}"><i class="bi bi-search me-2"></i>Pretraga ovce</a></li>
                        @endif
                        @if($u->isAdmin())
                            <li><hr class="dropdown-divider"></li>
                            <li><h6 class="dropdown-header">Administrator</h6></li>
                            <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-bar-chart-line me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.parenja') }}"><i class="bi bi-gender-female me-2"></i>Parenja i gravidnost</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.vakcinacije') }}"><i class="bi bi-capsule me-2"></i>Vakcinacijski kalendar</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.popis') }}"><i class="bi bi-clipboard-check me-2"></i>Popis ovaca</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.stale') }}"><i class="bi bi-house-door me-2"></i>Štale i torovi</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.lijekovi') }}"><i class="bi bi-prescription2 me-2"></i>Lijekovi i karenca</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.korisnici') }}"><i class="bi bi-people me-2"></i>Korisnici</a></li>
                        @endif
                    </ul>
                </li>
                @endauth
            </ul>
            @auth
            @unless(request()->routeIs('skeniranje.*', 'rfid.uparivanje'))
            <form class="nav-skener d-flex my-2 my-xl-0 me-xl-3" method="GET" action="{{ route('ovca.skeniraj') }}" role="search">
                <input class="form-control form-control-sm" type="search" name="q" autocomplete="off"
                       placeholder="Skeniraj / traži ovcu…" aria-label="Skeniraj ili traži ovcu">
                <button class="btn btn-sm btn-outline-light" type="button" title="Skeniraj barkod kamerom"
                        data-barkod=".nav-skener input[name=q]" data-barkod-posalji><i class="bi bi-camera"></i></button>
                <button class="btn btn-sm btn-warning" type="submit" title="Traži"><i class="bi bi-search"></i></button>
            </form>
            @endunless
            @endauth
            <div class="d-flex align-items-center gap-3">
                <span class="navbar-text text-white-50 d-none d-xxl-inline">
                    <i class="bi bi-calendar3 me-1"></i>{{ now()->format('d.m.Y') }}
                </span>
                @auth
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-light dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
                        <span class="badge bg-warning text-dark ms-1 small">{{ auth()->user()->role }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item text-danger" type="submit">
                                    <i class="bi bi-box-arrow-right me-2"></i>Odjava
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main>
    @if(session('success'))
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif
    @if(session('warning'))
        <div class="container mt-3">
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-x-circle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @yield('content')
</main>

<footer class="text-center">
    <div class="container">
        <small>FARMA &copy; {{ date('Y') }} &mdash; Sistem za upravljanje farmom ovaca</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@auth
@include('partials.barkod-kamera')
@unless(request()->routeIs('skeniranje.*', 'rfid.*'))
<script>
/**
 * RFID čitač u Bluetooth HID načinu "kuca" broj kao tastatura.
 * Ako nijedno polje nije u fokusu, uhvati brzo otkucan dugi broj i otvori ovcu.
 */
(function () {
    const URL_SKENIRAJ = @json(route('ovca.skeniraj'));
    let buf = '', zadnji = 0, tajmer = null;

    function zavrsi() {
        const cifre = buf.replace(/\D/g, '');
        buf = '';
        if (cifre.length >= 10 && cifre.length <= 16) {
            window.location.href = URL_SKENIRAJ + '?q=' + encodeURIComponent(cifre);
            return true;
        }
        return false;
    }

    document.addEventListener('keydown', function (e) {
        const t = e.target;
        if (t && (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName))) return;
        if (e.ctrlKey || e.metaKey || e.altKey) return;

        const sada = Date.now();
        if (sada - zadnji > 150) buf = '';   // čitač kuca vrlo brzo; spor unos = čovjek
        zadnji = sada;
        clearTimeout(tajmer);

        if (e.key === 'Enter' || e.key === 'Tab') {
            if (zavrsi()) e.preventDefault();
            return;
        }
        if (e.key.length === 1) {
            buf += e.key;
            // Neki čitači ne šalju Enter na kraju
            tajmer = setTimeout(zavrsi, 400);
        }
    });
})();
</script>
@endunless
@endauth
@stack('scripts')
</body>
</html>
