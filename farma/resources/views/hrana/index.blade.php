@extends('layouts.app')
@section('title', 'Hrana')

@include('partials._stil-panel')

@php
    use App\Support\Kolicina;
    $bezPocetnog = $hraniva->where('aktivno', true)->where('ima_pocetno', false);
@endphp

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Hrana</h1>
            <div class="text-muted">Stanje na dan {{ now()->format('d.m.Y.') }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('hrana.mjesanje') }}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Novo mješanje</a>
            <a href="{{ route('hrana.promjena', 'nabavka') }}" class="btn btn-outline-success"><i class="bi bi-truck me-1"></i>Zaduženje</a>
            <a href="{{ route('hrana.promjena', 'otpis') }}" class="btn btn-outline-success">Otpis / izdavanje</a>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Više</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('hrana.stanje', 'popis') }}">Korekcija stanja</a></li>
                    <li><a class="dropdown-item" href="{{ route('hrana.stanje', 'pocetno') }}">Početno stanje</a></li>
                    <li><a class="dropdown-item" href="{{ route('hrana.hraniva') }}">Hraniva i jedinice</a></li>
                    <li><a class="dropdown-item" href="{{ route('izvjestaji.hrana') }}">Izvještaj o potrošnji</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('hrana.uputstvo') }}">Uputstvo</a></li>
                </ul>
            </div>
        </div>
    </div>

    @if($bezPocetnog->isNotEmpty())
        <div class="alert alert-warning">
            Početno stanje nije upisano za: <b>{{ $bezPocetnog->pluck('naziv')->implode(', ') }}</b>.
            Dok se ne upiše, preostala količina nije tačna. <a href="{{ route('hrana.stanje', 'pocetno') }}" class="alert-link">Upiši početno stanje</a>
        </div>
    @endif

    <div class="row g-3 mb-4 row-cols-1 row-cols-md-2 row-cols-xl-3">
        @forelse($hraniva as $h)
            <div class="col">
                <section class="tema {{ $h->stanje < 0 ? 'tema-crvena' : ($h->malo ? 'tema-zuta' : '') }}">
                    <h2>{{ $h->naziv }}
                        @if($h->stanje < 0)<span class="oznaka oznaka-crvena ms-1">u minusu</span>
                        @elseif($h->malo)<span class="oznaka oznaka-zuta ms-1">ispod minimuma</span>@endif
                        @unless($h->aktivno)<span class="oznaka ms-1">isključeno</span>@endunless
                    </h2>
                    <div class="glavni"><b>{{ Kolicina::tekst($h->stanje) }}</b><span>preostalo</span></div>
                    <div class="podnatpis">
                        @if($h->dnevno > 0)
                            troši se {{ Kolicina::tekst(round($h->dnevno)) }} dnevno{{ $h->dana !== null ? ', dovoljno za još ' . $h->dana . ' dana' : '' }}
                        @else
                            nema potrošnje u zadnjih 14 dana
                        @endif
                    </div>
                    <h3>Od početka evidencije</h3>
                    <div class="plocice-red">
                        @include('izvjestaji._brojka', ['vrijednost' => Kolicina::tekst($h->zaduzeno), 'natpis' => 'zaduženo', 'ton' => $h->zaduzeno ? null : 'nula'])
                        @include('izvjestaji._brojka', ['vrijednost' => Kolicina::tekst($h->potroseno), 'natpis' => 'u mixerici', 'ton' => $h->potroseno ? null : 'nula'])
                        @include('izvjestaji._brojka', ['vrijednost' => Kolicina::tekst($h->otpisano), 'natpis' => 'otpis / izdavanje', 'ton' => $h->otpisano ? null : 'nula'])
                        @include('izvjestaji._brojka', ['vrijednost' => Kolicina::tekst($h->korekcija), 'natpis' => 'korekcija', 'ton' => $h->korekcija ? null : 'nula'])
                    </div>
                </section>
            </div>
        @empty
            <div class="col"><div class="panel panel-prazno">Nema hraniva. <a href="{{ route('hrana.hraniva') }}" class="veza-zelena">Dodaj prvo</a></div></div>
        @endforelse
    </div>

    <div class="panel mb-4" id="mjesanja">
        <div class="panel-naslov"><h2>Mješanja</h2><a href="{{ route('izvjestaji.hrana') }}">Potrošnja po danima</a></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Datum</th><th>Sastojci</th><th class="text-end">Ukupno</th><th>Štala</th><th>Unio</th><th><span class="visually-hidden">Akcije</span></th></tr></thead>
                <tbody>
                    @forelse($mjesanja as $m)
                        <tr class="{{ $m->ponisteno_at ? 'text-decoration-line-through opacity-50' : '' }}">
                            <td class="text-nowrap">{{ $m->datum->format('d.m.Y.') }}<div class="small text-muted">uneseno {{ $m->created_at->format('d.m. H:i') }}</div></td>
                            <td>
                                @foreach($m->sastojci as $s)
                                    <div><b>{{ $s->hranivo->naziv }}</b> {{ Kolicina::tekst(-$s->kolicina_kg) }}@if($s->uneseno_tekst) <span class="small text-muted">({{ $s->uneseno_tekst }})</span>@endif</div>
                                @endforeach
                                @if($m->napomena)<div class="small text-muted">{{ $m->napomena }}</div>@endif
                            </td>
                            <td class="text-end text-nowrap fw-bold">{{ Kolicina::tekst(-$m->sastojci->sum('kolicina_kg')) }}</td>
                            <td>{{ $m->stalaRel->naziv ?? 'sve' }}</td>
                            <td>{{ $m->user->name ?? '—' }}</td>
                            <td class="text-end">
                                @unless($m->ponisteno_at)
                                    <form method="POST" action="{{ route('hrana.mjesanje.ponisti', $m) }}" onsubmit="return confirm('Poništiti cijelo ovo mješanje?');">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary">Poništi</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">Još nema mješanja.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($mjesanja->hasPages())<div class="panel-tijelo no-print">{{ $mjesanja->fragment('mjesanja')->links('pagination::bootstrap-5') }}</div>@endif
    </div>

    <div class="panel" id="promjene">
        <div class="panel-naslov"><h2>Zaduženja, otpisi i korekcije</h2></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Datum</th><th>Vrsta</th><th>Hranivo</th><th class="text-end">Količina</th><th>Detalji</th><th>Unio</th><th><span class="visually-hidden">Akcije</span></th></tr></thead>
                <tbody>
                    @forelse($promjene as $p)
                        <tr class="{{ $p->ponisteno_at ? 'text-decoration-line-through opacity-50' : '' }}">
                            <td class="text-nowrap">{{ $p->datum->format('d.m.Y.') }}</td>
                            <td>{{ $p->tip_naziv }}</td>
                            <td>{{ $p->hranivo->naziv }}</td>
                            <td class="text-end text-nowrap fw-bold">{{ $p->kolicina_kg > 0 ? '+' : '' }}{{ Kolicina::tekst($p->kolicina_kg) }}</td>
                            <td class="small text-muted">{{ collect([
                                $p->tip === 'popis' ? 'stvarno stanje ' . Kolicina::tekst($p->stvarno_kg) : null,
                                $p->uneseno_tekst,
                                \App\Models\HranaPromjena::RAZLOZI[$p->razlog] ?? null,
                                $p->dobavljac,
                                $p->cijena !== null ? number_format($p->cijena, 2, ',', '.') . ' KM' : null,
                                $p->napomena,
                            ])->filter()->implode(' · ') }}</td>
                            <td>{{ $p->user->name ?? '—' }}</td>
                            <td class="text-end">
                                @unless($p->ponisteno_at)
                                    <form method="POST" action="{{ route('hrana.promjena.ponisti', $p) }}" onsubmit="return confirm('Poništiti ovaj unos?');">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary">Poništi</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">Još nema unosa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($promjene->hasPages())<div class="panel-tijelo no-print">{{ $promjene->fragment('promjene')->links('pagination::bootstrap-5') }}</div>@endif
    </div>
</div>
@endsection
