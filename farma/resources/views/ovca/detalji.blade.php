@extends('layouts.app')

@section('title', 'Ovca: ' . $ovca->cips)

@include('partials._stil-panel')
@push('styles')
<style>
    .brojka { background: #fff; border: 1px solid #d5dfd9; border-radius: 10px; padding: 8px 14px; min-width: 104px; }
    .brojka span { display: block; font-size: .82rem; color: #5b6660; }
    .brojka b { font-size: 1.15rem; white-space: nowrap; }
    .red { display: flex; justify-content: space-between; gap: 16px; padding: 10px 16px; border-bottom: 1px solid #e6ebe8; }
    .red:last-child { border-bottom: 0; }
    .red .desno { text-align: right; flex: none; max-width: 50%; }
    .podaci { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; margin: 0; }
    .podaci dt { font-size: .82rem; font-weight: 500; color: #5b6660; }
    .podaci dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
    .podaci .siroko { grid-column: 1 / -1; }
</style>
@endpush

@php
    $korisnik = auth()->user();
    $farmer   = $korisnik->isFarmer();
    $uredi    = $farmer && !$ovca->uginuce;
    $jeMusko  = $ovca->spol && $ovca->spol === \App\Support\Sifarnik::spolId('M');
    $zadnjeMj = $mjerenja->last();
    $tezina   = $zadnjeMj ? \App\Models\Ovca::kgTekst($zadnjeMj->tezina) : $ovca->tezina_rodjenja_tekst;
    $nazad    = $korisnik->isAdmin() ? route('admin.ovce') : ($farmer ? route('pregled.stado') : route('ovca.pretraga'));

    $osnovno = [
        'Spol'                => $ovca->spolRel?->naziv,
        'Datum rođenja'       => $ovca->datum_rodjenja?->format('d.m.Y'),
        'Težina pri rođenju'  => $ovca->tezina_rodjenja_tekst,
        'Vrsta'               => $ovca->vrstaRel?->naziv,
        'Klasifikacija'       => $ovca->klasifikacijaRel?->naziv,
        'Status'              => $ovca->statusRel?->naziv,
        'Grupa'               => $ovca->grupaRel?->naziv,
        'Porijeklo'           => $ovca->porijekloRel?->naziv,
        'Markica'             => $ovca->interni_broj,
        'Redni broj'          => $ovca->redni_broj,
    ];
    if (!$jeMusko) {
        $osnovno['Broj janjenja']   = $ovca->broj_janjenja;
        $osnovno['Zadnje janjenje'] = $ovca->datumi_janjenja?->format('d.m.Y');
    }
    [$upisano, $nijeUpisano] = collect($osnovno)->partition(fn ($v) => $v !== null && $v !== '');
@endphp

@section('content')
<div class="container mt-4 mb-5">

    {{-- Nazad i akcije --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <a href="{{ $nazad }}" class="text-secondary text-decoration-none"><i class="bi bi-arrow-left me-1"></i>{{ $farmer ? 'Ovce' : 'Pretraga' }}</a>
        <div class="d-flex flex-wrap gap-2">
            @if($uredi)
                <a href="{{ route('ovca.izmijeni.forma', $ovca->cips) }}" class="btn btn-outline-success"><i class="bi bi-pencil me-1"></i>Izmijeni</a>
            @endif
            <a href="{{ route('ovca.karton', $ovca->cips) }}" class="btn btn-outline-success" target="_blank"><i class="bi bi-file-pdf me-1"></i>PDF</a>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Više</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @if($farmer)
                        <li>
                            <a class="dropdown-item" href="{{ route('ovca.promijeni.cips.forma', $ovca->cips) }}">
                                <i class="bi bi-arrow-repeat me-2"></i>{{ $ovca->imaPrivremeniBroj() ? 'Zamijeni privremeni broj' : 'Promijeni broj (CIPS)' }}
                            </a>
                        </li>
                    @endif
                    <li>
                        <a class="dropdown-item" href="{{ route('rfid.povezi.forma', ['cips' => $ovca->cips]) }}">
                            <i class="bi bi-broadcast me-2"></i>{{ $ovca->RFID ? 'Zamijeni RFID markicu' : 'Poveži RFID markicu' }}
                        </a>
                    </li>
                    @if($farmer)
                        <li><hr class="dropdown-divider"></li>
                        @if(!$ovca->uginuce)
                            <li>
                                <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#modalIzlazak">
                                    <i class="bi bi-box-arrow-right me-2"></i>Izlazak iz stada (uginuće, prodaja…)
                                </button>
                            </li>
                        @else
                            <li>
                                <form method="POST" action="{{ route('ovca.vrati', $ovca->cips) }}"
                                      onsubmit="return confirm('Vratiti ovcu u stado (poništiti izlazak)?')">
                                    @csrf
                                    <button type="submit" class="dropdown-item"><i class="bi bi-arrow-return-left me-2"></i>Vrati u stado (greška)</button>
                                </form>
                            </li>
                        @endif
                    @endif
                </ul>
            </div>
        </div>
    </div>

    {{-- Zaglavlje --}}
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-1" style="overflow-wrap: anywhere;">{{ $ovca->cips }}</h1>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                @if($ovca->uginuce)
                    <span class="oznaka oznaka-crvena">{{ $ovca->razlog_izlaska_naziv }}</span>
                @else
                    <span class="oznaka oznaka-zelena">Živa</span>
                @endif
                @if($ovca->interni_broj)<span class="oznaka">Markica {{ $ovca->interni_broj }}</span>@endif
                @if($ovca->statusRel)<span class="oznaka">{{ $ovca->statusRel->naziv }}</span>@endif
                @if($ovca->imaPrivremeniBroj() && !$ovca->uginuce)<span class="oznaka oznaka-zuta">Čeka pravi broj</span>@endif
                @if(!$ovca->uginuce && !$ovca->stalaRel)<span class="oznaka oznaka-zuta">Bez štale</span>@endif
                @if($karence->isNotEmpty())<span class="oznaka oznaka-crvena">U karenci</span>@endif
                @unless($ovca->uginuce)
                    <span id="chekirajBadge" class="badge {{ $ovca->chekiraj === 1 ? 'bg-success' : ($ovca->chekiraj === 2 ? 'bg-danger' : 'd-none') }}">@if($ovca->chekiraj === 1)<i class="bi bi-check-lg me-1"></i>U štali @elseif($ovca->chekiraj === 2)<i class="bi bi-x-lg me-1"></i>Nije u štali @endif</span>
                @endunless
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <div class="brojka"><span>Starost</span><b>{{ $ovca->starostTekst() ?: '—' }}</b></div>
            <div class="brojka"><span>{{ $zadnjeMj || !$tezina ? 'Zadnja težina' : 'Težina pri rođenju' }}</span><b>{{ $tezina ?? '—' }}</b></div>
            <div class="brojka"><span>Potomaka</span><b>{{ $potomci->count() ?: '—' }}</b></div>
        </div>
    </div>

    @if($karence->isNotEmpty())
        <div class="alert alert-danger d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-octagon-fill fs-4"></i>
            <div>
                <strong>Ovca je u karenci</strong> — ne smije se klati/prodati za meso, odnosno mlijeko se ne smije koristiti:
                <ul class="mb-0 mt-1">
                    @foreach($karence as $k)
                        <li>{{ $k->vrsta === 'meso' ? 'Meso' : 'Mlijeko' }} do <strong>{{ $k->karenca_do->format('d.m.Y') }}</strong>
                            — {{ $k->lijek }} ({{ $k->datum->format('d.m.Y') }})</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if($ovca->uginuce)
        <div class="alert alert-secondary">
            <strong>Izašla iz stada:</strong>
            {{ collect([$ovca->razlog_izlaska_naziv, $ovca->datum_izlaska?->format('d.m.Y'), $ovca->uzrok_uginuca_naziv, $ovca->tezina_uginuca_tekst, $ovca->napomena_izlaska])->filter()->implode(' · ') }}
        </div>
    @endif

    <div class="row g-4">

        {{-- Lijevo: događaji --}}
        <div class="col-lg-8 d-flex flex-column gap-3">

            <section class="panel">
                <div class="panel-naslov">
                    <h2>Lijekovi <span class="text-muted fw-normal">({{ $lijekovi_primjena->count() }})</span></h2>
                    @if(!$ovca->uginuce)
                        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalLijek"><i class="bi bi-plus-lg me-1"></i>Daj lijek</button>
                    @endif
                </div>
                @forelse($lijekovi_primjena as $primjena)
                    <div class="red {{ $loop->index >= 5 ? 'visak d-none' : '' }}">
                        <div>
                            <b>{{ $primjena->lijek->naziv ?? '—' }}</b>
                            @if($primjena->napomena)<div class="small text-muted">{{ $primjena->napomena }}</div>@endif
                        </div>
                        <div class="desno">{{ $primjena->datum->format('d.m.Y') }}<div class="small text-muted">{{ $primjena->doza }}</div></div>
                    </div>
                @empty
                    <div class="panel-prazno">Nije dat nijedan lijek.</div>
                @endforelse
                @include('ovca._prikazi-sve', ['ukupno' => $lijekovi_primjena->count()])
            </section>

            @if(!$jeMusko || $janjenja->isNotEmpty())
            <section class="panel">
                <div class="panel-naslov">
                    <h2>Janjenja <span class="text-muted fw-normal">({{ $janjenja->count() }})</span></h2>
                    @if($uredi)
                        <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalJanjenje"><i class="bi bi-plus-lg me-1"></i>Dodaj</button>
                    @endif
                </div>
                @forelse($janjenja as $j)
                    <div class="red {{ $loop->index >= 5 ? 'visak d-none' : '' }}">
                        <div>
                            <b>{{ $j->broj_janjadi }} {{ $j->broj_janjadi === 1 ? 'janje' : 'janjadi' }}</b>
                            @if($j->broj_mrtvih > 0)<span class="oznaka oznaka-crvena ms-1">mrtvih {{ $j->broj_mrtvih }}</span>@endif
                            @if($j->napomena)<div class="small text-muted">{{ $j->napomena }}</div>@endif
                        </div>
                        <div class="desno">{{ $j->datum->format('d.m.Y') }}</div>
                    </div>
                @empty
                    <div class="panel-prazno">Nema evidentiranih janjenja.</div>
                @endforelse
                @include('ovca._prikazi-sve', ['ukupno' => $janjenja->count()])
            </section>
            @endif

            <section class="panel">
                <div class="panel-naslov">
                    <h2>Parenja <span class="text-muted fw-normal">({{ $parenja->count() }})</span></h2>
                    @if($uredi)
                        <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalParenje"><i class="bi bi-plus-lg me-1"></i>Dodaj</button>
                    @endif
                </div>
                @forelse($parenja as $par)
                    <div class="red {{ $loop->index >= 5 ? 'visak d-none' : '' }}">
                        <div>
                            <b>Parenje {{ $par->datum_parenja->format('d.m.Y') }}</b>
                            @if($par->datum_potvrde)
                                @php($mj = $par->mjesec_gravidnosti)
                                <div class="small text-muted">potvrđena {{ $par->datum_potvrde->format('d.m.Y') }}</div>
                                <span class="oznaka {{ $mj >= 3 ? 'oznaka-zelena' : '' }}">{{ $mj }}. mj. — {{ $mj >= 3 ? 'kvalitetna' : 'standardna' }} hrana</span>
                            @else
                                <div class="small text-muted">nije potvrđena</div>
                            @endif
                            @if($par->napomena)<div class="small text-muted">{{ $par->napomena }}</div>@endif
                        </div>
                        @if($uredi && !$par->datum_potvrde)
                            <div class="desno">
                                <button type="button" class="btn btn-sm btn-outline-success btn-potvrdi-naparenu"
                                        data-parenje-id="{{ $par->id }}"
                                        data-min-datum="{{ $par->datum_parenja->format('Y-m-d') }}"
                                        data-bs-toggle="modal" data-bs-target="#modalPotvrdiNaparenu">Potvrdi naparenu</button>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="panel-prazno">Nema evidentiranih parenja.</div>
                @endforelse
                @include('ovca._prikazi-sve', ['ukupno' => $parenja->count()])
            </section>

            <section class="panel">
                <div class="panel-naslov">
                    <h2>Težina <span class="text-muted fw-normal">({{ $mjerenja->count() }})</span></h2>
                    @if($uredi)
                        <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalTezina"><i class="bi bi-plus-lg me-1"></i>Dodaj mjerenje</button>
                    @endif
                </div>
                @if($mjerenja->count() > 1)
                    <div class="panel-tijelo"><canvas id="chartTezina" height="80" role="img" aria-label="Kretanje težine po datumu"></canvas></div>
                @endif
                @forelse($mjerenja->sortByDesc('datum')->values() as $m)
                    <div class="red {{ $loop->index >= 5 ? 'visak d-none' : '' }}">
                        <div><b>{{ \App\Models\Ovca::kgTekst($m->tezina) }}</b>@if($m->napomena)<div class="small text-muted">{{ $m->napomena }}</div>@endif</div>
                        <div class="desno">{{ $m->datum->format('d.m.Y') }}</div>
                    </div>
                @empty
                    <div class="panel-prazno">Nema mjerenja težine.</div>
                @endforelse
                @include('ovca._prikazi-sve', ['ukupno' => $mjerenja->count()])
            </section>

            <section class="panel">
                <div class="panel-naslov"><h2>Potomci <span class="text-muted fw-normal">({{ $potomci->count() }})</span></h2></div>
                @forelse($potomci as $p)
                    <div class="red {{ $loop->index >= 5 ? 'visak d-none' : '' }}">
                        <div>
                            <a href="{{ route('ovca.detalji', $p->cips) }}" class="veza-zelena">{{ $p->kratak_naziv }}</a>
                            <div class="small text-muted">{{ collect([$p->spolRel?->naziv, $p->tezina_rodjenja_tekst, $p->smjestaj])->filter()->implode(' · ') }}</div>
                        </div>
                        <div class="desno">
                            {{ $p->datum_rodjenja?->format('d.m.Y') ?? 'bez datuma' }}
                            @if($p->uginuce)<div><span class="oznaka oznaka-crvena">{{ $p->razlog_izlaska_naziv }}</span></div>@endif
                        </div>
                    </div>
                @empty
                    <div class="panel-prazno">Nema evidentiranih potomaka.</div>
                @endforelse
                @include('ovca._prikazi-sve', ['ukupno' => $potomci->count()])
            </section>
        </div>

        {{-- Desno: podaci o životinji --}}
        <div class="col-lg-4 d-flex flex-column gap-3">

            <section class="panel">
                <div class="panel-naslov">
                    <h2>Smještaj</h2>
                    @if($uredi)
                        <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalPremjesti">Premjesti</button>
                    @endif
                </div>
                <div class="panel-tijelo">
                    <dl class="podaci">
                        <div><dt>Štala</dt><dd>{{ $ovca->stalaRel->naziv ?? '—' }}</dd></div>
                        <div><dt>Tor</dt><dd>{{ $ovca->torRel->naziv ?? '—' }}</dd></div>
                    </dl>
                    @if($uredi)
                        <div class="small text-muted mt-3 mb-1">Popis</div>
                        <div class="btn-group btn-group-sm w-100" role="group" aria-label="Popis" id="btnGroupChekiraj">
                            <button type="button" class="btn btn-outline-success btn-chekiraj-detalji {{ $ovca->chekiraj === 1 ? 'active' : '' }}"
                                    data-cips="{{ $ovca->cips }}" data-status="1">U štali</button>
                            <button type="button" class="btn btn-outline-danger btn-chekiraj-detalji {{ $ovca->chekiraj === 2 ? 'active' : '' }}"
                                    data-cips="{{ $ovca->cips }}" data-status="2">Nema je</button>
                            <button type="button" class="btn btn-outline-secondary btn-chekiraj-detalji {{ !$ovca->chekiraj ? 'active' : '' }}"
                                    data-cips="{{ $ovca->cips }}" data-status="0">Nije provjerena</button>
                        </div>
                    @endif
                </div>
                @foreach($premjestanja as $pr)
                    <div class="red small {{ $loop->index >= 3 ? 'visak d-none' : '' }} {{ $loop->first ? 'border-top' : '' }}">
                        <div>
                            {{ collect([$pr->staraStala?->naziv, $pr->stariTor?->naziv])->filter()->implode(' / ') ?: '—' }}
                            → <b>{{ collect([$pr->novaStala?->naziv, $pr->noviTor?->naziv])->filter()->implode(' / ') ?: '—' }}</b>
                            @if($pr->napomena)<div class="text-muted">{{ $pr->napomena }}</div>@endif
                        </div>
                        <div class="desno text-muted">{{ $pr->datum->format('d.m.Y') }}</div>
                    </div>
                @endforeach
                @include('ovca._prikazi-sve', ['ukupno' => $premjestanja->count(), 'prvih' => 3])
            </section>

            <section class="panel">
                <div class="panel-naslov"><h2>Roditelji</h2></div>
                <div class="panel-tijelo">
                    <dl class="podaci">
                        @foreach(['Majka' => $ovca->broj_majke, 'Otac' => $ovca->broj_oca] as $ko => $brojRoditelja)
                            <div>
                                <dt>{{ $ko }}</dt>
                                <dd>
                                    @if($brojRoditelja && in_array($brojRoditelja, $roditelji))
                                        <a href="{{ route('ovca.detalji', $brojRoditelja) }}" class="veza-zelena">{{ $brojRoditelja }}</a>
                                    @elseif($brojRoditelja)
                                        {{ $brojRoditelja }}<div class="small fw-normal text-muted">nije u bazi</div>
                                    @else
                                        <span class="fw-normal text-muted">nepoznato</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>

            <section class="panel">
                <div class="panel-naslov"><h2>Osnovni podaci</h2></div>
                <div class="panel-tijelo">
                    <dl class="podaci">
                        @foreach($upisano as $naziv => $vrijednost)
                            <div><dt>{{ $naziv }}</dt><dd>{{ $vrijednost }}</dd></div>
                        @endforeach
                        <div class="siroko">
                            <dt>RFID</dt>
                            <dd>
                                @if($ovca->RFID)
                                    <span class="font-monospace">{{ $ovca->rfid_formatiran }}</span>
                                    @if($farmer)
                                        <form method="POST" action="{{ route('ovca.rfid.ukloni', $ovca->cips) }}" class="d-inline"
                                              onsubmit="return confirm('Ukloniti RFID markicu sa ove ovce?')">
                                            @csrf
                                            <button class="btn btn-link btn-sm text-danger p-0 ms-2">Ukloni</button>
                                        </form>
                                    @endif
                                @else
                                    <a href="{{ route('rfid.povezi.forma', ['cips' => $ovca->cips]) }}" class="veza-zelena"><i class="bi bi-broadcast me-1"></i>Poveži markicu</a>
                                @endif
                            </dd>
                        </div>
                        @if($ovca->zabiljeska)
                            <div class="siroko"><dt>Zabilješka</dt><dd class="fw-normal">{{ $ovca->zabiljeska }}</dd></div>
                        @endif
                    </dl>
                    @if($nijeUpisano->isNotEmpty())
                        <div class="small mt-3"><b>Nije uneseno:</b> <span class="text-muted">{{ $nijeUpisano->keys()->map(fn ($n) => mb_strtolower($n))->implode(', ') }}</span></div>
                    @endif
                    @if($ovca->updated_at)
                        <div class="small text-muted mt-2">Zadnja izmjena {{ $ovca->updated_at->format('d.m.Y H:i') }}</div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>

{{-- Modal: Izlazak iz stada --}}
@if(!$ovca->uginuce && auth()->user()->isFarmer())
<div class="modal fade" id="modalIzlazak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('ovca.izlazak', $ovca->cips) }}">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-box-arrow-right me-2"></i>Izlazak iz stada — {{ $ovca->cips }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Razlog <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach(\App\Models\Ovca::RAZLOZI_IZLASKA as $kljuc => $naziv)
                                <input type="radio" class="btn-check" name="razlog_izlaska" id="razlog_{{ $kljuc }}" value="{{ $kljuc }}"
                                       {{ old('razlog_izlaska', 'uginuce') === $kljuc ? 'checked' : '' }} required>
                                <label class="btn btn-outline-danger" for="razlog_{{ $kljuc }}">{{ $naziv }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Datum <span class="text-danger">*</span></label>
                        <input type="date" name="datum_izlaska" class="form-control" value="{{ old('datum_izlaska', now()->format('Y-m-d')) }}"
                               max="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Napomena</label>
                        <input type="text" name="napomena_izlaska" class="form-control" maxlength="255"
                               placeholder="npr. kupac, uzrok uginuća…" value="{{ old('napomena_izlaska') }}">
                    </div>
                    @if($karence->where('vrsta', 'meso')->isNotEmpty())
                        <div class="alert alert-danger small mb-0">
                            <i class="bi bi-exclamation-octagon me-1"></i>Pažnja: ovca je u karenci za meso
                            do {{ $karence->where('vrsta', 'meso')->max('karenca_do')->format('d.m.Y') }}.
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-check-circle me-1"></i>Evidentiraj izlazak</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal: Davanje lijeka --}}
@if(!$ovca->uginuce)
<div class="modal fade" id="modalLijek" tabindex="-1" aria-labelledby="modalLijekLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('ovca.daj.lijek', $ovca->cips) }}">
                @csrf
                <div class="modal-header" style="background: linear-gradient(135deg, #2d6a4f, #40916c); color: #fff;">
                    <h5 class="modal-title" id="modalLijekLabel">
                        <i class="bi bi-capsule me-2"></i>Evidentiranje lijeka
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Lijek <span class="text-danger">*</span></label>
                        <select name="id_lijek" class="form-select" required>
                            <option value="">— Odaberite lijek —</option>
                            @foreach($lijekovi as $lijek)
                                <option value="{{ $lijek->id_lijek }}">{{ $lijek->naziv }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Datum primjene <span class="text-danger">*</span></label>
                        <input type="date" name="datum" class="form-control"
                               value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Doza</label>
                        <input type="text" name="doza" class="form-control" placeholder="npr. 5ml">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Napomena</label>
                        <textarea name="napomena" class="form-control" rows="2"
                                  placeholder="Opcionalna napomena..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i>Evidentuj lijek
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal: Dodavanje mjerenja težine --}}
@if(!$ovca->uginuce && auth()->check() && auth()->user()->isFarmer())
<div class="modal fade" id="modalTezina" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('ovca.dodaj.tezinu', $ovca->cips) }}">
                @csrf
                <div class="modal-header" style="background: linear-gradient(135deg, #2d6a4f, #40916c); color:#fff;">
                    <h5 class="modal-title"><i class="bi bi-graph-up me-2"></i>Novo mjerenje težine</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Datum <span class="text-danger">*</span></label>
                        <input type="date" name="datum" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Težina (kg) <span class="text-danger">*</span></label>
                        <input type="number" name="tezina" class="form-control" step="0.1" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Napomena</label>
                        <input type="text" name="napomena" class="form-control" placeholder="Opcionalno...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i>Snimi</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: Evidencija janjenja --}}
<div class="modal fade" id="modalJanjenje" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('ovca.dodaj.janjenje', $ovca->cips) }}">
                @csrf
                <div class="modal-header" style="background: linear-gradient(135deg, #2d6a4f, #40916c); color:#fff;">
                    <h5 class="modal-title"><i class="bi bi-heart me-2"></i>Evidencija janjenja</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Datum janjenja <span class="text-danger">*</span></label>
                        <input type="date" name="datum" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label fw-semibold">Broj janjadi <span class="text-danger">*</span></label>
                            <input type="number" name="broj_janjadi" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col">
                            <label class="form-label fw-semibold">Broj mrtvorođenih</label>
                            <input type="number" name="broj_mrtvih" class="form-control" min="0" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Napomena</label>
                        <textarea name="napomena" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i>Snimi</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: Evidencija parenja --}}
