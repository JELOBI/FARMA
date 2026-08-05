@extends('layouts.app')

@section('title', 'Pretraga ovce po CIPS-u')

@section('content')

<div class="search-hero text-center">
    <div class="container">
        <i class="bi bi-search" style="font-size: 3rem; opacity: 0.8;"></i>
        <h1 class="mt-2 mb-1">Pretraga ovce</h1>
        <p class="lead mb-4 opacity-75">Unesite CIPS broj ovce da biste pronašli ili registrovali novu ovcu</p>

        <div class="search-box">
            <form method="POST" action="{{ route('ovca.pretrazi') }}">
                @csrf
                <div class="input-group input-group-lg shadow">
                    <input
                        type="text"
                        name="cips"
                        class="form-control @error('cips') is-invalid @enderror"
                        placeholder="Unesite CIPS broj..."
                        value="{{ old('cips') }}"
                        autofocus
                        autocomplete="off"
                    >
                    <button type="submit" class="btn btn-warning fw-bold">
                        <i class="bi bi-search me-1"></i>Pretraži
                    </button>
                </div>
                @error('cips')
                    <div class="text-warning mt-2 small">
                        <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                    </div>
                @enderror
            </form>
        </div>
    </div>
</div>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="row g-3 text-center">
                <div class="col-md-4">
                    <div class="card card-farma p-3">
                        <i class="bi bi-search text-success" style="font-size: 2rem;"></i>
                        <h6 class="mt-2 mb-1">Pretražite ovcu</h6>
                        <small class="text-muted">Unesite CIPS broj i pronađite ovcu u sistemu</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-farma p-3">
                        <i class="bi bi-clipboard2-pulse text-primary" style="font-size: 2rem;"></i>
                        <h6 class="mt-2 mb-1">Evidentirajte lijekove</h6>
                        <small class="text-muted">Vodite evidenciju primjene lijekova za svaku ovcu</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-farma p-3">
                        <i class="bi bi-bar-chart-line text-warning" style="font-size: 2rem;"></i>
                        <h6 class="mt-2 mb-1">Admin pregled</h6>
                        <small class="text-muted">Pregledajte statistike i upravljajte cijelim stadom</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
