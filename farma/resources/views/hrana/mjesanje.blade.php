@extends('layouts.app')
@section('title', 'Novo mješanje')

@include('hrana._forma')

@section('content')
<div class="stala-wrap">
    <a href="{{ route('hrana.index') }}" class="stala-nazad"><i class="bi bi-arrow-left me-1"></i>Hrana</a>
    <h1 class="h2 fw-bold mb-3">Novo mješanje</h1>

    @include('hrana._greske')

    <form method="POST" action="{{ route('hrana.mjesanje.snimi') }}" class="hrana-forma" novalidate>
        @csrf
        <input type="hidden" name="kljuc" value="{{ $kljuc }}">

        <section class="stala-kartica">
            <h2>Kada i za koga?</h2>
            <div class="mb-3">@include('hrana._datum')</div>
            <label for="stala" class="form-label small text-muted mb-1">Štala (nije obavezno)</label>
            <select name="stala" id="stala" class="form-select polje-veliko">
                <option value="">Sve štale</option>
                @foreach($stale as $s)
                    <option value="{{ $s->id_stala }}" @selected(old('stala') == $s->id_stala)>{{ $s->naziv }}</option>
                @endforeach
            </select>
        </section>

        <section class="stala-kartica">
            <h2>Sastojci</h2>
            <p class="small text-muted {{ $zadnja->has('') && !old('stavke') ? '' : 'd-none' }}" id="izZadnjeg">
                Popunjeno kao zadnje mješanje (<span>{{ $zadnja['']['datum'] ?? '' }}</span>). Promijeni šta je drugačije.
            </p>
            @forelse($hraniva as $h)
                @include('hrana._red', ['vrijednost' => $zadnja->has('') ? ($zadnja['']['sastojci'][$h->id] ?? null) : null])
            @empty
                <p>Nema aktivnih hraniva. <a href="{{ route('hrana.hraniva') }}" class="veza-zelena">Dodaj hranivo</a></p>
            @endforelse
            <div class="hrana-ukupno"><span>Ukupno</span><span id="ukupno"></span></div>
        </section>

        <section class="stala-kartica">
            <label for="napomena" class="form-label small text-muted mb-1">Napomena</label>
            <input type="text" name="napomena" id="napomena" class="form-control" maxlength="255" value="{{ old('napomena') }}">
        </section>

        <button type="submit" class="btn btn-success btn-sacuvaj">Sačuvaj mješanje</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Izbor štale ponudi zadnje mješanje te štale, osim ako je korisnik već mijenjao količine
    const zadnja = @json((object) $zadnja->all());
    const redovi = document.querySelectorAll('.hrana-red'), poruka = document.getElementById('izZadnjeg');
    let mijenjano = @json((bool) old('stavke'));
    redovi.forEach(r => r.addEventListener('input', () => { mijenjano = true; }));

    document.getElementById('stala').addEventListener('change', e => {
        const m = zadnja[e.target.value] || zadnja[''];
        if (mijenjano || !m) return;
        redovi.forEach(r => {
            const [kolicina, jedinica] = m.sastojci[r.dataset.hranivo] || ['', 'kg'];
            r.querySelector('input').value = kolicina;
            r.querySelector('select').value = jedinica;
        });
        poruka.querySelector('span').textContent = m.datum;
        hranaIzracunaj();
    });
})();
</script>
@endpush
