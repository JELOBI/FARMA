@extends('layouts.app')

@section('title', 'Pregled')

@include('partials._stil-panel')

@php
    $dan   = fn ($d) => $d->isToday() ? 'danas' : ($d->isYesterday() ? 'jučer' : $d->format('d.m.'));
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

    @if($maloHrane->isNotEmpty())
        <a href="{{ route('hrana.index') }}" class="alert alert-warning d-block text-decoration-none py-2 no-print">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><b>Malo hrane:</b>
            {{ $maloHrane->map(fn ($h) => $h->naziv . ' ' . \App\Support\Kolicina::tekst($h->stanje))->implode(', ') }}
        </a>
    @endif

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
                        @include('pregled._plocica', ['broj' => $bezSpola, 'natpis' => 'bez upisanog spola', 'link' => route('pregled.janjad', $veza + ['spol' => 'bez']), 'ton' => 'zuta'])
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
                            <div class="small text-muted">{{ collect([$o->starostTekst(), $o->smjestaj_prikaz, $o->izlazakUnio?->name])->filter()->implode(' · ') }}</div>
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
                        <div class="small text-muted mb-2">{{ collect([$leglo->pluck('smjestaj_prikaz')->unique()->implode(', '), $prvo->unio?->name, $prvo->datum_rodjenja ? null : 'bez datuma rođenja'])->filter()->implode(' · ') }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($leglo as $o)
                                <a class="janje-cip" href="{{ route('ovca.detalji', $o->cips) }}">
                                    @include('pregled._markica-boja', ['markica' => $o->interni_broj])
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
