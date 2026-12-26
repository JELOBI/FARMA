@extends('layouts.app')

@section('title', 'Uginuća')

@push('styles')
<style>
    .tabela-pregled th { font-size: .82rem; color: #5b6660; font-weight: 600; white-space: nowrap; }
</style>
@endpush

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <a href="{{ route('pregled.index', request()->only(['period', 'od', 'do', 'stala'])) }}" class="small text-decoration-none no-print"><i class="bi bi-arrow-left me-1"></i>Pregled</a>
            <h1 class="h2 fw-bold mb-0">Uginuća</h1>
            <div class="text-muted">{{ $p->natpis }}{{ $stala ? ' · ' . ($stale->firstWhere('id_stala', $stala)->naziv ?? '') : '' }} · {{ $uginuca->count() }} ukupno</div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @include('pregled._filter')
            <a href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}" class="btn btn-outline-success no-print"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3 no-print" role="group" aria-label="Vrsta">
        @foreach([null => 'Sve', 'janjad' => 'Janjad', 'odrasle' => 'Odrasle'] as $kljuc => $natpis)
            <a href="{{ request()->fullUrlWithQuery(['vrsta' => $kljuc ?: null]) }}"
               class="btn btn-sm {{ $vrsta === ($kljuc ?: null) ? 'btn-dark' : 'btn-outline-dark' }}">{{ $natpis }}</a>
        @endforeach
    </div>

    @if($uzroci->isNotEmpty())
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach($uzroci as $naziv => $broj)
                <span class="badge rounded-pill text-bg-light border fs-6 fw-normal">{{ $naziv }}: <b>{{ $broj }}</b></span>
            @endforeach
        </div>
    @endif

    @if($uzrok)
        <div class="mb-3 no-print">
            <a href="{{ request()->fullUrlWithQuery(['uzrok' => null]) }}" class="btn btn-sm btn-dark">Uzrok: {{ \App\Models\Ovca::UZROCI_UGINUCA[$uzrok] ?? 'Nije upisano' }} <i class="bi bi-x-lg ms-1" aria-hidden="true"></i><span class="visually-hidden">Ukloni filter</span></a>
        </div>
    @endif

    <div class="card card-farma">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle tabela-pregled">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Datum</th>
                            <th scope="col">Broj</th>
                            <th scope="col">Markica</th>
                            <th scope="col">Janje / odrasla</th>
                            <th scope="col">Starost</th>
                            <th scope="col">Majka</th>
                            <th scope="col">Štala / tor</th>
                            <th scope="col">Uzrok</th>
                            <th scope="col">Težina</th>
                            <th scope="col">Napomena</th>
                            <th scope="col">Unio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($uginuca as $o)
                            <tr>
                                <td class="text-nowrap">{{ $o->datum_izlaska->format('d.m.Y') }}</td>
                                <td><a href="{{ route('ovca.detalji', $o->cips) }}" class="text-decoration-none">{{ $o->cips }}</a></td>
                                <td>{{ $o->interni_broj ?: '—' }}</td>
                                <td>{{ $o->jeJanje() ? 'Janje' : 'Odrasla' }}</td>
                                <td class="text-nowrap">{{ $o->starostTekst() ?: '—' }}</td>
                                <td>{{ $o->broj_majke ?: '—' }}</td>
                                <td class="text-nowrap">{{ $o->smjestaj ?? '—' }}</td>
                                <td>{{ $o->uzrok_uginuca_naziv ?? '—' }}</td>
                                <td class="text-nowrap">{{ $o->tezina_uginuca_tekst ?? '—' }}</td>
                                <td class="small">{{ $o->napomena_izlaska }}</td>
                                <td>{{ $o->izlazakUnio->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted py-4">Nema uginuća u ovom periodu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
