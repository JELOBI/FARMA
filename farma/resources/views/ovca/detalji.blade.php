@extends('layouts.app')

@section('title', 'Ovca: ' . $ovca->cips)

@section('content')
<div class="container mt-4 mb-5">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ovca.pretraga') }}">Pretraga</a></li>
            <li class="breadcrumb-item active">Ovca {{ $ovca->cips }}</li>
        </ol>
    </nav>

    {{-- Header ovce --}}
    <div class="card card-farma mb-4">
        <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
            {{-- Lijeva strana: CIPS + badge-ovi --}}
            <div class="d-flex align-items-center flex-wrap gap-1">
                <i class="bi bi-tag-fill me-1"></i>
                <strong>{{ $ovca->cips }}</strong>
                @if($ovca->uginuce)
                    <span class="badge badge-uginula"><i class="bi bi-x-circle me-1"></i>{{ $ovca->oznaka_izlaska }}</span>
                @else
                    <span class="badge badge-ziva"><i class="bi bi-check-circle me-1"></i>ŽIVA</span>
                @endif
                {{-- Chekiraj status badge --}}
                <span id="chekirajBadge" class="badge
                    @if($ovca->chekiraj == 1) bg-success
                    @elseif($ovca->chekiraj == 2) bg-danger
                    @else d-none
                    @endif">
                    @if($ovca->chekiraj == 1)<i class="bi bi-check-lg me-1"></i>U štali
                    @elseif($ovca->chekiraj == 2)<i class="bi bi-x-lg me-1"></i>Nije u štali
                    @endif
                </span>
            </div>

            {{-- Desna strana: akcijska dugmad --}}
            <div class="d-flex flex-wrap gap-1 align-items-center">
                @if(!$ovca->uginuce)
                    <a href="{{ route('ovca.izmijeni.forma', $ovca->cips) }}"
                       class="btn btn-sm btn-warning" title="Izmijeni podatke">
                        <i class="bi bi-pencil"></i>
                        <span class="d-none d-md-inline ms-1">Izmijeni</span>
                    </a>
                @endif

                {{-- Chekiraj / popis dugmad --}}
                @if(!$ovca->uginuce)
                <div class="btn-group btn-group-sm" role="group" id="btnGroupChekiraj">
                    <button type="button"
                            class="btn btn-outline-light btn-chekiraj-detalji {{ $ovca->chekiraj == 1 ? 'active' : '' }}"
                            data-cips="{{ $ovca->cips }}" data-status="1"
                            title="U štali — ovca je prebrojana">
                        <i class="bi bi-check-lg"></i>
                        <span class="d-none d-md-inline ms-1">U štali</span>
                    </button>
                    <button type="button"
                            class="btn btn-outline-light btn-chekiraj-detalji {{ $ovca->chekiraj == 2 ? 'active' : '' }}"
                            data-cips="{{ $ovca->cips }}" data-status="2"
                            title="Nije u štali">
                        <i class="bi bi-x-lg"></i>
                        <span class="d-none d-md-inline ms-1">Nema je</span>
                    </button>
                    <button type="button"
                            class="btn btn-outline-light btn-chekiraj-detalji {{ $ovca->chekiraj == 0 ? 'active' : '' }}"
                            data-cips="{{ $ovca->cips }}" data-status="0"
                            title="Poništi oznaku">
                        <i class="bi bi-dash"></i>
                    </button>
                </div>
                @endif

                <a href="{{ route('ovca.karton', $ovca->cips) }}"
                   class="btn btn-sm btn-outline-light" target="_blank" title="PDF Karton">
                    <i class="bi bi-file-pdf"></i>
                    <span class="d-none d-md-inline ms-1">PDF</span>
                </a>

                {{-- Dropdown za rijetke akcije --}}
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-light dropdown-toggle" type="button"
                            data-bs-toggle="dropdown" title="Više opcija (RFID, CIPS, izlazak iz stada)">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @if(str_starts_with($ovca->cips, 'JANJE-'))
                            <li>
                                <a class="dropdown-item" href="{{ route('ovca.promijeni.cips.forma', $ovca->cips) }}">
                                    <i class="bi bi-arrow-repeat me-2 text-primary"></i>Zamijeni privremeni CIPS
                                </a>
                            </li>
                        @else
                            <li>
                                <a class="dropdown-item" href="{{ route('ovca.promijeni.cips.forma', $ovca->cips) }}">
                                    <i class="bi bi-arrow-repeat me-2"></i>Promijeni CIPS
                                </a>
                            </li>
                        @endif
                        <li>
                            <a class="dropdown-item" href="{{ route('rfid.povezi.forma', ['cips' => $ovca->cips]) }}">
                                <i class="bi bi-broadcast me-2"></i>{{ $ovca->RFID ? 'Zamijeni RFID markicu' : 'Poveži RFID markicu' }}
                            </a>
                        </li>
                        @if(auth()->user()->isFarmer())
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
                                        <button type="submit" class="dropdown-item">
                                            <i class="bi bi-arrow-return-left me-2"></i>Vrati u stado (greška)
                                        </button>
                                    </form>
                                </li>
                            @endif
                        @endif
                    </ul>
                </div>
            </div>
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
            <i class="bi bi-box-arrow-right me-1"></i>
            <strong>Izašla iz stada:</strong> {{ $ovca->razlog_izlaska_naziv }}
            @if($ovca->datum_izlaska) — {{ $ovca->datum_izlaska->format('d.m.Y') }} @endif
            @if($ovca->tezina_uginuca_tekst) · {{ $ovca->tezina_uginuca_tekst }} @endif
            @if($ovca->napomena_izlaska) <span class="text-muted">({{ $ovca->napomena_izlaska }})</span> @endif
        </div>
    @endif

    <div class="row g-4">

        {{-- Osnovni podaci --}}
        <div class="col-lg-6">
            <div class="card card-farma h-100">
                <div class="card-header">
                    <i class="bi bi-info-circle me-2"></i>Osnovni podaci
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tbody>
                            <tr>
                                <th class="text-muted w-50">Redni broj</th>
                                <td>{{ $ovca->redni_broj ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Interni broj</th>
                                <td>{{ $ovca->interni_broj ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">RFID</th>
                                <td>
                                    @if($ovca->RFID)
                                        <span class="font-monospace">{{ $ovca->rfid_formatiran }}</span>
                                        @if(auth()->user()->isFarmer())
                                            <form method="POST" action="{{ route('ovca.rfid.ukloni', $ovca->cips) }}" class="d-inline"
                                                  onsubmit="return confirm('Ukloniti RFID markicu sa ove ovce?')">
                                                @csrf
                                                <button class="btn btn-link btn-sm text-danger p-0 ms-2" title="Ukloni markicu"><i class="bi bi-x-circle"></i></button>
                                            </form>
                                        @endif
                                    @else
                                        <a href="{{ route('rfid.povezi.forma', ['cips' => $ovca->cips]) }}" class="btn btn-sm btn-outline-success py-0">
                                            <i class="bi bi-broadcast me-1"></i>Poveži markicu
                                        </a>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted">Spol</th>
                                <td>{{ $ovca->spolRel->naziv ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Datum rođenja</th>
                                <td>{{ $ovca->datum_rodjenja ? $ovca->datum_rodjenja->format('d.m.Y') : '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Težina po rođenju</th>
                                <td>{{ $ovca->tezina_po_rodjenju ? $ovca->tezina_po_rodjenju . ' kg' : '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Broj oca</th>
                                <td>{{ $ovca->broj_oca ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Broj majke</th>
                                <td>{{ $ovca->broj_majke ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Broj janjenja</th>
                                <td>{{ $ovca->broj_janjenja ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Datum janjenja</th>
                                <td>{{ $ovca->datumi_janjenja ? $ovca->datumi_janjenja->format('d.m.Y') : '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Klasifikacija i smještaj --}}
        <div class="col-lg-6">
            <div class="card card-farma h-100">
                <div class="card-header">
                    <i class="bi bi-diagram-3 me-2"></i>Klasifikacija i smještaj
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tbody>
                            <tr>
                                <th class="text-muted w-50">Vrsta</th>
                                <td>{{ $ovca->vrstaRel->naziv ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Grupa</th>
                                <td>{{ $ovca->grupaRel->naziv ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Klasifikacija</th>
                                <td>{{ $ovca->klasifikacijaRel->naziv ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Status</th>
                                <td>
                                    @if($ovca->statusRel)
                                        <span class="badge bg-secondary">{{ $ovca->statusRel->naziv }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted">Porijeklo</th>
                                <td>{{ $ovca->porijekloRel->naziv ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Štala</th>
                                <td>{{ $ovca->stalaRel->naziv ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Tor</th>
                                <td>{{ $ovca->torRel->naziv ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Zabilješka</th>
                                <td>{{ $ovca->zabiljeska ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Zadnja izmjena</th>
                                <td>{{ $ovca->updated_at ? $ovca->updated_at->format('d.m.Y H:i') : '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Evidencija lijekova --}}
        <div class="col-12">
            <div class="card card-farma">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-capsule me-2"></i>Evidencija lijekova</span>
                    @if(!$ovca->uginuce)
                        <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modalLijek">
                            <i class="bi bi-plus-circle me-1"></i>Daj lijek
                        </button>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($lijekovi_primjena->isEmpty())
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-capsule" style="font-size: 2rem; opacity: 0.3;"></i>
                            <p class="mt-2 mb-0">Nema evidencije o primjeni lijekova.</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Datum</th>
                                        <th>Lijek</th>
                                        <th>Doza</th>
                                        <th>Napomena</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lijekovi_primjena as $primjena)
                                    <tr>
                                        <td>{{ $primjena->datum->format('d.m.Y') }}</td>
                                        <td><strong>{{ $primjena->lijek->naziv ?? '—' }}</strong></td>
                                        <td>{{ $primjena->doza ?? '—' }}</td>
                                        <td class="text-muted">{{ $primjena->napomena ?? '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Potomci --}}
        <div class="col-12">
            <div class="card card-farma">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-diagram-2 me-2"></i>Potomci</span>
                    <span class="badge bg-light text-dark">{{ $potomci->count() }}</span>
                </div>
                <div class="card-body p-0">
                    @if($potomci->isEmpty())
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-diagram-2" style="font-size: 2rem; opacity: 0.3;"></i>
                            <p class="mt-2 mb-0">Nema evidentiranih potomaka.</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>CIPS</th>
                                        <th>Spol</th>
                                        <th>Datum rođenja</th>
                                        <th>Težina po rođenju</th>
                                        <th>Štala</th>
                                        <th>Tor</th>
                                        <th>Veza</th>
                                        <th>Stanje</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($potomci as $p)
                                    <tr class="{{ $p->uginuce ? 'text-muted' : '' }}">
                                        <td>
                                            <a href="{{ route('ovca.detalji', $p->cips) }}"
                                               class="fw-bold text-decoration-none text-success">
                                                {{ $p->cips }}
                                            </a>
                                        </td>
                                        <td>{{ $p->spolRel->naziv ?? '—' }}</td>
                                        <td>{{ $p->datum_rodjenja ? $p->datum_rodjenja->format('d.m.Y') : '—' }}</td>
                                        <td>{{ $p->tezina_po_rodjenju ? $p->tezina_po_rodjenju . ' kg' : '—' }}</td>
                                        <td>{{ $p->stalaRel->naziv ?? '—' }}</td>
                                        <td>{{ $p->torRel->naziv ?? '—' }}</td>
                                        <td>
                                            @if($p->broj_majke === $ovca->cips)
                                                <span class="badge bg-info text-dark">
                                                    <i class="bi bi-gender-female me-1"></i>Majka
                                                </span>
                                            @else
                                                <span class="badge bg-secondary">
                                                    <i class="bi bi-gender-male me-1"></i>Otac
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($p->uginuce)
                                                <span class="badge badge-uginula">{{ $p->razlog_izlaska_naziv }}</span>
                                            @else
                                                <span class="badge badge-ziva">Živa</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('ovca.detalji', $p->cips) }}"
                                               class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Težinska evidencija --}}
        <div class="col-12">
            <div class="card card-farma">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-graph-up me-2"></i>Težinska evidencija</span>
                    @can('farmer')
                    @endcan
                    @if(!$ovca->uginuce && auth()->check() && auth()->user()->isFarmer())
                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modalTezina">
                        <i class="bi bi-plus-circle me-1"></i>Dodaj mjerenje
                    </button>
                    @endif
                </div>
                <div class="card-body">
                    @if($mjerenja->isEmpty())
                        <div class="text-center text-muted py-3">
                            <i class="bi bi-graph-up" style="font-size: 2rem; opacity:0.3;"></i>
                            <p class="mt-2 mb-0">Nema evidentiranih mjerenja težine.</p>
                        </div>
                    @else
                        <canvas id="chartTezina" height="80"></canvas>
                        <div class="table-responsive mt-3">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Datum</th><th>Težina (kg)</th><th>Napomena</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($mjerenja->sortByDesc('datum') as $m)
                                    <tr>
                                        <td>{{ $m->datum->format('d.m.Y') }}</td>
                                        <td><strong>{{ $m->tezina }} kg</strong></td>
                                        <td class="text-muted">{{ $m->napomena ?? '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Evidencija parenja --}}
        <div class="col-12">
            <div class="card card-farma">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-gender-female me-2"></i>Evidencija parenja</span>
                    @if(!$ovca->uginuce && auth()->check() && auth()->user()->isFarmer())
                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modalParenje">
                        <i class="bi bi-plus-circle me-1"></i>Evidentiraj parenje
                    </button>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($parenja->isEmpty())
                        <div class="text-center text-muted py-3">
                            <i class="bi bi-gender-female" style="font-size: 2rem; opacity:0.3;"></i>
                            <p class="mt-2 mb-0">Nema evidencije parenja.</p>
                        </div>
                    @else
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Datum parenja</th>
                                    <th>Datum potvrde</th>
                                    <th>Mjesec gravidnosti</th>
                                    <th>Napomena</th>
                                    @if(!$ovca->uginuce && auth()->check() && auth()->user()->isFarmer())
                                    <th></th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($parenja as $par)
                                <tr>
                                    <td>{{ $par->datum_parenja->format('d.m.Y') }}</td>
                                    <td>
                                        @if($par->datum_potvrde)
                                            <span class="text-success fw-semibold">
                                                <i class="bi bi-check-circle me-1"></i>{{ $par->datum_potvrde->format('d.m.Y') }}
                                            </span>
                                        @else
                                            <span class="text-muted fst-italic">Nije potvrđena</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($par->datum_potvrde)
                                            @php $mj = $par->mjesec_gravidnosti; @endphp
                                            @if($mj >= 3)
                                                <span class="badge bg-success">{{ $mj }}. mj. — kvalitetna hrana</span>
                                            @else
                                                <span class="badge bg-secondary">{{ $mj }}. mj. — standardna hrana</span>
                                            @endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-muted small">{{ $par->napomena ?? '—' }}</td>
                                    @if(!$ovca->uginuce && auth()->check() && auth()->user()->isFarmer())
                                    <td>
                                        @if(!$par->datum_potvrde)
                                            <button type="button"
                                                class="btn btn-sm btn-outline-success btn-potvrdi-naparenu"
                                                data-parenje-id="{{ $par->id }}"
                                                data-min-datum="{{ $par->datum_parenja->format('Y-m-d') }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalPotvrdiNaparenu">
                                                <i class="bi bi-patch-check me-1"></i>Potvrdi naparenu
                                            </button>
                                        @endif
                                    </td>
                                    @endif
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>

        {{-- Evidencija janjenja --}}
        <div class="col-md-6">
            <div class="card card-farma h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-heart me-2"></i>Evidencija janjenja</span>
                    @if(!$ovca->uginuce && auth()->check() && auth()->user()->isFarmer())
                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modalJanjenje">
                        <i class="bi bi-plus-circle me-1"></i>Dodaj
                    </button>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($janjenja->isEmpty())
                        <div class="text-center text-muted py-3">
                            <i class="bi bi-heart" style="font-size: 2rem; opacity:0.3;"></i>
                            <p class="mt-2 mb-0">Nema evidencije janjenja.</p>
                        </div>
                    @else
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Datum</th><th>Janjadi</th><th>Mrtvih</th><th>Napomena</th></tr>
                            </thead>
                            <tbody>
                                @foreach($janjenja as $j)
                                <tr>
                                    <td>{{ $j->datum->format('d.m.Y') }}</td>
                                    <td><span class="badge bg-success">{{ $j->broj_janjadi }}</span></td>
                                    <td>@if($j->broj_mrtvih > 0)<span class="badge bg-danger">{{ $j->broj_mrtvih }}</span>@else<span class="text-muted">0</span>@endif</td>
                                    <td class="text-muted small">{{ $j->napomena ?? '—' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>

        {{-- Historija premještanja --}}
        <div class="col-md-6">
            <div class="card card-farma h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-arrows-move me-2"></i>Historija premještanja</span>
                    @if(!$ovca->uginuce && auth()->check() && auth()->user()->isFarmer())
                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modalPremjesti">
                        <i class="bi bi-plus-circle me-1"></i>Premjesti
                    </button>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($premjestanja->isEmpty())
                        <div class="text-center text-muted py-3">
                            <i class="bi bi-arrows-move" style="font-size: 2rem; opacity:0.3;"></i>
                            <p class="mt-2 mb-0">Nema evidencije premještanja.</p>
                        </div>
                    @else
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Datum</th><th>Iz</th><th>U</th><th>Napomena</th></tr>
                            </thead>
                            <tbody>
                                @foreach($premjestanja as $pr)
                                <tr>
                                    <td>{{ $pr->datum->format('d.m.Y') }}</td>
                                    <td class="text-muted small">
                                        {{ $pr->staraStala->naziv ?? '—' }}
                                        @if($pr->stariTor) / {{ $pr->stariTor->naziv }} @endif
                                    </td>
                                    <td class="fw-semibold small">
                                        {{ $pr->novaStala->naziv ?? '—' }}
                                        @if($pr->noviTor) / {{ $pr->noviTor->naziv }} @endif
                                    </td>
                                    <td class="text-muted small">{{ $pr->napomena ?? '—' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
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
