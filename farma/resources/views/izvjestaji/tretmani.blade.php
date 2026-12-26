@extends('layouts.app')
@section('title', 'Tretmani i karenca')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Tretmani i karenca',
        'podnaslov' => 'Tretmani: ' . $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y'),
        'izvozi' => ['Excel: karenca' => ['dio' => 'karenca'], 'Excel: tretmani' => ['dio' => 'tretmani']],
    ])

    @if($bezKarence)
        <div class="alert alert-light border small no-print">
            <i class="bi bi-info-circle me-1"></i>{{ $bezKarence }} lijek(ova) nema unesenu karencu za meso ili mlijeko.
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.lijekovi', ['prikaz' => 'bez-karence']) }}">Unesite karencu</a> da bi upozorenja radila.
            @else
                Zamolite administratora da je unese.
            @endif
        </div>
    @endif

    {{-- Karenca danas --}}
    <div class="panel mb-4">
        <div class="panel-naslov">
            <h2>Trenutno u karenci (na dan {{ now()->format('d.m.Y') }})</h2>
            <span class="oznaka">{{ $karence->pluck('ovca.cips')->unique()->count() }} ovaca</span>
        </div>
        <div class="panel-tabela">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Ovca</th><th>Štala</th><th>Lijek</th><th>Tretman</th><th>Karenca</th><th>Traje do</th></tr>
                    </thead>
                    <tbody>
                        @forelse($karence as $k)
                            <tr>
                                <td><a href="{{ route('ovca.detalji', $k->ovca->cips) }}" class="veza-zelena">{{ $k->ovca->cips }}</a>
                                    @if($k->ovca->interni_broj)<small class="text-muted">({{ $k->ovca->interni_broj }})</small>@endif</td>
                                <td>{{ $k->ovca->stalaRel->naziv ?? '—' }}</td>
                                <td>{{ $k->lijek }}</td>
                                <td>{{ $k->datum->format('d.m.Y') }}</td>
                                <td>{{ $k->vrsta === 'meso' ? 'Meso' : 'Mlijeko' }} ({{ $k->dana }} d)</td>
                                <td class="fw-bold text-danger">{{ $k->karenca_do->format('d.m.Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Nijedna ovca trenutno nije u karenci.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('izvjestaji._period')

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="panel h-100">
                <div class="panel-naslov"><h2>Po lijeku</h2></div>
                <div class="panel-tabela">
                    <table class="table mb-0">
                        <thead><tr><th>Lijek</th><th class="text-end">Tretmana</th><th class="text-end">Ovaca</th></tr></thead>
                        <tbody>
                            @forelse($poLijeku as $naziv => $r)
                                <tr><td>{{ $naziv }}</td><td class="text-end">{{ $r->tretmana }}</td><td class="text-end">{{ $r->ovaca }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Nema tretmana.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="panel">
                <div class="panel-naslov">
                    <h2>Svi tretmani u periodu</h2>
                    <span class="oznaka">{{ $ukupnoTretmana }}</span>
                </div>
                <div class="panel-tabela">
                    <div class="table-responsive" style="max-height: 600px;">
                        <table class="table table-hover mb-0">
                            <thead class="sticky-top bg-white"><tr><th>Datum</th><th>Ovca</th><th>Lijek</th><th>Doza</th><th>Napomena</th></tr></thead>
                            <tbody>
                                @forelse($tretmani as $t)
                                    <tr>
                                        <td>{{ $t->datum->format('d.m.Y') }}</td>
                                        <td><a href="{{ route('ovca.detalji', $t->id_ovca) }}" class="veza-zelena">{{ $t->id_ovca }}</a></td>
                                        <td>{{ $t->lijek->naziv ?? '—' }}</td>
                                        <td>{{ $t->doza }}</td>
                                        <td class="small text-muted">{{ $t->napomena }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-3">Nema tretmana u periodu.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($ukupnoTretmana > $tretmani->count())
                        <div class="small text-muted p-2">Prikazano prvih {{ $tretmani->count() }} — kompletnu listu preuzmite u Excelu.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
