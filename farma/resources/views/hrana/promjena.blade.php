@extends('layouts.app')
@php
    $nabavka = $tip === 'nabavka';
    $naslov  = $nabavka ? 'Zaduženje hrane' : 'Otpis / izdavanje';
    $izabrano = (int) old('hranivo_id', request()->integer('hranivo') ?: $hraniva->first()?->id);
    $jedinica = old('jedinica', $nabavka ? 't' : 'kg');
@endphp
@section('title', $naslov)

@include('hrana._forma')

@section('content')
<div class="stala-wrap">
    <a href="{{ route('hrana.index') }}" class="stala-nazad"><i class="bi bi-arrow-left me-1"></i>Hrana</a>
    <h1 class="h2 fw-bold mb-1">{{ $naslov }}</h1>
    <p class="text-muted">{{ $nabavka ? 'Hrana koja je stigla na farmu.' : 'Hrana koja je otišla sa stanja, a nije stavljena u mixericu.' }}</p>

    @include('hrana._greske')

    <form method="POST" action="{{ route('hrana.promjena.snimi', $tip) }}" class="hrana-forma" novalidate>
        @csrf
        <section class="stala-kartica">
            <div class="mb-3">@include('hrana._datum')</div>

            <label for="hranivo" class="form-label small text-muted mb-1">Hranivo</label>
            <select name="hranivo_id" id="hranivo" class="form-select polje-veliko mb-3">
                @foreach($hraniva as $h)
                    <option value="{{ $h->id }}" data-jedinice="{{ json_encode($h->jedinice()) }}" @selected($izabrano === $h->id)>{{ $h->naziv }} (na stanju {{ \App\Support\Kolicina::tekst($stanja[$h->id] ?? 0) }})</option>
                @endforeach
            </select>

            <div class="hrana-red d-block p-0 border-0">
                <label for="kolicina" class="form-label small text-muted mb-1">Količina</label>
                <div class="input-group">
                    <input type="text" inputmode="decimal" name="kolicina" id="kolicina" autocomplete="off" value="{{ old('kolicina') }}"
                           class="form-control polje-veliko @error('kolicina') is-invalid @enderror" placeholder="npr. {{ $nabavka ? '150' : '200' }}">
                    <select name="jedinica" id="jedinica" class="form-select hrana-jedinica" aria-label="Jedinica mjere"></select>
                </div>
                <div class="hrana-kg small text-muted mt-1" aria-live="polite"></div>
            </div>
        </section>

        @if($nabavka)
            <section class="stala-kartica">
                <h2>Nabavka <small>nije obavezno</small></h2>
                <label for="dobavljac" class="form-label small text-muted mb-1">Dobavljač</label>
                <input type="text" name="dobavljac" id="dobavljac" class="form-control mb-3" maxlength="150" list="dobavljaci" value="{{ old('dobavljac') }}">
                <datalist id="dobavljaci">@foreach($dobavljaci as $d)<option value="{{ $d }}">@endforeach</datalist>
                <label for="cijena" class="form-label small text-muted mb-1">Ukupna cijena (KM)</label>
                <input type="text" inputmode="decimal" name="cijena" id="cijena" class="form-control @error('cijena') is-invalid @enderror" autocomplete="off" value="{{ old('cijena') }}">
            </section>
        @else
            <section class="stala-kartica">
                <h2>Razlog</h2>
                <div class="izbori-red">
                    @foreach(\App\Models\HranaPromjena::RAZLOZI as $kljuc => $naziv)
                        <input type="radio" class="btn-check" name="razlog" id="razlog_{{ $kljuc }}" value="{{ $kljuc }}" @checked(old('razlog') === $kljuc)>
                        <label class="btn btn-outline-success" for="razlog_{{ $kljuc }}">{{ $naziv }}</label>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="stala-kartica">
            <label for="napomena" class="form-label small text-muted mb-1">Napomena</label>
            <input type="text" name="napomena" id="napomena" class="form-control" maxlength="255" value="{{ old('napomena') }}">
        </section>

        <button type="submit" class="btn btn-success btn-sacuvaj">{{ $nabavka ? 'Zaduži' : 'Otpiši' }}</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const hranivo = document.getElementById('hranivo'), jedinica = document.getElementById('jedinica');
    let zeljena = @json($jedinica);
    function popuni() {
        const j = JSON.parse(hranivo.selectedOptions[0]?.dataset.jedinice || '{}');
        jedinica.replaceChildren(...Object.entries(j).map(([kljuc, [natpis, kg]]) => {
            const o = new Option(natpis, kljuc);
            o.dataset.kg = kg;
            return o;
        }));
        jedinica.value = j[zeljena] ? zeljena : 'kg';
        hranaIzracunaj();
    }
    jedinica.addEventListener('change', () => { zeljena = jedinica.value; });
    hranivo.addEventListener('change', popuni);
    popuni();
})();
</script>
@endpush
