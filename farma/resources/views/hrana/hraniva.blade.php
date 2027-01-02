@extends('layouts.app')
@section('title', 'Hraniva')

@include('partials._stil-panel')
@php use App\Support\Kolicina; @endphp

@section('content')
<div class="container mt-4 mb-5" style="max-width: 860px;">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <a href="{{ route('hrana.index') }}" class="small text-secondary text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Hrana</a>
            <h1 class="h2 fw-bold mb-0">Hraniva</h1>
            <div class="text-muted">Ako se mjeri balama ili kašikama, upiši prosječnu težinu jedne. Promjena težine važi samo za nove unose.</div>
        </div>
        <button type="button" id="novoHranivo" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#prozorHranivo"
                data-akcija="{{ route('hrana.hraniva.kreiraj') }}" data-naslov="Novo hranivo"><i class="bi bi-plus-circle me-1"></i>Novo hranivo</button>
    </div>

    @if($errors->any() && !old('_dugme'))<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="panel">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Naziv</th><th>Dodatna jedinica</th><th>Minimum</th><th>Status</th><th><span class="visually-hidden">Akcije</span></th></tr></thead>
                <tbody>
                    @foreach($hraniva as $h)
                        <tr>
                            <td class="fw-semibold">{{ $h->naziv }}</td>
                            <td>{{ $h->jedinica ? '1 ' . $h->jedinica . ' = ' . Kolicina::broj($h->jedinica_kg) . ' kg' : '—' }}</td>
                            <td>{{ $h->minimum_kg ? Kolicina::tekst($h->minimum_kg) : '—' }}</td>
                            <td><span class="oznaka {{ $h->aktivno ? 'oznaka-zelena' : '' }}">{{ $h->aktivno ? 'aktivno' : 'isključeno' }}</span></td>
                            <td class="text-end text-nowrap">
                                @unless($h->promjene_count)
                                    <form method="POST" action="{{ route('hrana.hraniva.obrisi', $h) }}" class="d-inline" data-naziv="{{ $h->naziv }}"
                                          onsubmit="return confirm('Obrisati ' + this.dataset.naziv + '?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" aria-label="Obriši {{ $h->naziv }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endunless
                                <button type="button" id="hranivo{{ $h->id }}" class="btn btn-sm btn-outline-success" aria-label="Izmijeni {{ $h->naziv }}"
                                        data-bs-toggle="modal" data-bs-target="#prozorHranivo" data-metoda="PUT"
                                        data-akcija="{{ route('hrana.hraniva.azuriraj', $h) }}" data-naslov="Izmjena: {{ $h->naziv }}"
                                        data-polja="{{ json_encode([
                                            'naziv' => $h->naziv, 'jedinica' => $h->jedinica, 'aktivno' => (int) $h->aktivno,
                                            'jedinica_kg' => $h->jedinica_kg ? Kolicina::zaPolje($h->jedinica_kg) : null,
                                            'minimum_kg'  => $h->minimum_kg ? Kolicina::zaPolje($h->minimum_kg) : null,
                                        ]) }}"><i class="bi bi-pencil"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade prozor-forma" id="prozorHranivo" tabindex="-1" aria-labelledby="prozorHranivoNaslov" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                @csrf
                <input type="hidden" name="_method" value="POST">
                <input type="hidden" name="_dugme">
                <div class="modal-header">
                    <h5 class="modal-title" id="prozorHranivoNaslov"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
                </div>
                <div class="modal-body">
                    <div class="prozor-greska alert alert-danger py-2 d-none" role="alert"></div>
                    <div class="mb-3" data-polje="naziv">
                        <label for="p-naziv" class="form-label">Naziv</label>
                        <input name="naziv" id="p-naziv" class="form-control" type="text" maxlength="100" required placeholder="npr. Koncentrat">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6" data-polje="jedinica">
                            <label for="p-jedinica" class="form-label">Dodatna jedinica</label>
                            <input name="jedinica" id="p-jedinica" class="form-control" type="text" maxlength="30" placeholder="npr. bala">
                        </div>
                        <div class="col-6" data-polje="jedinica_kg">
                            <label for="p-jedinica-kg" class="form-label">Jedna ima (kg)</label>
                            <input name="jedinica_kg" id="p-jedinica-kg" class="form-control" type="text" inputmode="decimal" placeholder="npr. 300">
                        </div>
                    </div>
                    <div class="mb-3" data-polje="minimum_kg">
                        <label for="p-minimum" class="form-label">Upozori kad ostane manje od (kg)</label>
                        <input name="minimum_kg" id="p-minimum" class="form-control" type="text" inputmode="decimal" placeholder="nije obavezno">
                    </div>
                    <div data-polje="aktivno">
                        <label for="p-aktivno" class="form-label">Status</label>
                        <select name="aktivno" id="p-aktivno" class="form-select">
                            <option value="1">Aktivno</option>
                            <option value="0">Isključeno (ne nudi se u unosu)</option>
                        </select>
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
