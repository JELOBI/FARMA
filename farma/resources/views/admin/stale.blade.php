@extends('layouts.app')
@section('title', 'Štale i torovi')

@section('content')
<div class="container mt-4 mb-5">
    <h2 class="mb-2"><i class="bi bi-house-door me-2 text-success"></i>Štale i torovi</h2>
    <p class="text-muted mb-4">
        Dodajte, preimenujte ili obrišite štale i torove. Torovi se nude radnicima pri unosu janjeta,
        premještanju i izmjeni ovce. Brisanje je moguće samo ako u štali/toru nema ovaca ni historije premještanja.
    </p>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="card card-farma">
                <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Nova štala</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.stale.kreiraj') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="novaStalaNaziv" class="form-label fw-semibold">Naziv <span class="text-danger">*</span></label>
                            <input type="text" name="naziv" id="novaStalaNaziv" class="form-control" required maxlength="255" placeholder="npr. Štala 9">
                        </div>
                        <div class="mb-3">
                            <label for="novaStalaOpis" class="form-label fw-semibold">Opis</label>
                            <input type="text" name="opis" id="novaStalaOpis" class="form-control" maxlength="255">
                        </div>
                        <button type="submit" class="btn btn-success w-100"><i class="bi bi-plus-circle me-1"></i>Dodaj štalu</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="row g-4 row-cols-1 row-cols-xl-2">
                @forelse($stale as $s)
                    <div class="col">
                        <div class="card card-farma h-100" id="stala-{{ $s->id_stala }}">
                            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                                <span>
                                    <i class="bi bi-house me-2"></i>{{ $s->naziv }}
                                    <span class="badge bg-light text-dark ms-1" title="Ovaca u stadu">{{ $s->u_stadu }} ovaca</span>
                                </span>
                                <span class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-light" aria-label="Izmijeni štalu {{ $s->naziv }}"
                                            data-bs-toggle="modal" data-bs-target="#modalStala"
                                            data-akcija="{{ route('admin.stale.azuriraj', $s->id_stala) }}"
                                            data-naziv="{{ $s->naziv }}" data-opis="{{ $s->opis }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    @if(!$s->torovi->count() && !$s->sve_ovce)
                                        <form method="POST" action="{{ route('admin.stale.obrisi', $s->id_stala) }}"
                                              data-naziv="{{ $s->naziv }}" onsubmit="return confirm('Obrisati štalu ' + this.dataset.naziv + '?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-light" aria-label="Obriši štalu {{ $s->naziv }}"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </span>
                            </div>
                            <div class="card-body p-0">
                                @if($s->opis)<div class="small text-muted px-3 pt-2">{{ $s->opis }}</div>@endif
                                @if($bezTora[$s->id_stala] ?? 0)
                                    <div class="alert alert-warning small m-2 py-1 px-2">
                                        {{ $bezTora[$s->id_stala] }} ovaca u ovoj štali nema tor (ili im je tor iz druge štale).
                                        <a href="{{ route('admin.ovce', ['stala' => $s->id_stala]) }}">Pogledaj ovce</a>
                                    </div>
                                @endif
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th scope="col">Tor</th>
                                            <th scope="col" class="text-end">Ovaca</th>
                                            <th scope="col" class="text-end"><span class="visually-hidden">Akcije</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($s->torovi as $t)
                                            <tr>
                                                <td>
                                                    <span class="fw-semibold">{{ $t->naziv }}</span>
                                                    @if($t->opis)<div class="small text-muted">{{ $t->opis }}</div>@endif
                                                </td>
                                                <td class="text-end">
                                                    @if($t->u_stadu)
                                                        <a href="{{ route('admin.ovce', ['stala' => $s->id_stala, 'tor' => $t->id_tor]) }}" class="text-decoration-none">{{ $t->u_stadu }}</a>
                                                    @else
                                                        <span class="text-muted">0</span>
                                                    @endif
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <button type="button" class="btn btn-sm btn-outline-success" aria-label="Izmijeni {{ $t->naziv }}"
                                                            data-bs-toggle="modal" data-bs-target="#modalTor"
                                                            data-akcija="{{ route('admin.torovi.azuriraj', $t->id_tor) }}"
                                                            data-naziv="{{ $t->naziv }}" data-opis="{{ $t->opis }}" data-stala="{{ $s->naziv }}">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    @if(!$t->sve_ovce)
                                                        <form method="POST" action="{{ route('admin.torovi.obrisi', $t->id_tor) }}" class="d-inline"
                                                              data-naziv="{{ $t->naziv }} ({{ $s->naziv }})" onsubmit="return confirm('Obrisati ' + this.dataset.naziv + '?');">
                                                            @csrf @method('DELETE')
                                                            <button class="btn btn-sm btn-outline-danger" aria-label="Obriši {{ $t->naziv }}"><i class="bi bi-trash"></i></button>
                                                        </form>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="text-center text-muted py-3">Nema torova.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="card-footer bg-white">
                                <form method="POST" action="{{ route('admin.torovi.kreiraj', $s->id_stala) }}" class="d-flex gap-2">
                                    @csrf
                                    <label for="noviTor{{ $s->id_stala }}" class="visually-hidden">Novi tor u {{ $s->naziv }}</label>
                                    <input type="text" name="naziv" id="noviTor{{ $s->id_stala }}" class="form-control form-control-sm"
                                           required maxlength="255" placeholder="Novi tor, npr. TOR {{ $s->torovi->count() + 1 }}">
                                    <button class="btn btn-sm btn-success text-nowrap"><i class="bi bi-plus-lg me-1"></i>Dodaj tor</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col"><div class="alert alert-secondary">Nema štala. Dodajte prvu štalu lijevo.</div></div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Zajednički prozori za izmjenu (popunjavaju se iz dugmeta) --}}
<div class="modal fade" id="modalStala" tabindex="-1" aria-labelledby="modalStalaNaslov" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="modalStalaNaslov">Izmjena štale</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="stalaNaziv" class="form-label fw-semibold">Naziv</label>
                        <input type="text" name="naziv" id="stalaNaziv" class="form-control" required maxlength="255">
                    </div>
                    <div>
                        <label for="stalaOpis" class="form-label fw-semibold">Opis</label>
                        <input type="text" name="opis" id="stalaOpis" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success">Sačuvaj</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTor" tabindex="-1" aria-labelledby="modalTorNaslov" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTorNaslov">Izmjena tora</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="torNaziv" class="form-label fw-semibold">Naziv</label>
                        <input type="text" name="naziv" id="torNaziv" class="form-control" required maxlength="255">
                    </div>
                    <div>
                        <label for="torOpis" class="form-label fw-semibold">Opis</label>
                        <input type="text" name="opis" id="torOpis" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success">Sačuvaj</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
['modalStala', 'modalTor'].forEach(id => {
    const modal = document.getElementById(id);
    modal.addEventListener('show.bs.modal', e => {
        const b = e.relatedTarget;
        const forma = modal.querySelector('form');
        forma.action = b.dataset.akcija;
        forma.querySelector('[name=naziv]').value = b.dataset.naziv || '';
        forma.querySelector('[name=opis]').value = b.dataset.opis || '';
        if (id === 'modalTor') modal.querySelector('.modal-title').textContent = 'Izmjena tora (' + b.dataset.stala + ')';
    });
    modal.addEventListener('shown.bs.modal', () => modal.querySelector('[name=naziv]').select());
});
</script>
@endpush
