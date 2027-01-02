@extends('layouts.app')
@section('title', 'Izvještaji')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5">
    <h1 class="h2 fw-bold mb-0">Izvještaji</h1>
    <p class="text-muted">Svaki izvještaj možeš izvesti u Excel ili odštampati (i sačuvati kao PDF).</p>

    <div class="brojke mb-4">
        @foreach([
            [$kpi['u_stadu'],      'u stadu', route('izvjestaji.stanje'), null],
            [$kpi['ocekivana_30'], 'očekivana janjenja (30 dana)', route('izvjestaji.ocekivana', ['dana' => 30]), null],
            [$kpi['kasne'],        'kasni s janjenjem', route('izvjestaji.ocekivana', ['dana' => 30]), 'zuta'],
            [$kpi['u_karenci'],    'u karenci', route('izvjestaji.tretmani'), 'zuta'],
            [$kpi['janjenja_god'], 'janjenja ' . now()->year . ' (' . $kpi['janjadi_god'] . ' janjadi)', route('izvjestaji.janjenja'), null],
            [$kpi['izlasci_god'],  'izašlo iz stada ' . now()->year, route('izvjestaji.izlasci'), null],
            [$kpi['bez_rfid'],     'bez RFID markice', route('rfid.uparivanje'), 'zuta'],
        ] as [$broj, $natpis, $link, $ton])
            @include('pregled._plocica')
        @endforeach
    </div>

    <div class="row g-3">
        @foreach([
            ['izvjestaji.stanje',    'bi-grid-3x3-gap',    'Stanje stada',          'Broj ovaca po štali i toru, spolu, statusu, starosti i klasifikaciji.'],
            ['izvjestaji.janjenja',  'bi-heart-pulse',     'Janjenja i mortalitet', 'Janjenja po mjesecima, broj janjadi, mrtvorođena, blizanci i uginuća janjadi.'],
            ['izvjestaji.ocekivana', 'bi-calendar-heart',  'Očekivana janjenja',    'Kad se očekuje janjenje (datum parenja + ' . config('farma.gestacija_dana') . ' dana) i koje ovce kasne.'],
            ['izvjestaji.tretmani',  'bi-capsule',         'Tretmani i karenca',    'Ovce koje su trenutno u karenci i svi tretmani lijekovima u periodu.'],
            ['izvjestaji.izlasci',   'bi-box-arrow-right', 'Izlasci iz stada',      'Uginuća, prodaja i klanje po mjesecima i razlozima.'],
            ['izvjestaji.registar',  'bi-journal-text',    'Registar ovaca',        'Kompletna lista za veterinara ili ministarstvo: CIPS, RFID, spol, rođenje, roditelji, smještaj.'],
            ['izvjestaji.prirast',   'bi-graph-up-arrow',  'Prirast',               'Dnevni prirast u gramima po ovci i prosjek po štali, iz mjerenja težine.'],
            ['izvjestaji.hrana',     'bi-basket',          'Potrošnja hrane',       'Stanje, zaduženja i potrošnja po danima i hranivima, iz mješanja u mixerici.'],
        ] as [$ruta, $ikona, $naziv, $opis])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route($ruta) }}" class="panel panel-link d-flex gap-3 h-100 p-3">
                    <i class="bi {{ $ikona }} fs-3" style="color:#2d6a4f" aria-hidden="true"></i>
                    <span><b class="d-block">{{ $naziv }}</b><span class="small text-muted">{{ $opis }}</span></span>
                </a>
            </div>
        @endforeach
    </div>
</div>
@endsection
