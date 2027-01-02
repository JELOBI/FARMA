@extends('layouts.app')

@section('title', 'Štala')

@include('stala._stil')

@section('content')
<div class="stala-wrap">

    <div class="d-flex justify-content-between align-items-center">
        <h1 class="h2 fw-bold mb-0">Štala</h1>
        <a href="{{ route('stala.uputstvo') }}" class="veza-zelena py-2"><i class="bi bi-question-circle me-1" aria-hidden="true"></i>Uputstvo</a>
    </div>
    <p class="text-muted">{{ ucfirst(now()->locale('bs')->isoFormat('dddd, D.M.YYYY.')) }}</p>

    <div class="plocice mb-3">
        <a href="{{ route('stala.janje') }}" class="plocica plocica-janje">
            <i class="bi bi-plus-circle" aria-hidden="true"></i>Novo janje
        </a>
        <a href="{{ route('stala.uginuce') }}" class="plocica plocica-uginuce">
            <i class="bi bi-dash-circle" aria-hidden="true"></i>Uginuće
        </a>
        <button type="button" class="stala-veza" id="skenirajOvcu"><i class="bi bi-upc-scan" aria-hidden="true"></i>Skeniraj ovcu</button>
        <a href="{{ route('stala.pravi-brojevi') }}" class="stala-veza {{ $cekaBroj ? 'zuta' : '' }}">Pravi brojevi <span>{{ $cekaBroj }}</span></a>
        @if(auth()->user()->isFarmer())
            <a href="{{ route('hrana.mjesanje') }}" class="stala-veza" style="grid-column: 1 / -1;"><i class="bi bi-basket" aria-hidden="true"></i>Hrana: novo mješanje</a>
        @endif
    </div>

    <section class="stala-kartica">
        <h2>Tvoji unosi <small>danas {{ $unosi->whereNull('ponisteno_at')->filter(fn ($u) => $u->created_at->isToday())->count() }}</small></h2>

        @forelse($unosi as $u)
            <div class="unos-red {{ $u->ponisteno_at ? 'ponisten' : '' }}">
                <span class="unos-tacka" style="background: {{ $u->tip === 'janje' ? '#2f7a4f' : '#9b1c1c' }}"></span>
                <div class="flex-grow-1" style="min-width:0">
                    <div class="unos-tekst fw-semibold">{{ $u->opis }}</div>
                    <div class="small text-muted">
                        {{ $u->created_at->isToday() ? '' : 'jučer ' }}{{ $u->created_at->format('H:i') }}
                        @if(!$u->datum->isToday()) · za {{ $u->datum->format('d.m.') }} @endif
                        @if($u->ponisteno_at) · poništeno @endif
                    </div>
                </div>
                @if($u->mozePonistiti(auth()->user()))
                    <form method="POST" action="{{ route('stala.ponisti', $u) }}" data-opis="{{ $u->opis }}"
                          onsubmit="return confirm('Poništiti ovaj unos?\n\n' + this.dataset.opis);">
                        @csrf
                        <button class="btn btn-outline-secondary" style="min-height:44px;">Poništi</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-muted mb-0">U zadnja 24 sata nema unosa.</p>
        @endforelse
    </section>

    @if(auth()->user()->isFarmer())
        <a href="{{ route('pregled.index') }}" class="veza-zelena d-block text-center py-2">Svi unosi su u Pregledu</a>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.getElementById('skenirajOvcu').addEventListener('click', () => {
    if (!window.FarmaBarkod || !FarmaBarkod.podrzano) {
        window.location.href = @json(route('ovca.pretraga'));
        return;
    }
    FarmaBarkod.otvori(upit => {
        window.location.href = @json(route('ovca.skeniraj')) + '?q=' + encodeURIComponent(upit);
    });
});
</script>
@endpush