@if(!$ovca->uginuce && auth()->check() && auth()->user()->isFarmer())
<div class="modal fade" id="modalParenje" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('ovca.dodaj.parenje', $ovca->cips) }}">
                @csrf
                <div class="modal-header" style="background: linear-gradient(135deg, #2d6a4f, #40916c); color:#fff;">
                    <h5 class="modal-title"><i class="bi bi-gender-female me-2"></i>Evidencija parenja</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Datum parenja <span class="text-danger">*</span></label>
                        <input type="date" name="datum_parenja" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Napomena</label>
                        <textarea name="napomena" class="form-control" rows="2" placeholder="Opcionalna napomena..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i>Snimi</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: Potvrda gravidnosti (naparena) --}}
<div class="modal fade" id="modalPotvrdiNaparenu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formPotvrdiNaparenu" method="POST" action="">
                @csrf
                <div class="modal-header" style="background: linear-gradient(135deg, #2d6a4f, #40916c); color:#fff;">
                    <h5 class="modal-title"><i class="bi bi-patch-check me-2"></i>Potvrda gravidnosti</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Datum pregleda / potvrde <span class="text-danger">*</span></label>
                        <input type="date" id="inputDatumPotvrde" name="datum_potvrde" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Napomena</label>
                        <textarea name="napomena" class="form-control" rows="2" placeholder="Opcionalna napomena..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-patch-check me-1"></i>Potvrdi naparenu</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal: Premještanje --}}
