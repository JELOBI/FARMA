@extends('layouts.app')

@section('title', 'Pravi brojevi')

@include('stala._stil')

@section('content')
<div class="stala-wrap">
    <div class="stala-naslov">
        <a href="{{ route('stala.index') }}" class="nazad" aria-label="Nazad"><i class="bi bi-chevron-left"></i></a>
        <h1>Pravi brojevi</h1>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">@foreach($errors->all() as $g)<div>{{ $g }}</div>@endforeach</div>
    @endif

    <p class="text-muted">Janjad koja još imaju privremeni broj. Kad janje dobije markicu sa pravim brojem, dodirni ga i skeniraj ili upiši broj.</p>

    <div class="mb-3">
        <label for="filter" class="visually-hidden">Traži janje</label>
        <input type="search" id="filter" class="form-control polje-veliko" placeholder="Traži: broj markice, majka…" autocomplete="off">
    </div>

    @forelse($janjad as $o)
        <section class="stala-kartica janje-red" data-trazi="{{ mb_strtolower($o->cips . ' ' . $o->interni_broj . ' ' . $o->broj_majke) }}">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-bold fs-5">{{ $o->interni_broj ?: '—' }} <span class="badge text-bg-light border">{{ $o->spolRel->naziv ?? '?' }}</span></div>
                    <div class="small text-muted">
                        {{ $o->cips }}<br>
                        Rođeno {{ $o->datum_rodjenja?->format('d.m.Y') ?? '—' }}
                        · majka {{ $o->broj_majke ?: 'nepoznata' }}
                        · {{ $o->stalaRel->naziv ?? 'bez štale' }}
                    </div>
                </div>
                <button type="button" class="btn btn-success btn-veliko flex-shrink-0 otvori" aria-expanded="{{ old('za') === $o->cips ? 'true' : 'false' }}">Dodijeli broj</button>
            </div>
            <form method="POST" action="{{ route('stala.pravi-broj.snimi', $o->cips) }}" class="mt-3 dodjela {{ old('za') === $o->cips ? '' : 'd-none' }}">
                @csrf
                <input type="hidden" name="za" value="{{ $o->cips }}">
                <div class="input-group">
                    <input type="text" name="novi_cips" class="form-control polje-veliko" placeholder="Pravi broj (CIPS)"
                           value="{{ old('za') === $o->cips ? old('novi_cips') : '' }}" autocomplete="off" aria-label="Pravi broj za {{ $o->interni_broj ?: $o->cips }}">
                    <button type="button" class="btn btn-outline-success px-3 skeniraj" aria-label="Skeniraj markicu"><i class="bi bi-camera"></i></button>
                </div>
                <button class="btn btn-success btn-veliko w-100 mt-2">Sačuvaj broj</button>
            </form>
        </section>
    @empty
        <div class="stala-kartica text-center text-muted">Sva janjad imaju prave brojeve.</div>
    @endforelse
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.janje-red').forEach(red => {
    const forma = red.querySelector('.dodjela');
    const polje = forma.querySelector('input[name=novi_cips]');
    red.querySelector('.otvori').addEventListener('click', e => {
        forma.classList.toggle('d-none');
        e.currentTarget.setAttribute('aria-expanded', forma.classList.contains('d-none') ? 'false' : 'true');
        if (!forma.classList.contains('d-none')) polje.focus();
    });
    forma.querySelector('.skeniraj').addEventListener('click', () => {
        if (!FarmaBarkod.podrzano) { polje.focus(); return; }
        FarmaBarkod.otvori(upit => { polje.value = upit; polje.focus(); });
    });
    forma.addEventListener('submit', e => {
        if (!polje.value.trim()) { e.preventDefault(); polje.focus(); return; }
        if (!confirm('Janje ' + red.querySelector('.fw-bold').textContent.trim() + ' dobija broj ' + polje.value.trim() + '. Tačno?')) e.preventDefault();
    });
});
document.getElementById('filter').addEventListener('input', e => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('.janje-red').forEach(red => red.classList.toggle('d-none', q && !red.dataset.trazi.includes(q)));
});
</script>
@endpush
