@extends('layouts.app')
@section('title', 'Lijekovi i karenca')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Lijekovi i karenca</h1>
            <div class="text-muted" style="max-width: 720px;">Karenca je broj dana nakon tretmana u kojem se meso ili mlijeko ne smije koristiti (piše na uputstvu lijeka). Bez nje aplikacija ne može upozoriti.</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" id="noviLijek" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#prozorLijek"
                    data-akcija="{{ route('admin.lijekovi.kreiraj') }}" data-naslov="Novi lijek"><i class="bi bi-plus-circle me-1"></i>Novi lijek</button>
            <a href="{{ route('admin.vakcinacije') }}" class="btn btn-outline-success"><i class="bi bi-calendar-check me-1"></i>Vakcinacijski kalendar</a>
        </div>
    </div>

    @if($errors->any() && !old('_dugme'))<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Prikaz">
        <a class="brza {{ $samoBezKarence ? '' : 'izabrana' }}" href="{{ route('admin.lijekovi') }}">Svi <b>{{ $ukupno }}</b></a>
        <a class="brza {{ $samoBezKarence ? 'izabrana' : '' }}" href="{{ route('admin.lijekovi', ['prikaz' => 'bez-karence']) }}">Karenca nije unesena <b>{{ $bezKarence }}</b></a>
    </div>

    <section class="panel">
        <table class="table table-hover mb-0 align-middle lista-ovaca">
            <thead>
                <tr>
                    <th scope="col">Lijek</th>
                    <th scope="col">Ponavlja se</th>
                    <th scope="col">Karenca meso</th>
                    <th scope="col">Karenca mlijeko</th>
                    <th scope="col">Tretmana</th>
                    <th scope="col"><span class="visually-hidden">Izmjena</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($lijekovi as $l)
                    <tr>
                        <td class="glavna"><b>{{ $l->naziv }}</b>@if($l->opis)<div class="small text-muted">{{ $l->opis }}</div>@endif</td>
                        <td data-naziv="Ponavlja se">{{ $l->interval_dana ? 'svakih ' . $l->interval_dana . ' d.' : '—' }}</td>
                        <td data-naziv="Meso">@if($l->karenca_meso_dana === null)<span class="oznaka oznaka-zuta">nije uneseno</span>@else{{ $l->karenca_meso_dana ? $l->karenca_meso_dana . ' d.' : 'nema' }}@endif</td>
                        <td data-naziv="Mlijeko">@if($l->karenca_mlijeko_dana === null)<span class="oznaka oznaka-zuta">nije uneseno</span>@else{{ $l->karenca_mlijeko_dana ? $l->karenca_mlijeko_dana . ' d.' : 'nema' }}@endif</td>
                        <td data-naziv="Tretmana">{{ $l->primjene_count }}</td>
                        <td class="text-end">
                            <button type="button" id="lijek{{ $l->id_lijek }}" class="btn btn-sm btn-outline-success" aria-label="Izmijeni {{ $l->naziv }}"
                                    data-bs-toggle="modal" data-bs-target="#prozorLijek" data-metoda="PUT"
                                    data-akcija="{{ route('admin.lijekovi.azuriraj', $l->id_lijek) }}" data-naslov="Izmjena: {{ $l->naziv }}"
                                    data-polja="{{ json_encode($l->only(['naziv', 'opis', 'interval_dana', 'karenca_meso_dana', 'karenca_mlijeko_dana'])) }}"><i class="bi bi-pencil"></i></button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ $samoBezKarence ? 'Svi lijekovi imaju unesenu karencu.' : 'Još nema upisanih lijekova.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>

<div class="modal fade prozor-forma" id="prozorLijek" tabindex="-1" aria-labelledby="prozorLijekNaslov" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                @csrf
                <input type="hidden" name="_method" value="POST">
                <input type="hidden" name="_dugme">
                <div class="modal-header">
                    <h5 class="modal-title" id="prozorLijekNaslov"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
                </div>
                <div class="modal-body">
                    <div class="prozor-greska alert alert-danger py-2 d-none" role="alert"></div>
                    <div class="mb-3" data-polje="naziv">
                        <label for="p-naziv" class="form-label">Naziv</label>
                        <input name="naziv" id="p-naziv" class="form-control" type="text" maxlength="255" required>
                    </div>
                    <div class="mb-3" data-polje="opis">
                        <label for="p-opis" class="form-label">Opis</label>
                        <input name="opis" id="p-opis" class="form-control" type="text" maxlength="255">
                    </div>
                    <div class="mb-3" data-polje="interval_dana">
                        <label for="p-interval_dana" class="form-label">Ponavlja se svakih (dana)</label>
                        <input name="interval_dana" id="p-interval_dana" class="form-control" type="number" min="1" max="3650" placeholder="npr. 180">
                    </div>
                    <div class="row g-2">
                    <div class="col-6" data-polje="karenca_meso_dana">
                        <label for="p-karenca_meso_dana" class="form-label">Karenca meso (dana)</label>
                        <input name="karenca_meso_dana" id="p-karenca_meso_dana" class="form-control" type="number" min="0">
                    </div>
                    <div class="col-6" data-polje="karenca_mlijeko_dana">
                        <label for="p-karenca_mlijeko_dana" class="form-label">Karenca mlijeko (dana)</label>
                        <input name="karenca_mlijeko_dana" id="p-karenca_mlijeko_dana" class="form-control" type="number" min="0">
                    </div>
                    </div>
                    <div class="form-text">Prazno znači da nije poznato, a 0 da karence nema.</div>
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
