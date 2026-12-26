@extends('layouts.app')
@section('title', 'Janjenja i mortalitet')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Janjenja i mortalitet janjadi',
        'podnaslov' => $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y'),
    ])

    @include('izvjestaji._period')

    <div class="brojke mb-3">
        @include('izvjestaji._brojka', ['vrijednost' => $sazetak['janjenja'], 'natpis' => 'janjenja'])
        @include('izvjestaji._brojka', ['vrijednost' => $sazetak['janjadi'], 'natpis' => 'janjadi ukupno'])
        @include('izvjestaji._brojka', ['vrijednost' => number_format($sazetak['prosjek'], 2, ',', ''), 'natpis' => 'prosjek po janjenju'])
        @include('izvjestaji._brojka', ['vrijednost' => $sazetak['visestruka'], 'natpis' => 'blizanci ili više'])
        @include('izvjestaji._brojka', ['vrijednost' => $sazetak['mrtvorodjeno'] . ' (' . number_format($sazetak['mrtvorodjeno_pct'], 1, ',', '') . ' %)', 'natpis' => 'mrtvorođeno', 'ton' => $sazetak['mrtvorodjeno'] ? 'crvena' : 'nula'])
        @include('izvjestaji._brojka', ['vrijednost' => $sazetak['uginulo_janjadi'] . ' / ' . $sazetak['registrovano'] . ' (' . number_format($sazetak['mortalitet'], 1, ',', '') . ' %)', 'natpis' => 'uginulo od registrovane janjadi', 'ton' => $sazetak['uginulo_janjadi'] ? 'crvena' : 'nula'])
    </div>
    @if($sazetak['uginulo_janjadi'])
        <p class="small text-muted">Od uginule janjadi, {{ $sazetak['uginulo_do_30'] }} je uginulo u prvih 30 dana života (gdje je datum uginuća poznat).</p>
    @endif

    <div class="panel mb-4">
        <div class="panel-naslov"><h2>Po mjesecima</h2></div>
        <div class="panel-tabela">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Mjesec</th>
                            <th class="text-end">Janjenja</th>
                            <th class="text-end">Janjadi</th>
                            <th class="text-end">Mrtvorođeno</th>
                            <th class="text-end">Registrovano janjadi</th>
                            <th class="text-end">Uginulo janjadi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($mjeseci as $m)
                            <tr class="{{ $m->janjenja || $m->registrovano ? '' : 'text-muted' }}">
                                <td>{{ $m->mjesec->format('m/Y') }}</td>
                                <td class="text-end">{{ $m->janjenja ?: '' }}</td>
                                <td class="text-end">{{ $m->janjadi ?: '' }}</td>
                                <td class="text-end">{{ $m->mrtvorodjeno ?: '' }}</td>
                                <td class="text-end">{{ $m->registrovano ?: '' }}</td>
                                <td class="text-end {{ $m->uginulo ? 'text-danger fw-bold' : '' }}">{{ $m->uginulo ?: '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="zbir">
                        <tr>
                            <th>Ukupno</th>
                            <th class="text-end">{{ $mjeseci->sum('janjenja') }}</th>
                            <th class="text-end">{{ $mjeseci->sum('janjadi') }}</th>
                            <th class="text-end">{{ $mjeseci->sum('mrtvorodjeno') }}</th>
                            <th class="text-end">{{ $mjeseci->sum('registrovano') }}</th>
                            <th class="text-end">{{ $mjeseci->sum('uginulo') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-naslov">
            <h2>Sva janjenja u periodu</h2>
            <span class="oznaka">{{ $janjenja->count() }}</span>
        </div>
        <div class="panel-tabela">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Datum</th><th>Majka</th><th>Štala</th><th class="text-end">Janjadi</th><th class="text-end">Mrtvih</th><th>Napomena</th></tr>
                    </thead>
                    <tbody>
                        @forelse($janjenja as $j)
                            <tr>
                                <td>{{ $j->datum->format('d.m.Y') }}</td>
                                <td><a href="{{ route('ovca.detalji', $j->id_majka) }}" class="veza-zelena">{{ $j->id_majka }}</a>
                                    @if($j->majka?->interni_broj)<small class="text-muted">({{ $j->majka->interni_broj }})</small>@endif</td>
                                <td>{{ $j->majka->stalaRel->naziv ?? '—' }}</td>
                                <td class="text-end">{{ $j->broj_janjadi }}</td>
                                <td class="text-end {{ $j->broj_mrtvih ? 'text-danger fw-bold' : '' }}">{{ $j->broj_mrtvih }}</td>
                                <td class="small text-muted">{{ $j->napomena }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Nema janjenja u odabranom periodu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
