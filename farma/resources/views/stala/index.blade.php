@extends('layouts.app')

@section('title', 'Štala')

@include('stala._stil')

@section('content')
<div class="stala-wrap">

    <div class="mb-3">
        <div class="text-muted">{{ ucfirst(now()->locale('bs')->isoFormat('dddd, D.M.YYYY.')) }}</div>
        <h1 class="h3 fw-bold mb-0">Šta unosiš?</h1>
    </div>

    <div class="plocice mb-3">
        <a href="{{ route('stala.janje') }}" class="plocica plocica-janje">
            <i class="bi bi-plus-circle" aria-hidden="true"></i>Novo janje
        </a>
        <a href="{{ route('stala.uginuce') }}" class="plocica plocica-uginuce">
            <i class="bi bi-dash-circle" aria-hidden="true"></i>Uginuće
        </a>
    </div>

    <div class="plocice mb-3" style="grid-auto-rows: 56px;">
        <button type="button" class="btn btn-light border btn-veliko" id="skenirajOvcu">
            <i class="bi bi-upc-scan me-1 text-success"></i>Skeniraj ovcu
        </button>
        <a href="{{ route('stala.pravi-brojevi') }}" class="btn btn-veliko d-flex align-items-center justify-content-center"
           style="background:#fff7dc;border:1px solid #e9cf72;color:#5a4300;">
            Pravi brojevi
            @if($cekaBroj)<span class="badge ms-2" style="background:#f2c230;color:#3a2b00;">{{ $cekaBroj }}</span>@endif
        </a>
    </div>

    <section class="stala-kartica">
        <h2>Danas si unio <small>{{ $unosi->whereNull('ponisteno_at')->count() }} {{ $unosi->whereNull('ponisteno_at')->count() === 1 ? 'unos' : 'unosa' }}</small></h2>

        @forelse($unosi as $u)
            <div class="unos-red {{ $u->ponisteno_at ? 'ponisten' : '' }}">
                <span class="unos-tacka" style="background: {{ $u->tip === 'janje' ? '#2f7a4f' : '#9b1c1c' }}"></span>
                <div class="flex-grow-1" style="min-width:0">
                    <div class="unos-tekst fw-semibold">{{ $u->opis }}</div>
                    <div class="small text-muted">
                        {{ $u->created_at->format('H:i') }}
                        @if(!$u->datum->isToday()) · datum {{ $u->datum->format('d.m.') }} @endif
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
            <p class="text-muted mb-0">Danas još nema unosa.</p>
        @endforelse
    </section>

    @if(auth()->user()->isFarmer())
        <a href="{{ route('pregled.index') }}" class="d-block text-center"><i class="bi bi-bar-chart-line me-1"></i>Pregled svih unosa</a>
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
