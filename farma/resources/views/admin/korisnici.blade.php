@extends('layouts.app')
@section('title', 'Korisnici')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Korisnici</h1>
            <div class="text-muted">Ukupno: {{ $korisnici->count() }}</div>
        </div>
        <button type="button" id="noviKorisnik" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#prozorKorisnik"
                data-akcija="{{ route('admin.korisnici.kreiraj') }}" data-naslov="Novi korisnik" data-polja='{"role":"worker"}'><i class="bi bi-person-plus me-1"></i>Novi korisnik</button>
    </div>

    @if($errors->any() && !old('_dugme'))<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <section class="panel mb-4">
        <table class="table table-hover mb-0 align-middle lista-ovaca">
            <thead>
                <tr>
                    <th scope="col">Ime</th>
                    <th scope="col">Email</th>
                    <th scope="col">Uloga</th>
                    <th scope="col"><span class="visually-hidden">Izmjena</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach($korisnici as $k)
                    @php($ja = $k->is(auth()->user()))
                    <tr>
                        <td class="glavna"><b>{{ $k->name }}</b>@if($ja) <span class="small text-muted">(ti)</span>@endif</td>
                        <td class="text-break">{{ $k->email }}</td>
                        <td><span class="oznaka {{ $k->isAdmin() ? 'oznaka-zelena' : '' }}">{{ $k->uloga_naziv }}</span></td>
                        <td class="text-end">
                            <button type="button" id="korisnik{{ $k->id }}" class="btn btn-sm btn-outline-success" aria-label="Izmijeni {{ $k->name }}"
                                    data-bs-toggle="modal" data-bs-target="#prozorKorisnik" data-metoda="PUT"
                                    data-akcija="{{ route('admin.korisnici.azuriraj', $k->id) }}" data-naslov="{{ $k->name }}"
                                    data-bez="name email{{ $ja ? ' role' : '' }}" data-polja="{{ json_encode(['role' => $k->role]) }}"><i class="bi bi-pencil"></i></button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="panel">
        <div class="panel-naslov"><h2>Šta ko smije</h2></div>
        <div class="panel-tijelo">
            <dl class="row mb-0">
                @foreach(\App\Models\User::ULOGE as [$naziv, $opis])
                    <dt class="col-sm-3 col-lg-2">{{ $naziv }}</dt>
                    <dd class="col-sm-9 col-lg-10 {{ $loop->last ? 'mb-0' : '' }}">{{ $opis }}</dd>
                @endforeach
            </dl>
        </div>
    </section>
</div>

<div class="modal fade prozor-forma" id="prozorKorisnik" tabindex="-1" aria-labelledby="prozorKorisnikNaslov" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                @csrf
                <input type="hidden" name="_method" value="POST">
                <input type="hidden" name="_dugme">
                <div class="modal-header">
                    <h5 class="modal-title" id="prozorKorisnikNaslov"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
                </div>
                <div class="modal-body">
                    <div class="prozor-greska alert alert-danger py-2 d-none" role="alert"></div>
                    <div class="mb-3" data-polje="name">
                        <label for="p-name" class="form-label">Ime i prezime</label>
                        <input name="name" id="p-name" class="form-control" type="text" maxlength="255" required autocomplete="off">
                    </div>
                    <div class="mb-3" data-polje="email">
                        <label for="p-email" class="form-label">Email</label>
                        <input name="email" id="p-email" class="form-control" type="email" required autocomplete="off">
                    </div>
                    <div class="mb-3" data-polje="role">
                        <label for="p-role" class="form-label">Uloga</label>
                        <select name="role" id="p-role" class="form-select" required>
                            @foreach(\App\Models\User::ULOGE as $kljuc => [$naziv])<option value="{{ $kljuc }}">{{ $naziv }}</option>@endforeach
                        </select>
                    </div>
                    <div class="" data-polje="password">
                        <label for="p-password" class="form-label">Lozinka</label>
                        <input name="password" id="p-password" class="form-control" type="password" minlength="6" autocomplete="new-password">
                        <div class="form-text" data-samo="PUT">Ostavi prazno ako lozinka ostaje ista.</div>
                        <div class="form-text" data-samo="POST">Najmanje 6 znakova.</div>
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
