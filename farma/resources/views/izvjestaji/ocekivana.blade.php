@extends('layouts.app')
@section('title', 'Očekivana janjenja')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Očekivana janjenja',
        'podnaslov' => 'Narednih ' . $dana . ' dana · datum parenja + ' . $gestacija . ' dana',
    ])

    <form method="GET" class="d-flex gap-2 flex-wrap align-items-center mb-4 no-print">
        <div class="btn-group" role="group" aria-label="Period">
            @foreach([14, 30, 60, 90, 150] as $d)
                <a href="{{ request()->fullUrlWithQuery(['dana' => $d]) }}" class="btn {{ $dana === $d ? 'btn-success' : 'btn-outline-success' }}">{{ $d }} dana</a>
            @endforeach
        </div>
        <input type="hidden" name="dana" value="{{ $dana }}">
        @include('izvjestaji._stala')
    </form>

    @php
        $kasne    = $lista->where('dana_do', '<', 0);
        $uskoro   = $lista->where('dana_do', '>=', 0);
    @endphp

    @if($poSedmicama->isNotEmpty())
        <div class="panel mb-4">
            <div class="panel-naslov"><h2>Po sedmicama</h2></div>
            <div class="panel-tijelo">
                @php $max = max($poSedmicama->max(), 1); @endphp
                @foreach($poSedmicama as $sedmica => $broj)
                    @php $pocetak = \Carbon\Carbon::parse($sedmica); @endphp
                    <div class="d-flex align-items-center mb-1 small">
                        <div style="width: 150px;" class="text-muted">{{ $pocetak->format('d.m.') }} – {{ $pocetak->copy()->addDays(6)->format('d.m.Y') }}</div>
                        <div class="flex-fill">
                            <div class="bg-success text-white px-2 rounded" style="width: {{ max(8, round($broj * 100 / $max)) }}%;">{{ $broj }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($kasne->isNotEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-hourglass-bottom me-1"></i>
            <strong>{{ $kasne->count() }}</strong> ovaca je prešlo očekivani datum, a janjenje nije evidentirano.
            Provjerite ih (možda je janjenje samo neuneseno, ili ovca nije bila gravidna).
        </div>
    @endif

    <div class="panel">
        <div class="panel-naslov"><h2>Lista</h2></div>
        <div class="panel-tabela">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Ovca</th><th>Štala / Tor</th><th>Parenje</th><th>Gravidnost</th>
                            <th>Očekivano</th><th class="text-end">Dana</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lista as $r)
                            <tr>
                                <td>
                                    <a href="{{ route('ovca.detalji', $r->ovca->cips) }}" class="veza-zelena">{{ $r->ovca->cips }}</a>
                                    @if($r->ovca->interni_broj)<small class="text-muted">({{ $r->ovca->interni_broj }})</small>@endif
                                </td>
                                <td>{{ $r->ovca->stalaRel->naziv ?? '—' }}@if($r->ovca->torRel) / {{ $r->ovca->torRel->naziv }}@endif</td>
                                <td>{{ $r->parenje->datum_parenja->format('d.m.Y') }}</td>
                                <td>
                                    @if($r->parenje->datum_potvrde)
                                        <span class="oznaka oznaka-zelena">Potvrđena {{ $r->parenje->datum_potvrde->format('d.m.') }}</span>
                                    @else
                                        <span class="oznaka">Nepotvrđena</span>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $r->ocekivano->format('d.m.Y') }}</td>
                                <td class="text-end fw-bold">
                                    @if($r->dana_do < 0)
                                        <span class="oznaka oznaka-zuta">kasni {{ abs($r->dana_do) }}</span>
                                    @elseif($r->dana_do <= 7)
                                        <span class="oznaka oznaka-zelena">{{ $r->dana_do === 0 ? 'danas' : $r->dana_do }}</span>
                                    @else
                                        {{ $r->dana_do }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Nema očekivanih janjenja u ovom periodu.
                                <div class="small">Janjenja se računaju iz evidencije parenja.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
