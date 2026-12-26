@extends('layouts.app')
@section('title', 'Stanje stada')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Stanje stada',
        'podnaslov' => 'Na dan ' . now()->format('d.m.Y') . ' — ukupno ' . $ukupno . ' ovaca u stadu',
    ])

    @php $koloneSpol = array_merge($spolovi->pluck('naziv')->all(), ['Bez spola']); @endphp

    {{-- A) Štala / tor × spol --}}
    <div class="panel mb-4">
        <div class="panel-naslov"><h2>Po štali i toru</h2></div>
        <div class="panel-tabela">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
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
                            <tr class="grupa">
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
                    <tfoot class="zbir">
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
            <div class="panel h-100">
                <div class="panel-naslov"><h2>Starosne kategorije</h2></div>
                <div class="panel-tabela">
                    <table class="table mb-0">
                        <thead>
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
                    <div class="small text-muted px-3 py-2">
                        Janjad: do {{ config('farma.kategorija_janje_do_mjeseci') }} mj. ·
                        Šilježad: do {{ config('farma.kategorija_sileze_do_mjeseci') }} mj. · Odrasle: starije
                    </div>
                </div>
            </div>
        </div>

        {{-- D) Klasifikacija --}}
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="panel-naslov"><h2>Po klasifikaciji</h2></div>
                <div class="panel-tabela">
                    <table class="table mb-0">
                        <thead>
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

        {{-- E) Vrsta --}}
        <div class="col-12">
            <div class="panel h-100">
                <div class="panel-naslov"><h2>Po vrsti</h2></div>
                <div class="panel-tabela">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Vrsta</th>
                                @foreach($koloneSpol as $k)<th class="text-end">{{ $k }}</th>@endforeach
                                <th class="text-end">Ukupno</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($poVrsti as $vr => $b)
                                <tr>
                                    <td>{{ $vr }}</td>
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
            <div class="panel">
                <div class="panel-naslov"><h2>Po štali i statusu</h2></div>
                <div class="panel-tabela">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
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
