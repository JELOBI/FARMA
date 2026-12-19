@extends('layouts.app')
@section('title', 'Janjenja i mortalitet')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Janjenja i mortalitet janjadi', 'ikona' => 'bi-heart-pulse',
        'podnaslov' => $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y'),
    ])

    <form method="GET" class="card card-farma mb-4 no-print">
        <div class="card-body row g-2 align-items-end">
            @include('izvjestaji._period')
            <div class="col-auto"><button class="btn btn-sm btn-success"><i class="bi bi-funnel me-1"></i>Prikaži</button></div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        @foreach([
            ['Janjenja', $sazetak['janjenja'], 'success'],
            ['Janjadi ukupno', $sazetak['janjadi'], 'success'],
            ['Prosjek po janjenju', number_format($sazetak['prosjek'], 2, ',', ''), 'primary'],
            ['Blizanci / više', $sazetak['visestruka'], 'primary'],
            ['Mrtvorođeno', $sazetak['mrtvorodjeno'] . ' (' . number_format($sazetak['mrtvorodjeno_pct'], 1, ',', '') . '%)', 'danger'],
            ['Uginulo registrovane janjadi', $sazetak['uginulo_janjadi'] . ' / ' . $sazetak['registrovano'] . ' (' . number_format($sazetak['mortalitet'], 1, ',', '') . '%)', 'danger'],
        ] as [$naziv, $vrijednost, $boja])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card card-farma h-100 border-start border-4 border-{{ $boja }}">
                    <div class="card-body py-2">
                        <div class="fs-4 fw-bold">{{ $vrijednost }}</div>
                        <div class="small text-muted">{{ $naziv }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @if($sazetak['uginulo_janjadi'])
        <p class="small text-muted">Od uginule janjadi, {{ $sazetak['uginulo_do_30'] }} je uginulo u prvih 30 dana života (gdje je datum uginuća poznat).</p>
    @endif

    <div class="card card-farma mb-4">
        <div class="card-header"><i class="bi bi-calendar3 me-2"></i>Po mjesecima</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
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
                    <tfoot class="table-dark">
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

    <div class="card card-farma">
        <div class="card-header d-flex justify-content-between">
            <span><i class="bi bi-list-ul me-2"></i>Sva janjenja u periodu</span>
            <span class="badge bg-light text-dark">{{ $janjenja->count() }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Datum</th><th>Majka</th><th>Štala</th><th class="text-end">Janjadi</th><th class="text-end">Mrtvih</th><th>Napomena</th></tr>
                    </thead>
                    <tbody>
                        @forelse($janjenja as $j)
                            <tr>
                                <td>{{ $j->datum->format('d.m.Y') }}</td>
                                <td><a href="{{ route('ovca.detalji', $j->id_majka) }}" class="fw-semibold text-success text-decoration-none">{{ $j->id_majka }}</a>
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
