@extends('layouts.app')

@section('title', 'Pretraga ovce')

@section('content')

<div class="search-hero text-center">
    <div class="container">
        <i class="bi bi-search" style="font-size: 3rem; opacity: 0.8;"></i>
        <h1 class="mt-2 mb-1">Pretraga ovce</h1>
        <p class="lead mb-4 opacity-75">Skenirajte RFID markicu, unesite CIPS, interni broj ili zadnjih 5 cifara CIPS-a</p>

        <div class="search-box">
            <form method="POST" action="{{ route('ovca.pretrazi') }}">
                @csrf
                <div class="input-group input-group-lg shadow">
                    <input
                        type="text"
                        name="cips"
                        class="form-control @error('cips') is-invalid @enderror"
                        placeholder="RFID, CIPS ili zadnjih 5 cifara..."
                        value="{{ old('cips') }}"
                        autofocus
                        autocomplete="off"
                    >
                    <button type="button" class="btn btn-light" title="Skeniraj barkod kamerom"
                            data-barkod=".search-box input[name=cips]" data-barkod-posalji>
                        <i class="bi bi-camera"></i><span class="d-none d-sm-inline ms-1">Barkod</span>
                    </button>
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
                        <h6 class="mt-2 mb-1">Skenirajte ili pretražite</h6>
                        <small class="text-muted">RFID čitač, CIPS, interni broj ili zadnjih 5 cifara CIPS-a</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-farma p-3">
                        <a href="{{ route('skeniranje.index') }}" class="stretched-link"></a>
                        <i class="bi bi-upc-scan text-primary" style="font-size: 2rem;"></i>
                        <h6 class="mt-2 mb-1">Režim štale</h6>
                        <small class="text-muted">Popis, lijekovi, premještanje i vaganje skeniranjem ovce za ovcom</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-farma p-3">
                        @if(auth()->user()->isFarmer())
                        <a href="{{ route('izvjestaji.index') }}" class="stretched-link"></a>
                        @endif
                        <i class="bi bi-file-earmark-bar-graph text-warning" style="font-size: 2rem;"></i>
                        <h6 class="mt-2 mb-1">Izvještaji</h6>
                        <small class="text-muted">Stanje stada, janjenja, karenca, registar za veterinara</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
