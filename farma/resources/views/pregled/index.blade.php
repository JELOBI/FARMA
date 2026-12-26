@extends('layouts.app')

@section('title', 'Pregled')

@push('styles')
<style>
    .tema { background: #fff; border: 1px solid #d5dfd9; border-top: 4px solid #2f7a4f; border-radius: 12px; padding: 16px; height: 100%; }
    .tema-zuta { border-top-color: #e0b32e; }
    .tema-crvena { border-top-color: #b3261e; }
    .tema h2 { font-size: 1.05rem; font-weight: 700; margin: 0 0 4px; }
    .tema h2 i { color: #5b6660; }
    .tema .glavni { display: inline-flex; align-items: baseline; gap: 8px; color: inherit; text-decoration: none; }
    .tema .glavni b { font-size: 2.4rem; font-weight: 800; line-height: 1.15; }
    .tema a.glavni:hover span { text-decoration: underline; }
    .tema .glavni span, .tema .podnatpis { color: #5b6660; }
    .tema .podnatpis { font-size: .85rem; min-height: 1.3em; }
    .tema h3 { font-size: .75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #5b6660; margin: 12px 0 6px; }
    .plocice-red { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .plo { display: block; background: #f1f5f3; border-left: 3px solid #2f7a4f; border-radius: 6px; padding: 6px 10px; color: #1b1f1d; text-decoration: none; }
    .plo b { display: block; font-size: 1.2rem; line-height: 1.25; }
    .plo span { display: block; font-size: .82rem; line-height: 1.25; }
    a.plo:hover { background: #e3ece7; color: #1b1f1d; }
    .plo-zuta, a.plo-zuta:hover { background: #fff7dc; border-left-color: #e0b32e; color: #5a4300; }
    .plo-crvena, a.plo-crvena:hover { background: #fbe9e7; border-left-color: #b3261e; color: #8c1d18; }
    .plo-nula, a.plo-nula:hover { background: #fafbfa; border-left-color: #cfdad4; color: #6b756f; }

    .panel { background: #fff; border: 1px solid #d5dfd9; border-radius: 12px; overflow: hidden; }
    .panel-naslov { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-bottom: 1px solid #e6ebe8; }
    .panel-naslov h2 { font-size: 1.05rem; font-weight: 700; margin: 0; }
    .panel-naslov a { color: #2d6a4f; font-size: .9rem; }
    .panel th { font-size: .82rem; color: #5b6660; font-weight: 600; white-space: nowrap; }
    .panel td:first-child, .panel th:first-child { padding-left: 16px; }
    .panel td:last-child, .panel th:last-child { padding-right: 16px; }
    .panel tr:last-child > * { border-bottom: 0; }
    .leglo { padding: 12px 16px; border-bottom: 1px solid #e6ebe8; }
    .leglo:last-child { border-bottom: 0; }
    .janje-cip { display: inline-flex; align-items: center; gap: 6px; border: 1px solid #d5dfd9; border-radius: 8px; padding: 4px 10px; color: #1b1f1d; text-decoration: none; }
    .janje-cip:hover { background: #f1f5f3; color: #1b1f1d; }
    .janje-cip .tacka { width: 12px; height: 12px; border-radius: 50%; border: 1px solid rgba(0,0,0,.3); flex: none; }
    .janje-cip small { color: #5b6660; }
</style>
@endpush

@php
    $dan   = fn ($d) => $d->isToday() ? 'danas' : ($d->isYesterday() ? 'jučer' : $d->format('d.m.'));
    $boje  = config('farma.boje_markica');
    $lista = fn (string $prikaz) => route('pregled.stado', array_filter(['prikaz' => $prikaz, 'stala' => $stala]));
    $odrasle  = $uginulo - $uginuloJanjadi;
    $bezSpola = $rodjeno - $muskih - $zenskih;
@endphp

@section('content')
<div class="container mt-4 mb-5">

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Pregled</h1>
            <div class="text-muted">{{ $p->natpis }}{{ $stala ? ' · ' . ($stale->firstWhere('id_stala', $stala)->naziv ?? '') : '' }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('stala.janje') }}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Novo janje</a>
            <a href="{{ route('stala.uginuce') }}" class="btn btn-outline-danger"><i class="bi bi-dash-circle me-1"></i>Uginuće</a>
            <a href="{{ route('skeniranje.index') }}" class="btn btn-outline-success"><i class="bi bi-upc-scan me-1"></i>Skeniraj</a>
        </div>
    </div>

    <div class="mb-3">@include('pregled._filter')</div>

    <div class="row g-3 mb-4 row-cols-1 row-cols-md-2 row-cols-xl-4">
        <div class="col">
            <section class="tema {{ $stado['ceka-broj'] ? 'tema-zuta' : '' }}">
                <h2><i class="bi bi-plus-circle me-2"></i>Janjad</h2>
                <a class="glavni" href="{{ route('pregled.janjad', $veza) }}"><b>{{ $rodjeno }}</b><span>rođeno živo</span></a>
                <div class="podnatpis">prethodni period: {{ $rodjenoPrije }}</div>
                <h3>Od toga</h3>
                <div class="plocice-red">
                    @include('pregled._plocica', ['broj' => $muskih, 'natpis' => 'muških', 'link' => route('pregled.janjad', $veza + ['spol' => 'M']), 'ton' => null])
                    @include('pregled._plocica', ['broj' => $zenskih, 'natpis' => 'ženskih', 'link' => route('pregled.janjad', $veza + ['spol' => 'Z']), 'ton' => null])
                    @if($bezSpola)
                        @include('pregled._plocica', ['broj' => $bezSpola, 'natpis' => 'bez upisanog spola', 'link' => null, 'ton' => 'zuta'])
                    @endif
                </div>
                <h3>Uz to</h3>
                <div class="plocice-red">
                    @include('pregled._plocica', ['broj' => $mrtvo, 'natpis' => 'mrtvo rođeno', 'link' => null, 'ton' => 'crvena'])
                    @include('pregled._plocica', ['broj' => $stado['ceka-broj'], 'natpis' => 'čeka pravi broj', 'link' => $stala ? $lista('ceka-broj') : route('stala.pravi-brojevi'), 'ton' => 'zuta'])
                </div>
            </section>
        </div>

        <div class="col">
            <section class="tema {{ $uginulo ? 'tema-crvena' : '' }}">
                <h2><i class="bi bi-dash-circle me-2"></i>Uginuća</h2>
                <a class="glavni" href="{{ route('pregled.uginuca', $veza) }}"><b>{{ $uginulo }}</b><span>uginulo</span></a>
                <div class="podnatpis">prethodni period: {{ $uginuloPrije }}</div>
                <h3>Od toga</h3>
                <div class="plocice-red">
                    @include('pregled._plocica', ['broj' => $uginuloJanjadi, 'natpis' => 'janjadi do ' . config('farma.kategorija_janje_do_mjeseci', 6) . ' mj.', 'link' => route('pregled.uginuca', $veza + ['vrsta' => 'janjad']), 'ton' => 'crvena'])
                    @include('pregled._plocica', ['broj' => $odrasle, 'natpis' => 'odraslih', 'link' => route('pregled.uginuca', $veza + ['vrsta' => 'odrasle']), 'ton' => 'crvena'])
                </div>
                @if($uzroci->isNotEmpty())
                    <h3>Po uzroku</h3>
                    <div class="plocice-red">
                        @foreach($uzroci as $kljuc => $broj)
                            @include('pregled._plocica', ['broj' => $broj, 'natpis' => \App\Models\Ovca::UZROCI_UGINUCA[$kljuc] ?? 'Nije upisano', 'link' => route('pregled.uginuca', $veza + ['uzrok' => $kljuc]), 'ton' => null])
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="col">
            <section class="tema {{ $stado['bez-stale'] || $stado['bez-spola'] ? 'tema-zuta' : '' }}">
                <h2><i class="bi bi-list-ul me-2"></i>Stado</h2>
                <a class="glavni" href="{{ $lista('sve') }}"><b>{{ number_format($stado['sve'], 0, ',', '.') }}</b><span>živih</span></a>
                <div class="podnatpis">danas</div>
                <h3>Od toga</h3>
                <div class="plocice-red">
                    @include('pregled._plocica', ['broj' => $stado['ovce'], 'natpis' => 'ovaca', 'link' => $lista('ovce'), 'ton' => null])
                    @include('pregled._plocica', ['broj' => $stado['ovnovi'], 'natpis' => 'ovnova', 'link' => $lista('ovnovi'), 'ton' => null])
                    @include('pregled._plocica', ['broj' => $stado['janjad'], 'natpis' => 'janjadi', 'link' => $lista('janjad'), 'ton' => null])
                    @if($stado['bez-spola'])
                        @include('pregled._plocica', ['broj' => $stado['bez-spola'], 'natpis' => 'bez upisanog spola', 'link' => $lista('bez-spola'), 'ton' => 'zuta'])
                    @endif
                </div>
                @unless($stala)
                    <h3>Uz to</h3>
                    <div class="plocice-red">
                        @include('pregled._plocica', ['broj' => $stado['bez-stale'], 'natpis' => 'bez štale', 'link' => $lista('bez-stale'), 'ton' => 'zuta'])
                    </div>
                @endunless
            </section>
        </div>

        <div class="col">
            <section class="tema {{ $stado['nema-na-popisu'] ? 'tema-crvena' : ($stado['karenca'] ? 'tema-zuta' : '') }}">
                <h2><i class="bi bi-capsule me-2"></i>Zdravlje</h2>
                <a class="glavni" href="{{ $lista('karenca') }}"><b>{{ $stado['karenca'] }}</b><span>u karenci</span></a>
                <div class="podnatpis">danas</div>
                <h3>Od toga</h3>
                <div class="plocice-red">
                    @include('pregled._plocica', ['broj' => $stado['karenca-meso'], 'natpis' => 'za meso', 'link' => $lista('karenca-meso'), 'ton' => 'zuta'])
                    @include('pregled._plocica', ['broj' => $stado['karenca-mlijeko'], 'natpis' => 'za mlijeko', 'link' => $lista('karenca-mlijeko'), 'ton' => 'zuta'])
                </div>
                <h3>Uz to</h3>
                <div class="plocice-red">
                    @include('pregled._plocica', ['broj' => $stado['nema-na-popisu'], 'natpis' => 'na popisu nije u štali', 'link' => $lista('nema-na-popisu'), 'ton' => 'crvena'])
                </div>
            </section>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-6">
            <section class="panel mb-4">
                <div class="panel-naslov"><h2>Po štalama</h2></div>
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Štala</th>
                            <th scope="col" class="text-end">Živih</th>
                            <th scope="col" class="text-end">Rođeno</th>
                            <th scope="col" class="text-end">Uginulo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($poStalama as $r)
                            <tr>
                                <td class="fw-semibold">
                                    <a class="text-decoration-none" style="color: {{ $r->id ? '#2d6a4f' : '#7a5a00' }}"
                                       href="{{ $r->id ? route('pregled.index', ['stala' => $r->id] + $veza) : $lista('bez-stale') }}">{{ $r->naziv }}</a>
                                </td>
                                <td class="text-end">{{ number_format($r->zivih, 0, ',', '.') }}</td>
                                <td class="text-end {{ $r->rodjeno ? '' : 'text-muted' }}">{{ $r->rodjeno }}</td>
                                <td class="text-end {{ $r->uginulo ? 'text-danger fw-semibold' : 'text-muted' }}">{{ $r->uginulo }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Nema podataka.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="panel">
                <div class="panel-naslov">
                    <h2>Zadnja uginuća</h2>
                    <a href="{{ route('pregled.uginuca', $veza) }}">Sva ({{ $uginulo }}) →</a>
                </div>
                @forelse($uginuca as $o)
                    <div class="leglo d-flex justify-content-between gap-3">
                        <div>
                            <a href="{{ route('ovca.detalji', $o->cips) }}" class="fw-semibold text-decoration-none" style="color:#2d6a4f">{{ $o->jeJanje() ? 'Janje' : 'Ovca' }} {{ $o->interni_broj ?: $o->cips }}</a>
                            <div class="small text-muted">{{ collect([$o->starostTekst(), $o->smjestaj ?? 'bez štale', $o->izlazakUnio?->name])->filter()->implode(' · ') }}</div>
                        </div>
                        <div class="text-end">
                            <div>{{ $o->uzrok_uginuca_naziv ?? 'Uzrok nije upisan' }}</div>
                            <div class="small text-muted">{{ collect([$o->tezina_uginuca_tekst, $dan($o->datum_izlaska)])->filter()->implode(' · ') }}</div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">Nema uginuća u ovom periodu.</div>
                @endforelse
            </section>
        </div>

        <div class="col-xl-6">
            <section class="panel">
                <div class="panel-naslov">
                    <h2>Zadnja janjad po leglu</h2>
                    <a href="{{ route('pregled.janjad', $veza) }}">Sva janjad ({{ $rodjeno }}) →</a>
                </div>
                @forelse($legla as $leglo)
                    @php
                        $prvo = $leglo->first();
                        $kad  = $prvo->datum_rodjenja ?? $prvo->created_at;
                        $n    = $leglo->count();
                    @endphp
                    <div class="leglo">
                        <div class="d-flex justify-content-between gap-3">
                            <div><b>{{ $prvo->broj_majke ? 'Majka ' . $prvo->broj_majke : 'Majka nepoznata' }}</b> · {{ $n }} {{ $n === 1 ? 'janje' : 'janjadi' }}</div>
                            <div class="text-muted text-nowrap">{{ $kad ? $dan($kad) : '—' }}</div>
                        </div>
                        <div class="small text-muted mb-2">{{ collect([$leglo->pluck('smjestaj')->filter()->unique()->implode(', ') ?: 'bez štale', $prvo->unio?->name, $prvo->datum_rodjenja ? null : 'bez datuma rođenja'])->filter()->implode(' · ') }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($leglo as $o)
                                @php($boja = collect($boje)->first(fn ($hex, $naziv) => str_ends_with(mb_strtoupper((string) $o->interni_broj), $naziv)))
                                <a class="janje-cip" href="{{ route('ovca.detalji', $o->cips) }}">
                                    @if($boja)<span class="tacka" style="background: {{ $boja }}" aria-hidden="true"></span>@endif
                                    <span>{{ $o->interni_broj ?: $o->cips }}</span>
                                    <small>{{ collect([$o->spolRel?->naziv, $o->tezina_rodjenja_tekst])->filter()->implode(' · ') }}</small>
                                    @unless($o->jeUStadu())<span class="badge text-bg-secondary">{{ $o->oznaka_izlaska }}</span>@endunless
                                </a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">Nema nove janjadi u ovom periodu.</div>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection
