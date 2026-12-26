@extends('layouts.app')
@section('title', 'Vakcinacijski kalendar')

@include('partials._stil-panel')

@php
    $adresa = fn (?string $s) => route('admin.vakcinacije', array_filter(['lijek' => $lijek?->id_lijek, 'dana' => $dana, 'stala' => $stala, 'stanje' => $s]));
    $stanja = ['nikad' => 'Nikad tretirane', 'isteklo' => 'Istekao interval', 'uredna' => 'Uredne'];
@endphp

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Vakcinacijski kalendar</h1>
            <div class="text-muted">{{ $lijek ? $lijek->naziv . ' · svakih ' . $dana . ' dana · ' . $rezultati->count() . ' u ovom prikazu' : 'Kojim ovcama je vrijeme za tretman' }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('skeniranje.index', ['akcija' => 'lijek']) }}" class="btn btn-success"><i class="bi bi-upc-scan me-1"></i>Daj lijek skeniranjem</a>
            <a href="{{ route('admin.lijekovi') }}" class="btn btn-outline-success"><i class="bi bi-prescription2 me-1"></i>Lijekovi</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.vakcinacije') }}" class="d-flex flex-wrap align-items-center gap-2 mb-3 no-print">
        @if($stanje)<input type="hidden" name="stanje" value="{{ $stanje }}">@endif
        {{-- Novi lijek kreće od svog preporučenog intervala --}}
        <select name="lijek" class="form-select" style="width: auto; max-width: 100%;" aria-label="Lijek" onchange="if (this.form.dana) this.form.dana.value = ''; this.form.submit()">
            <option value="">Izaberi lijek…</option>
            @foreach($lijekovi as $l)
                <option value="{{ $l->id_lijek }}" @selected($lijek?->id_lijek === $l->id_lijek)>{{ $l->naziv }}{{ $l->interval_dana ? ' (svakih ' . $l->interval_dana . ' dana)' : '' }}</option>
            @endforeach
        </select>
        @if($lijek)
            <select name="stala" class="form-select" style="width: auto;" aria-label="Štala" onchange="this.form.submit()">
                <option value="">Sve štale</option>
                @foreach($stale as $s)
                    <option value="{{ $s->id_stala }}" @selected($stala === $s->id_stala)>{{ $s->naziv }}</option>
                @endforeach
            </select>
            <div class="input-group" style="width: 310px;">
                <label class="input-group-text" for="intervalDana">Svakih</label>
                <input type="number" name="dana" id="intervalDana" class="form-control" value="{{ $dana }}" min="1" max="3650">
                <span class="input-group-text">dana</span>
                <button class="btn btn-success">Prikaži</button>
            </div>
        @endif
    </form>

    @if($lijek)
        <div class="d-flex flex-wrap gap-2 mb-3 no-print" role="group" aria-label="Stanje">
            <a class="brza {{ $stanje ? '' : 'izabrana' }}" href="{{ $adresa(null) }}">Sve <b>{{ $ukupno }}</b></a>
            @foreach($stanja as $kljuc => $natpis)
                <a class="brza {{ $stanje === $kljuc ? 'izabrana' : '' }}" href="{{ $adresa($kljuc) }}">{{ $natpis }} <b>{{ $brojevi[$kljuc] ?? 0 }}</b></a>
            @endforeach
        </div>

        <section class="panel">
            <table class="table table-hover mb-0 align-middle lista-ovaca">
                <thead>
                    <tr>
                        <th scope="col">Ovca</th>
                        <th scope="col">Štala / tor</th>
                        <th scope="col">Zadnji tretman</th>
                        <th scope="col">Prošlo</th>
                        <th scope="col">Sljedeći tretman</th>
                        <th scope="col">Stanje</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rezultati as $r)
                        <tr>
                            <td class="glavna">
                                <a href="{{ route('ovca.detalji', $r->ovca->cips) }}" class="veza-zelena">{{ $r->ovca->cips }}</a>
                                @if($r->ovca->interni_broj)<div class="small text-muted">{{ $r->ovca->interni_broj }}</div>@endif
                            </td>
                            <td>@include('pregled._smjestaj', ['o' => $r->ovca])</td>
                            <td data-naziv="Zadnji">{{ $r->zadnji?->format('d.m.Y') ?? '—' }}</td>
                            <td data-naziv="Prošlo">{{ $r->proslo === null ? '—' : $r->proslo . ' d.' }}</td>
                            <td data-naziv="Sljedeći">{{ $r->sljedeci?->format('d.m.Y') ?? '—' }}</td>
                            <td><span class="oznaka {{ $r->stanje === 'uredna' ? 'oznaka-zelena' : 'oznaka-zuta' }}">{{ ['nikad' => 'nikad tretirana', 'isteklo' => 'potreban tretman', 'uredna' => 'uredna'][$r->stanje] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Nema ovaca za ovaj izbor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @else
        <section class="panel"><div class="panel-prazno">
            @if($lijekovi->isEmpty())
                Još nema upisanih lijekova. <a href="{{ route('admin.lijekovi') }}" class="veza-zelena">Dodaj lijek</a>
            @else
                Izaberi lijek da vidiš kojim ovcama je vrijeme za tretman, koje nikad nisu tretirane i koje su uredne.
            @endif
        </div></section>
    @endif
</div>
@endsection
