@extends('layouts.app')
@section('title', 'Izvještaji')

@section('content')
<div class="container mt-4 mb-5">
    <h2 class="mb-1"><i class="bi bi-file-earmark-bar-graph me-2 text-success"></i>Izvještaji</h2>
    <p class="text-muted mb-4">Svaki izvještaj se može izvesti u Excel ili odštampati (i sačuvati kao PDF).</p>

    {{-- Ključni brojevi --}}
    <div class="row g-3 mb-4">
        @php
            $plocice = [
                ['U stadu',                    $kpi['u_stadu'],      'bi-collection',          'success', route('izvjestaji.stanje')],
                ['Očekivana janjenja (30 d)',  $kpi['ocekivana_30'], 'bi-calendar-heart',      'primary', route('izvjestaji.ocekivana', ['dana' => 30])],
                ['Kasne sa janjenjem',         $kpi['kasne'],        'bi-hourglass-bottom',    $kpi['kasne'] ? 'warning' : 'secondary', route('izvjestaji.ocekivana', ['dana' => 30])],
                ['Trenutno u karenci',         $kpi['u_karenci'],    'bi-exclamation-octagon', $kpi['u_karenci'] ? 'danger' : 'secondary', route('izvjestaji.tretmani')],
                ['Janjenja ' . now()->year,    $kpi['janjenja_god'] . ' / ' . $kpi['janjadi_god'] . ' janjadi', 'bi-heart', 'success', route('izvjestaji.janjenja')],
                ['Izlasci iz stada ' . now()->year, $kpi['izlasci_god'], 'bi-box-arrow-right', 'secondary', route('izvjestaji.izlasci')],
                ['Bez RFID markice',           $kpi['bez_rfid'],     'bi-broadcast',           $kpi['bez_rfid'] ? 'warning' : 'secondary', route('rfid.uparivanje')],
            ];
        @endphp
        @foreach($plocice as [$naziv, $broj, $ikona, $boja, $link])
            <div class="col-6 col-md-4 col-xl-3">
                <a href="{{ $link }}" class="text-decoration-none">
                    <div class="card card-farma h-100 border-start border-4 border-{{ $boja }}">
                        <div class="card-body py-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fs-3 fw-bold text-{{ $boja === 'secondary' ? 'dark' : $boja }}">{{ $broj }}</div>
                                    <div class="small text-muted">{{ $naziv }}</div>
                                </div>
                                <i class="bi {{ $ikona }} fs-2 text-{{ $boja }} opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Lista izvještaja --}}
    @php
        $izvjestaji = [
            ['izvjestaji.stanje',    'bi-grid-3x3-gap',        'Stanje stada',               'Broj ovaca po štali i toru, spolu, statusu, starosnim kategorijama i klasifikaciji.'],
            ['izvjestaji.janjenja',  'bi-heart-pulse',         'Janjenja i mortalitet',      'Janjenja po mjesecima, broj janjadi, mrtvorođena, blizanci i uginuća janjadi.'],
            ['izvjestaji.ocekivana', 'bi-calendar-heart',      'Očekivana janjenja',         'Kad se očekuje janjenje (datum parenja + ' . config('farma.gestacija_dana') . ' dana) i koje ovce kasne.'],
            ['izvjestaji.tretmani',  'bi-capsule',             'Tretmani i karenca',         'Ovce koje su trenutno u karenci i svi tretmani lijekovima u periodu.'],
            ['izvjestaji.izlasci',   'bi-box-arrow-right',     'Izlasci iz stada',           'Uginuća, prodaja i klanje po mjesecima i razlozima.'],
            ['izvjestaji.registar',  'bi-journal-text',        'Registar ovaca',             'Kompletna lista za veterinara / ministarstvo: CIPS, RFID, spol, rođenje, roditelji, smještaj.'],
            ['izvjestaji.prirast',   'bi-graph-up-arrow',      'Prirast (težina)',           'Dnevni prirast u gramima po ovci i prosjek po štali, iz mjerenja težine.'],
        ];
    @endphp
    <div class="row g-3">
        @foreach($izvjestaji as [$ruta, $ikona, $naziv, $opis])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route($ruta) }}" class="text-decoration-none text-dark">
                    <div class="card card-farma h-100">
                        <div class="card-body d-flex gap-3">
                            <i class="bi {{ $ikona }} text-success" style="font-size: 2rem;"></i>
                            <div>
                                <h5 class="mb-1">{{ $naziv }}</h5>
                                <div class="small text-muted">{{ $opis }}</div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</div>
@endsection