<div class="modal fade" id="modalPremjesti" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('ovca.premjesti', $ovca->cips) }}">
                @csrf
                <div class="modal-header" style="background: linear-gradient(135deg, #2d6a4f, #40916c); color:#fff;">
                    <h5 class="modal-title"><i class="bi bi-arrows-move me-2"></i>Premještanje ovce</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small border-0">
                        Trenutno: <strong>{{ $ovca->stalaRel->naziv ?? '—' }}</strong>
                        @if($ovca->torRel) / {{ $ovca->torRel->naziv }} @endif
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Datum premještanja <span class="text-danger">*</span></label>
                        <input type="date" name="datum" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nova štala</label>
                        <select name="nova_stala" id="pmStala" class="form-select">
                            <option value="">— Odaberite —</option>
                            @foreach($stale as $st)
                                <option value="{{ $st->id_stala }}">{{ $st->naziv }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Novi tor</label>
                        <select name="novi_tor" id="pmTor" class="form-select">
                            <option value="">— Odaberite —</option>
                            @foreach($torovi as $t)
                                <option value="{{ $t->id_tor }}" data-stala="{{ $t->id_stala }}">
                                    {{ $t->naziv }} ({{ $t->stala->naziv ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Napomena</label>
                        <input type="text" name="napomena" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i>Premjesti</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
@if($mjerenja->isNotEmpty())
(function () {
    const ctx = document.getElementById('chartTezina');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: {!! json_encode($mjerenja->map(fn($m) => $m->datum->format('d.m.Y'))) !!},
            datasets: [{
                label: 'Težina (kg)',
                data: {!! json_encode($mjerenja->pluck('tezina')) !!},
                borderColor: '#2d6a4f',
                backgroundColor: 'rgba(45,106,79,0.1)',
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#2d6a4f',
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: false } }
        }
    });
})();
@endif

// "Prikaži sve" u panelu
document.querySelectorAll('.prikazi-sve').forEach(btn => btn.addEventListener('click', () => {
    btn.closest('.panel').querySelectorAll('.visak').forEach(r => r.classList.remove('d-none'));
    btn.parentElement.remove();
}));

// Chekiraj dugmad na stranici detalja
(function () {
    document.querySelectorAll('.btn-chekiraj-detalji').forEach(btn => {
        btn.addEventListener('click', function () {
            const cips   = this.dataset.cips;
            const status = this.dataset.status;

            fetch(`{{ url('ovca') }}/${cips}/chekiraj`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ status }),
            })
            .then(r => r.json())
            .then(data => {
                if (!data.ok) return;
                const badge = document.getElementById('chekirajBadge');
                const group = document.getElementById('btnGroupChekiraj');

                // Reset active
                group.querySelectorAll('.btn-chekiraj-detalji').forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                // Badge
                if (data.chekiraj == 1) {
                    badge.className = 'badge ms-1 bg-success';
                    badge.innerHTML = '<i class="bi bi-check-lg me-1"></i>U štali';
                } else if (data.chekiraj == 2) {
                    badge.className = 'badge ms-1 bg-danger';
                    badge.innerHTML = '<i class="bi bi-x-lg me-1"></i>Nije u štali';
                } else {
                    badge.className = 'badge ms-1 d-none';
                    badge.innerHTML = '';
                }
            })
            .catch(() => alert('Greška pri ažuriranju statusa.'));
        });
    });
})();

// Filtriranje torova u modalu za premještanje
(function () {
    const stalaSelect = document.getElementById('pmStala');
    const torSelect   = document.getElementById('pmTor');
    if (!stalaSelect) return;
    stalaSelect.addEventListener('change', function () {
        const stalaId = this.value;
        torSelect.querySelectorAll('option').forEach(opt => {
            if (!opt.value) return;
            opt.hidden = stalaId ? opt.dataset.stala !== stalaId : false;
        });
        torSelect.value = '';
    });
})();

// Potvrdi naparenu modal — postavi action URL i min datum
(function () {
    document.querySelectorAll('.btn-potvrdi-naparenu').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const parenjeId = this.dataset.parenjeId;
            const minDatum  = this.dataset.minDatum;
            const form      = document.getElementById('formPotvrdiNaparenu');
            const input     = document.getElementById('inputDatumPotvrde');
            form.action = @json(url('/ovca/' . rawurlencode($ovca->cips) . '/parenje')) + '/' + parenjeId + '/potvrdi';
            input.min   = minDatum;
        });
    });
})();
</script>
@endpush

@endsection
