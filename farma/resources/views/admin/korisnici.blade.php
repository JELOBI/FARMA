@extends('layouts.app')
@section('title', 'Upravljanje korisnicima')
@section('content')
<div class="container mt-4 mb-5">
    <h2 class="mb-4"><i class="bi bi-people me-2 text-success"></i>Korisnici sistema</h2>

    <div class="row g-4">
        {{-- Forma za novog korisnika --}}
        <div class="col-md-4">
            <div class="card card-farma">
                <div class="card-header"><i class="bi bi-person-plus me-2"></i>Novi korisnik</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.korisnici.kreiraj') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ime i prezime</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Lozinka</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Uloga</label>
                            <select name="role" class="form-select" required>
                                <option value="worker" {{ old('role') == 'worker' ? 'selected' : '' }}>
                                    Radnik — pretraga + dodavanje lijekova
                                </option>
                                <option value="farmer" {{ old('role') == 'farmer' ? 'selected' : '' }}>
                                    Farmer — puni pristup ovcama
                                </option>
                                <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>
                                    Administrator — sve + korisnici
                                </option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-person-plus me-1"></i>Kreiraj korisnika
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Lista korisnika --}}
        <div class="col-md-8">
            <div class="card card-farma">
                <div class="card-header">
                    <i class="bi bi-list-ul me-2"></i>Svi korisnici
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-dark">
                            <tr><th>Ime</th><th>Email</th><th>Uloga</th><th>Izmijeni</th></tr>
                        </thead>
                        <tbody>
                            @foreach($korisnici as $k)
                            <tr>
                                <td>{{ $k->name }}</td>
                                <td class="text-muted small">{{ $k->email }}</td>
                                <td>
                                    @php $badgeClass = match($k->role) { 'admin' => 'bg-danger', 'farmer' => 'bg-warning text-dark', default => 'bg-secondary' }; @endphp
                                    <span class="badge {{ $badgeClass }}">{{ ucfirst($k->role) }}</span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEdit{{ $k->id }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </td>
                            </tr>
                            {{-- Modal za izmjenu --}}
                            <div class="modal fade" id="modalEdit{{ $k->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content">
                                        <form method="POST" action="{{ route('admin.korisnici.azuriraj', $k->id) }}">
                                            @csrf @method('PUT')
                                            <div class="modal-header">
                                                <h6 class="modal-title">{{ $k->name }}</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Uloga</label>
                                                    <select name="role" class="form-select">
                                                        <option value="worker"  {{ $k->role == 'worker'  ? 'selected' : '' }}>Radnik</option>
                                                        <option value="farmer"  {{ $k->role == 'farmer'  ? 'selected' : '' }}>Farmer</option>
                                                        <option value="admin"   {{ $k->role == 'admin'   ? 'selected' : '' }}>Administrator</option>
                                                    </select>
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label fw-semibold">Nova lozinka <small class="text-muted">(opcionalno)</small></label>
                                                    <input type="password" name="password" class="form-control" placeholder="Ostavi prazno da zadržiš staru">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Odustani</button>
                                                <button type="submit" class="btn btn-sm btn-success">Snimi</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Opis uloga --}}
            <div class="card card-farma mt-3">
                <div class="card-header"><i class="bi bi-info-circle me-2"></i>Opis uloga</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr>
                            <td><span class="badge bg-secondary">Radnik</span></td>
                            <td>Pretraga ovaca, pregled detalja, evidencija lijekova, registracija janjeta</td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-warning text-dark">Farmer</span></td>
                            <td>Sve kao radnik + izmjena podataka, premještanje, evidencija janjenja, težine, PDF</td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-danger">Administrator</span></td>
                            <td>Sve kao farmer + lista Ovce s izmjenama, reset popisa, vakcinacijski kalendar, upravljanje korisnicima</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
