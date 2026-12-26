@extends('layouts.app')
@section('title', 'Prirast')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Prirast (mjerenja težine)',
        'podnaslov' => $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y') . ' · računa se iz prvog i zadnjeg mjerenja u periodu',
    ])

    @include('izvjestaji._period')

    @if($redovi->isEmpty())
        <div class="alert alert-light border">
            Nema ovaca sa najmanje dva mjerenja u periodu.
            @if($saJednimMjerenjem) ({{ $saJednimMjerenjem }} ovaca ima samo jedno mjerenje.) @endif
            Mjerenja se unose na kartonu ovce ili u <a href="{{ route('skeniranje.index') }}">režimu štale</a> (akcija "Mjerenje težine").
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="panel">
                    <div class="panel-naslov"><h2>Prosjek po štali</h2></div>
                    <div class="panel-tabela">
                        <table class="table mb-0">
                            <thead><tr><th>Štala</th><th class="text-end">Ovaca</th><th class="text-end">g/dan</th></tr></thead>
                            <tbody>
                                @foreach($poStali as $stala => $r)
                                    <tr><td>{{ $stala }}</td><td class="text-end">{{ $r->ovaca }}</td><td class="text-end fw-bold">{{ $r->prosjek }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="panel">
                    <div class="panel-naslov">
                        <h2>Po ovci (najbolji prirast prvi)</h2>
                        <span class="oznaka">{{ $redovi->count() }}</span>
                    </div>
                    <div class="panel-tabela">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr><th>Ovca</th><th>Štala</th><th class="text-end">Od (kg)</th><th class="text-end">Do (kg)</th><th class="text-end">Dana</th><th class="text-end">+kg</th><th class="text-end">g/dan</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($redovi as $r)
                                        <tr>
                                            <td><a href="{{ route('ovca.detalji', $r->cips) }}" class="veza-zelena">{{ $r->cips }}</a></td>
                                            <td>{{ $r->ovca->stalaRel->naziv ?? '—' }}</td>
                                            <td class="text-end" title="{{ $r->prvo->datum->format('d.m.Y') }}">{{ rtrim(rtrim(number_format($r->prvo->tezina, 1, ',', ''), '0'), ',') }}</td>
                                            <td class="text-end" title="{{ $r->zadnje->datum->format('d.m.Y') }}">{{ rtrim(rtrim(number_format($r->zadnje->tezina, 1, ',', ''), '0'), ',') }}</td>
                                            <td class="text-end">{{ $r->dana }}</td>
                                            <td class="text-end">{{ number_format($r->prirast, 1, ',', '') }}</td>
                                            <td class="text-end fw-bold {{ ($r->g_dan ?? 0) < 0 ? 'text-danger' : '' }}">{{ $r->g_dan ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
