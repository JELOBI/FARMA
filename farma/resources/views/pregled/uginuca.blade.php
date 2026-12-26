@extends('layouts.app')

@section('title', 'Uginuća')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <a href="{{ route('pregled.index', request()->only(['period', 'od', 'do', 'stala'])) }}" class="small text-secondary text-decoration-none no-print"><i class="bi bi-arrow-left me-1"></i>Pregled</a>
            <h1 class="h2 fw-bold mb-0">Uginuća</h1>
            <div class="text-muted">{{ $p->natpis }}{{ $stala ? ' · ' . ($stale->firstWhere('id_stala', $stala)->naziv ?? '') : '' }} · {{ $uginuca->count() }} ukupno</div>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('stala.uginuce') }}" class="btn btn-outline-danger"><i class="bi bi-dash-circle me-1"></i>Uginuće</a>
            <a href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
        </div>
    </div>

    <div class="mb-3">@include('pregled._filter')</div>

    <div class="d-flex flex-wrap gap-2 mb-2 no-print" role="group" aria-label="Vrsta">
        @foreach(['' => 'Sve', 'janjad' => 'Janjad', 'odrasle' => 'Odrasle'] as $kljuc => $natpis)
            <a class="brza {{ (string) $vrsta === $kljuc ? 'izabrana' : '' }}" href="{{ request()->fullUrlWithQuery(['vrsta' => $kljuc ?: null]) }}">{{ $natpis }} <b>{{ $poVrsti[$kljuc] }}</b></a>
        @endforeach
    </div>

    @if($uzroci->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3 no-print" role="group" aria-label="Uzrok">
            <span class="small text-muted">Uzrok:</span>
            @foreach($uzroci as $kljuc => $broj)
                <a class="brza {{ $uzrok === $kljuc ? 'izabrana' : '' }}" href="{{ request()->fullUrlWithQuery(['uzrok' => $uzrok === $kljuc ? null : $kljuc]) }}">{{ \App\Models\Ovca::UZROCI_UGINUCA[$kljuc] ?? 'Nije upisano' }} <b>{{ $broj }}</b>@if($uzrok === $kljuc)<i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">Ukloni filter</span>@endif</a>
            @endforeach
        </div>
    @endif

    <section class="panel">
        <table class="table table-hover mb-0 align-middle lista-ovaca">
            <thead>
                <tr>
                    <th scope="col">Životinja</th>
                    <th scope="col">Uginulo</th>
                    <th scope="col">Starost</th>
                    <th scope="col">Uzrok</th>
                    <th scope="col">Težina</th>
                    <th scope="col">Majka</th>
                    <th scope="col">Štala / tor</th>
                    <th scope="col">Unio</th>
                </tr>
            </thead>
            <tbody>
                @forelse($uginuca as $o)
                    <tr>
                        <td class="glavna">
                            <a href="{{ route('ovca.detalji', $o->cips) }}" class="veza-zelena">@include('pregled._markica-boja', ['markica' => $o->interni_broj]) {{ $o->jeJanje() ? 'Janje' : 'Ovca' }} {{ $o->interni_broj ?: $o->cips }}</a>
                            @if($o->interni_broj)<div class="small text-muted">{{ $o->cips }}</div>@endif
                        </td>
                        <td class="text-nowrap">{{ $o->datum_izlaska->isToday() ? 'danas' : ($o->datum_izlaska->isYesterday() ? 'jučer' : $o->datum_izlaska->format('d.m.Y')) }}</td>
                        <td class="text-nowrap" data-naziv="Starost">{{ $o->starostTekst() ?: '—' }}</td>
                        <td data-naziv="Uzrok">
                            @if($o->uzrok_uginuca_naziv){{ $o->uzrok_uginuca_naziv }}@else<span class="text-muted">nije upisan</span>@endif
                            @if($o->napomena_izlaska)<div class="small text-muted">{{ $o->napomena_izlaska }}</div>@endif
                        </td>
                        <td class="text-nowrap" data-naziv="Težina">{{ $o->tezina_uginuca_tekst ?? '—' }}</td>
                        <td data-naziv="Majka">{{ $o->broj_majke ?: 'nepoznata' }}</td>
                        <td class="text-nowrap">@if($o->smjestaj){{ $o->smjestaj }}@else<span class="oznaka oznaka-zuta">bez štale</span>@endif</td>
                        <td data-naziv="Unio">{{ $o->izlazakUnio->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Nema uginuća za ovaj izbor.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection
