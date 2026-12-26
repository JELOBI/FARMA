@extends('layouts.app')

@section('title', 'Janjad')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <a href="{{ route('pregled.index', request()->only(['period', 'od', 'do', 'stala'])) }}" class="small text-secondary text-decoration-none no-print"><i class="bi bi-arrow-left me-1"></i>Pregled</a>
            <h1 class="h2 fw-bold mb-0">Janjad</h1>
            <div class="text-muted">
                {{ $p->natpis }}{{ $stala ? ' · ' . ($stale->firstWhere('id_stala', $stala)->naziv ?? '') : '' }}
                · {{ $janjad->count() }} živo rođeno{{ $suzeno ? '' : ' · ' . $mrtvo . ' mrtvo rođeno' }}
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('stala.janje') }}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Novo janje</a>
            <a href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
        </div>
    </div>

    <div class="mb-3">@include('pregled._filter')</div>

    <div class="d-flex flex-wrap gap-2 mb-2 no-print" role="group" aria-label="Spol">
        @foreach(['' => 'Sva', 'M' => 'Muška', 'Z' => 'Ženska', 'bez' => 'Bez upisanog spola'] as $kljuc => $natpis)
            @if($poSpolu[$kljuc] || $kljuc !== 'bez' || $spol === 'bez')
                <a class="brza {{ (string) $spol === $kljuc ? 'izabrana' : '' }}" href="{{ request()->fullUrlWithQuery(['spol' => $kljuc ?: null]) }}">{{ $natpis }} <b>{{ $poSpolu[$kljuc] }}</b></a>
            @endif
        @endforeach
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3 no-print" role="group" aria-label="Stanje">
        <span class="small text-muted">Stanje:</span>
        @foreach(['zive' => 'U stadu', 'izasle' => 'Izašle iz stada', 'ceka-broj' => 'Čeka pravi broj'] as $kljuc => $natpis)
            <a class="brza {{ $stanje === $kljuc ? 'izabrana' : '' }}" href="{{ request()->fullUrlWithQuery(['stanje' => $stanje === $kljuc ? null : $kljuc]) }}">{{ $natpis }} <b>{{ $poStanju[$kljuc] }}</b>@if($stanje === $kljuc)<i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">Ukloni filter</span>@endif</a>
        @endforeach
    </div>

    <section class="panel">
        <table class="table table-hover mb-0 align-middle lista-ovaca">
            <thead>
                <tr>
                    <th scope="col">Markica / broj</th>
                    <th scope="col">Rođeno</th>
                    <th scope="col">Spol</th>
                    <th scope="col">Težina</th>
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
                    <tr><td colspan="8" class="text-center text-muted py-4">Nema janjadi za ovaj izbor.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection
