@extends('layouts.app')
@section('title', 'Tretmani i karenca')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Tretmani i karenca', 'ikona' => 'bi-capsule',
        'podnaslov' => 'Tretmani: ' . $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y'),
        'izvozi' => ['Excel: karenca' => ['dio' => 'karenca'], 'Excel: tretmani' => ['dio' => 'tretmani']],
    ])

    @if($bezKarence)
        <div class="alert alert-light border small no-print">
            <i class="bi bi-info-circle me-1"></i>{{ $bezKarence }} lijek(ova) nema unesenu karencu.
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.lijekovi') }}">Unesite karencu</a> da bi upozorenja radila.
            @else
                Zamolite administratora da je unese.
            @endif
        </div>
    @endif

    {{-- Karenca danas --}}
    <div class="card card-farma mb-4">
        <div class="card-header d-flex justify-content-between">
            <span><i class="bi bi-exclamation-octagon me-2"></i>Trenutno u karenci (na dan {{ now()->format('d.m.Y') }})</span>
            <span class="badge bg-light text-dark">{{ $karence->pluck('ovca.cips')->unique()->count() }} ovaca</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Ovca</th><th>Štala</th><th>Lijek</th><th>Tretman</th><th>Karenca</th><th>Traje do</th></tr>
                    </thead>
                    <tbody>
                        @forelse($karence as $k)
                            <tr>
                                <td><a href="{{ route('ovca.detalji', $k->ovca->cips) }}" class="fw-semibold text-success text-decoration-none">{{ $k->ovca->cips }}</a>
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

    <form method="GET" class="card card-farma mb-4 no-print">
        <div class="card-body row g-2 align-items-end">
            @include('izvjestaji._period')
            <div class="col-12 col-md-3">
                <label class="form-label fw-semibold small mb-1">Lijek</label>
                <select name="lijek" class="form-select form-select-sm">
                    <option value="">Svi lijekovi</option>
                    @foreach($lijekovi as $l)
                        <option value="{{ $l->id_lijek }}" {{ request('lijek') == $l->id_lijek ? 'selected' : '' }}>{{ $l->naziv }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-sm btn-success"><i class="bi bi-funnel me-1"></i>Prikaži</button></div>
        </div>
    </form>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-farma h-100">
                <div class="card-header"><i class="bi bi-pie-chart me-2"></i>Po lijeku</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Lijek</th><th class="text-end">Tretmana</th><th class="text-end">Ovaca</th></tr></thead>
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
            <div class="card card-farma">
                <div class="card-header d-flex justify-content-between">
                    <span><i class="bi bi-list-ul me-2"></i>Svi tretmani u periodu</span>
                    <span class="badge bg-light text-dark">{{ $ukupnoTretmana }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 600px;">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light sticky-top"><tr><th>Datum</th><th>Ovca</th><th>Lijek</th><th>Doza</th><th>Napomena</th></tr></thead>
                            <tbody>
                                @forelse($tretmani as $t)
                                    <tr>
                                        <td>{{ $t->datum->format('d.m.Y') }}</td>
                                        <td><a href="{{ route('ovca.detalji', $t->id_ovca) }}" class="text-success text-decoration-none">{{ $t->id_ovca }}</a></td>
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
