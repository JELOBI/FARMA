@extends('layouts.app')
@section('title', 'Prirast')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Prirast (mjerenja težine)', 'ikona' => 'bi-graph-up-arrow',
        'podnaslov' => $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y') . ' · računa se iz prvog i zadnjeg mjerenja u periodu',
    ])

    <form method="GET" class="card card-farma mb-4 no-print">
        <div class="card-body row g-2 align-items-end">
            @include('izvjestaji._period')
            <div class="col-auto"><button class="btn btn-sm btn-success"><i class="bi bi-funnel me-1"></i>Prikaži</button></div>
        </div>
    </form>

    @if($redovi->isEmpty())
        <div class="alert alert-light border">
            Nema ovaca sa najmanje dva mjerenja u periodu.
            @if($saJednimMjerenjem) ({{ $saJednimMjerenjem }} ovaca ima samo jedno mjerenje.) @endif
            Mjerenja se unose na kartonu ovce ili u <a href="{{ route('skeniranje.index') }}">režimu štale</a> (akcija "Mjerenje težine").
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card card-farma">
                    <div class="card-header"><i class="bi bi-house me-2"></i>Prosjek po štali</div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <thead class="table-light"><tr><th>Štala</th><th class="text-end">Ovaca</th><th class="text-end">g/dan</th></tr></thead>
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
                <div class="card card-farma">
                    <div class="card-header d-flex justify-content-between">
                        <span><i class="bi bi-list-ol me-2"></i>Po ovci (najbolji prirast prvi)</span>
                        <span class="badge bg-light text-dark">{{ $redovi->count() }}</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Ovca</th><th>Štala</th><th class="text-end">Od (kg)</th><th class="text-end">Do (kg)</th><th class="text-end">Dana</th><th class="text-end">+kg</th><th class="text-end">g/dan</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($redovi as $r)
                                        <tr>
                                            <td><a href="{{ route('ovca.detalji', $r->cips) }}" class="fw-semibold text-success text-decoration-none">{{ $r->cips }}</a></td>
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
