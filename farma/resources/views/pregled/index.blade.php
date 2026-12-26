@extends('layouts.app')

@section('title', 'Pregled')

@push('styles')
<style>
    .kpi { background: #fff; border-radius: 14px; padding: 16px 18px; height: 100%; box-shadow: 0 1px 4px rgba(0,0,0,.06); display: block; color: inherit; text-decoration: none; }
    a.kpi:hover { box-shadow: 0 2px 10px rgba(0,0,0,.12); color: inherit; }
    .kpi .naziv { font-size: .9rem; color: #5b6660; font-weight: 600; }
    .kpi .broj { font-size: 2.2rem; font-weight: 800; line-height: 1.15; }
    .kpi .opis { font-size: .82rem; color: #5b6660; }
    .kpi-zuta { background: #fff7dc; border: 1px solid #e9cf72; }
    .kpi-zuta .naziv, .kpi-zuta .broj, .kpi-zuta .opis { color: #5a4300; }
    .tabela-pregled th { font-size: .82rem; color: #5b6660; font-weight: 600; white-space: nowrap; }
    .privremeni { background: #fff7dc; color: #5a4300; border-radius: 6px; padding: 1px 6px; font-size: .85rem; font-weight: 600; white-space: nowrap; }
</style>
@endpush

@section('content')
<div class="container mt-4 mb-5">

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Pregled</h1>
            <div class="text-muted">{{ $p->natpis }}{{ $stala ? ' · ' . ($stale->firstWhere('id_stala', $stala)->naziv ?? '') : '' }}</div>
        </div>
        @include('pregled._filter')
    </div>

    <div class="row g-3 mb-4 row-cols-2 row-cols-md-3 row-cols-xl-6">
        <div class="col">
            <a class="kpi" href="{{ route('pregled.janjad', request()->query()) }}">
                <div class="naziv">Rođeno živo</div>
                <div class="broj text-success">{{ $kpi['rodjeno_zivo'] }}</div>
                <div class="opis">janjadi u periodu</div>
            </a>
        </div>
        <div class="col">
            <div class="kpi">
                <div class="naziv">Mrtvo rođeno</div>
                <div class="broj">{{ $kpi['mrtvo_rodjeno'] }}</div>
                <div class="opis">
                    @php($ukupno = $kpi['rodjeno_zivo'] + $kpi['mrtvo_rodjeno'])
                    {{ $ukupno ? round($kpi['mrtvo_rodjeno'] * 100 / $ukupno, 1) . ' % od rođenih' : '—' }}
                </div>
            </div>
        </div>
        <div class="col">
            <a class="kpi" href="{{ route('pregled.uginuca', request()->query() + ['vrsta' => 'janjad']) }}">
                <div class="naziv">Uginulo janjadi</div>
                <div class="broj text-danger">{{ $kpi['uginulo_janjadi'] }}</div>
                <div class="opis">do {{ config('farma.kategorija_janje_do_mjeseci', 6) }} mjeseci starosti</div>
            </a>
        </div>
        <div class="col">
            <a class="kpi" href="{{ route('pregled.uginuca', request()->query() + ['vrsta' => 'odrasle']) }}">
                <div class="naziv">Uginulo odraslih</div>
                <div class="broj text-danger">{{ $kpi['uginulo_odraslih'] }}</div>
                <div class="opis">ovce i ovnovi</div>
            </a>
        </div>
        <div class="col">
            <div class="kpi">
                <div class="naziv">Stado danas</div>
                <div class="broj">{{ number_format($kpi['stado'], 0, ',', '.') }}</div>
                <div class="opis">živih u evidenciji</div>
            </div>
        </div>
        <div class="col">
            <a class="kpi kpi-zuta" href="{{ route('stala.pravi-brojevi') }}">
                <div class="naziv">Čeka pravi broj</div>
                <div class="broj">{{ $kpi['ceka_broj'] }}</div>
                <div class="opis">janjad s privremenim brojem →</div>
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card card-farma">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-plus-circle me-2"></i>Nova janjad <span class="badge bg-light text-dark ms-1">{{ $janjadUk }}</span></span>
                    <a href="{{ route('pregled.janjad', request()->query()) }}" class="text-white small">Sve →</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle tabela-pregled">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Rođeno</th>
                                    <th scope="col">Broj</th>
                                    <th scope="col">Markica</th>
                                    <th scope="col">Spol</th>
                                    <th scope="col">Majka</th>
                                    <th scope="col">Otac</th>
                                    <th scope="col">Štala / tor</th>
                                    <th scope="col">Unio</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($janjad as $o)
                                    @include('pregled._red-janje', ['o' => $o])
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted py-4">Nema nove janjadi u ovom periodu.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card card-farma mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-dash-circle me-2"></i>Uginuća <span class="badge bg-light text-dark ms-1">{{ $uginucaUk }}</span></span>
                    <a href="{{ route('pregled.uginuca', request()->query()) }}" class="text-white small">Sve →</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle tabela-pregled">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Datum</th>
                                    <th scope="col">Životinja</th>
                                    <th scope="col">Uzrok</th>
                                    <th scope="col">Unio</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($uginuca as $o)
                                    <tr>
                                        <td class="text-nowrap">{{ $o->datum_izlaska->isToday() ? 'danas' : ($o->datum_izlaska->isYesterday() ? 'jučer' : $o->datum_izlaska->format('d.m.')) }}</td>
                                        <td>
                                            <a href="{{ route('ovca.detalji', $o->cips) }}" class="fw-semibold text-decoration-none">{{ $o->jeJanje() ? 'Janje' : 'Ovca' }} {{ $o->interni_broj ?: $o->cips }}</a>
                                            <div class="small text-muted">{{ collect([$o->starostTekst(), $o->smjestaj])->filter()->implode(' · ') }}</div>
                                        </td>
                                        <td>{{ $o->uzrok_uginuca_naziv ?? '—' }}@if($o->tezina_uginuca_tekst)<div class="small text-muted text-nowrap">{{ $o->tezina_uginuca_tekst }}</div>@endif</td>
                                        <td>{{ $o->izlazakUnio->name ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">Nema uginuća u ovom periodu.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card card-farma">
                <div class="card-header"><i class="bi bi-house me-2"></i>Po štalama</div>
                <div class="card-body p-0">
                    <table class="table mb-0 tabela-pregled">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Štala</th>
                                <th scope="col" class="text-end">Rođeno</th>
                                <th scope="col" class="text-end">Uginulo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($poStalama as $r)
                                <tr>
                                    <th scope="row" class="fw-semibold text-dark">{{ $r->naziv }}</th>
                                    <td class="text-end">{{ $r->rodjeno }}</td>
                                    <td class="text-end">{{ $r->uginulo }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Nema podataka u ovom periodu.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
