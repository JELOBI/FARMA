@extends('layouts.app')
@section('title', 'Stanje stada')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Stanje stada', 'ikona' => 'bi-grid-3x3-gap',
        'podnaslov' => 'Na dan ' . now()->format('d.m.Y') . ' — ukupno ' . $ukupno . ' ovaca u stadu',
    ])

    @php $koloneSpol = array_merge($spolovi->pluck('naziv')->all(), ['Bez spola']); @endphp

    {{-- A) Štala / tor × spol --}}
    <div class="card card-farma mb-4">
        <div class="card-header"><i class="bi bi-house me-2"></i>Po štali i toru</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Štala / Tor</th>
                            @foreach($koloneSpol as $k)<th class="text-end">{{ $k }}</th>@endforeach
                            <th class="text-end">Ukupno</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $sveukupno = array_fill_keys(array_merge($koloneSpol, ['Ukupno']), 0); @endphp
                        @foreach($poStaliToru as $stala => $torovi)
                            @php
                                $zbirStale = array_fill_keys(array_merge($koloneSpol, ['Ukupno']), 0);
                                foreach ($torovi as $b) { foreach ($b as $k => $v) { $zbirStale[$k] += $v; } }
                                foreach ($zbirStale as $k => $v) { $sveukupno[$k] += $v; }
                            @endphp
                            <tr class="table-success fw-bold">
                                <td>{{ $stala }}</td>
                                @foreach($koloneSpol as $k)<td class="text-end">{{ $zbirStale[$k] ?: '' }}</td>@endforeach
                                <td class="text-end">{{ $zbirStale['Ukupno'] }}</td>
                            </tr>
                            @if($torovi->count() > 1 || $torovi->keys()->first() !== 'Bez tora')
                                @foreach($torovi as $tor => $b)
                                    <tr>
                                        <td class="ps-4 text-muted">{{ $tor }}</td>
                                        @foreach($koloneSpol as $k)<td class="text-end">{{ $b[$k] ?: '' }}</td>@endforeach
                                        <td class="text-end">{{ $b['Ukupno'] }}</td>
                                    </tr>
                                @endforeach
                            @endif
                        @endforeach
                    </tbody>
                    <tfoot class="table-dark">
                        <tr>
                            <th>Ukupno</th>
                            @foreach($koloneSpol as $k)<th class="text-end">{{ $sveukupno[$k] }}</th>@endforeach
                            <th class="text-end">{{ $sveukupno['Ukupno'] }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- C) Starosne kategorije --}}
        <div class="col-lg-6">
            <div class="card card-farma h-100">
                <div class="card-header"><i class="bi bi-hourglass-split me-2"></i>Starosne kategorije</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kategorija</th>
                                @foreach($koloneSpol as $k)<th class="text-end">{{ $k }}</th>@endforeach
                                <th class="text-end">Ukupno</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kategorije as $kat => $b)
                                <tr>
                                    <td>{{ $kat }}</td>
                                    @foreach($koloneSpol as $k)<td class="text-end">{{ $b[$k] ?: '' }}</td>@endforeach
                                    <td class="text-end fw-bold">{{ $b['Ukupno'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="small text-muted p-2">
                        Janjad: do {{ config('farma.kategorija_janje_do_mjeseci') }} mj. ·
                        Šilježad: do {{ config('farma.kategorija_sileze_do_mjeseci') }} mj. · Odrasle: starije
                    </div>
                </div>
            </div>
        </div>

        {{-- D) Klasifikacija --}}
        <div class="col-lg-6">
            <div class="card card-farma h-100">
                <div class="card-header"><i class="bi bi-tags me-2"></i>Po klasifikaciji</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Klasifikacija</th>
                                @foreach($koloneSpol as $k)<th class="text-end">{{ $k }}</th>@endforeach
                                <th class="text-end">Ukupno</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($poKlasifikaciji as $kl => $b)
                                <tr>
                                    <td>{{ $kl }}</td>
                                    @foreach($koloneSpol as $k)<td class="text-end">{{ $b[$k] ?: '' }}</td>@endforeach
                                    <td class="text-end fw-bold">{{ $b['Ukupno'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- B) Štala × status --}}
        <div class="col-12">
            <div class="card card-farma">
                <div class="card-header"><i class="bi bi-flag me-2"></i>Po štali i statusu</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Štala</th>
                                    @foreach($naziviStatusa as $st)<th class="text-end">{{ $st }}</th>@endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($poStatusu as $stala => $brojevi)
                                    <tr>
                                        <td class="fw-semibold">{{ $stala }}</td>
                                        @foreach($naziviStatusa as $st)<td class="text-end">{{ $brojevi[$st] ?? '' }}</td>@endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
