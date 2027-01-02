@extends('layouts.app')
@php
    $pocetno = $tip === 'pocetno';
    $naslov  = $pocetno ? 'Početno stanje' : 'Korekcija stanja';
    $dan     = \Carbon\Carbon::parse(config('farma.hrana_pocetak'))->format('d.m.Y.');
@endphp
@section('title', $naslov)

@include('hrana._forma')

@section('content')
<div class="stala-wrap">
    <a href="{{ route('hrana.index') }}" class="stala-nazad"><i class="bi bi-arrow-left me-1"></i>Hrana</a>
    <h1 class="h2 fw-bold mb-1">{{ $naslov }}</h1>
    <p class="text-muted">
        @if($pocetno)
            Koliko je hrane bilo na dan {{ $dan }}, prije prvog mješanja. Može se upisati ili ispraviti i kasnije, a stanje se samo preračuna.
        @else
            Upiši koliko hrane stvarno ima. Razliku do stanja u aplikaciji program knjiži sam.
        @endif
        Prazno polje znači da se to hranivo ne mijenja.
    </p>

    @include('hrana._greske')

    <form method="POST" action="{{ route('hrana.stanje.snimi', $tip) }}" class="hrana-forma" novalidate>
        @csrf
        @unless($pocetno)
            <section class="stala-kartica">@include('hrana._datum')</section>
        @endunless

        <section class="stala-kartica">
            <h2>{{ $pocetno ? 'Stanje na dan ' . $dan : 'Stvarno stanje' }}</h2>
            @foreach($hraniva as $h)
                @include('hrana._red', [
                    'vrijednost'   => null,
                    'podrazumijevana' => 't',
                    'napomenaReda' => $pocetno
                        ? ($pocetna->has($h->id) ? 'upisano ' . \App\Support\Kolicina::tekst($pocetna[$h->id]->kolicina_kg) : 'nije upisano')
                        : null,
                ])
            @endforeach
        </section>

        <section class="stala-kartica">
            <label for="napomena" class="form-label small text-muted mb-1">Napomena</label>
            <input type="text" name="napomena" id="napomena" class="form-control" maxlength="255" value="{{ old('napomena') }}">
        </section>

        <button type="submit" class="btn btn-success btn-sacuvaj">Sačuvaj stanje</button>
    </form>
</div>
@endsection
