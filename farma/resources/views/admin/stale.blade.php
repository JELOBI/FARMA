@extends('layouts.app')
@section('title', 'Štale i torovi')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Štale i torovi</h1>
            <div class="text-muted">Obrisati se može samo štala ili tor u kojem nikad nije bilo ovaca. Ostali se mogu preimenovati.</div>
        </div>
        <button type="button" id="novaStala" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#prozorMjesto"
                data-akcija="{{ route('admin.stale.kreiraj') }}" data-naslov="Nova štala"><i class="bi bi-plus-circle me-1"></i>Nova štala</button>
    </div>

    @if($errors->any() && !old('_dugme'))<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
        @forelse($stale as $s)
            <div class="col">
                <section class="panel h-100 d-flex flex-column" id="stala-{{ $s->id_stala }}">
                    <div class="panel-naslov gap-2">
                        <div>
                            <h2>{{ $s->naziv }}</h2>
                            @if($s->opis)<div class="small text-muted">{{ $s->opis }}</div>@endif
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <a href="{{ route('admin.ovce', ['prikaz' => 'sve', 'stala' => $s->id_stala]) }}" class="me-1">Ovaca: {{ $s->u_stadu }}</a>
                            <button type="button" id="stala{{ $s->id_stala }}" class="btn btn-sm btn-outline-success" aria-label="Izmijeni štalu {{ $s->naziv }}"
                                    data-bs-toggle="modal" data-bs-target="#prozorMjesto" data-metoda="PUT"
                                    data-akcija="{{ route('admin.stale.azuriraj', $s->id_stala) }}" data-naslov="Izmjena štale: {{ $s->naziv }}"
                                    data-polja="{{ json_encode($s->only(['naziv', 'opis'])) }}"><i class="bi bi-pencil"></i></button>
                            @if(!$s->torovi->count() && !$s->sve_ovce)
                                <form method="POST" action="{{ route('admin.stale.obrisi', $s->id_stala) }}"
                                      data-naziv="{{ $s->naziv }}" onsubmit="return confirm('Obrisati štalu ' + this.dataset.naziv + '?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" aria-label="Obriši štalu {{ $s->naziv }}"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <table class="table table-hover align-middle mb-0">
                        <thead class="visually-hidden"><tr><th scope="col">Tor</th><th scope="col">Ovaca</th><th scope="col">Akcije</th></tr></thead>
                        <tbody>
                            @if($bezTora[$s->id_stala] ?? 0)
                                <tr>
                                    <td><span class="oznaka oznaka-zuta">bez tora</span></td>
                                    <td class="text-end"><a href="{{ route('admin.ovce', ['prikaz' => 'sve', 'stala' => $s->id_stala, 'tor' => 'bez']) }}" class="veza-zelena">{{ $bezTora[$s->id_stala] }}</a></td>
                                    <td></td>
                                </tr>
                            @endif
                            @forelse($s->torovi as $t)
                                <tr>
                                    <td>{{ $t->naziv }}@if($t->opis)<div class="small text-muted">{{ $t->opis }}</div>@endif</td>
                                    <td class="text-end">
                                        @if($t->u_stadu)<a href="{{ route('admin.ovce', ['prikaz' => 'sve', 'stala' => $s->id_stala, 'tor' => $t->id_tor]) }}" class="veza-zelena">{{ $t->u_stadu }}</a>@else<span class="text-muted">0</span>@endif
                                    </td>
                                    <td class="text-end text-nowrap" style="width: 1%;">
                                        @if(!$t->sve_ovce)
                                            <form method="POST" action="{{ route('admin.torovi.obrisi', $t->id_tor) }}" class="d-inline"
                                                  data-naziv="{{ $t->naziv }} ({{ $s->naziv }})" onsubmit="return confirm('Obrisati ' + this.dataset.naziv + '?');">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" aria-label="Obriši {{ $t->naziv }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                        <button type="button" id="tor{{ $t->id_tor }}" class="btn btn-sm btn-outline-success" aria-label="Izmijeni {{ $t->naziv }}"
                                                data-bs-toggle="modal" data-bs-target="#prozorMjesto" data-metoda="PUT"
                                                data-akcija="{{ route('admin.torovi.azuriraj', $t->id_tor) }}" data-naslov="Izmjena tora: {{ $t->naziv }} ({{ $s->naziv }})"
                                                data-polja="{{ json_encode($t->only(['naziv', 'opis'])) }}"><i class="bi bi-pencil"></i></button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">Nema torova.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <form method="POST" action="{{ route('admin.torovi.kreiraj', $s->id_stala) }}" class="d-flex gap-2 panel-tijelo border-top mt-auto">
                        @csrf
                        <label for="noviTor{{ $s->id_stala }}" class="visually-hidden">Novi tor u {{ $s->naziv }}</label>
                        <input type="text" name="naziv" id="noviTor{{ $s->id_stala }}" class="form-control form-control-sm"
                               required maxlength="255" placeholder="Novi tor, npr. TOR {{ $s->torovi->count() + 1 }}">
                        <button class="btn btn-sm btn-success text-nowrap">Dodaj tor</button>
                    </form>
                </section>
            </div>
        @empty
            <div class="col"><div class="panel panel-prazno">Još nema štala. Dodaj prvu dugmetom <b>Nova štala</b>.</div></div>
        @endforelse
    </div>
</div>

<div class="modal fade prozor-forma" id="prozorMjesto" tabindex="-1" aria-labelledby="prozorMjestoNaslov" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                @csrf
                <input type="hidden" name="_method" value="POST">
                <input type="hidden" name="_dugme">
                <div class="modal-header">
                    <h5 class="modal-title" id="prozorMjestoNaslov"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
                </div>
                <div class="modal-body">
                    <div class="prozor-greska alert alert-danger py-2 d-none" role="alert"></div>
                    <div class="mb-3" data-polje="naziv">
                        <label for="p-naziv" class="form-label">Naziv</label>
                        <input name="naziv" id="p-naziv" class="form-control" type="text" maxlength="255" required>
                    </div>
                    <div class="" data-polje="opis">
                        <label for="p-opis" class="form-label">Opis</label>
                        <input name="opis" id="p-opis" class="form-control" type="text" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success">Sačuvaj</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('partials._prozor-forma')
@endpush
