@extends('layouts.app')

@section('title', 'Registracija janjeta')

@section('content')
<div class="container mt-4 mb-5">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ovca.pretraga') }}">Pretraga</a></li>
            <li class="breadcrumb-item active">Registracija janjeta</li>
        </ol>
    </nav>

    <div class="alert alert-warning border-0 d-flex align-items-center mb-4">
        <i class="bi bi-exclamation-triangle-fill me-3 fs-4"></i>
        <div>
            <strong>Registracija novog janjeta</strong><br>
            Janje još nema zvanični CIPS. Kliknite <strong>"Privremeni CIPS"</strong> da dobijete
            automatski generisan privremeni broj (format <code>JANJE-YYYYMMDD-XXX</code>).
            Kada stigne zvanični CIPS, možete ga promijeniti na stranici detalja ovce.
        </div>
    </div>

    <div class="card card-farma">
        <div class="card-header">
            <i class="bi bi-plus-circle me-2"></i>Registracija novog janjeta
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('ovca.registruj.snimi') }}">
                @csrf

                @include('ovca._forma', ['ovca' => null, 'cips' => old('cips', ''), 'janje' => true])

                <hr class="my-4">
                <div class="d-flex gap-2 justify-content-end">
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Odustani
                    </a>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="bi bi-check-circle me-1"></i>Registruj janje
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
