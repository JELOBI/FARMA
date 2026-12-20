@extends('layouts.app')

@section('title', 'Registracija nove ovce')

@section('content')
<div class="container mt-4 mb-5">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ovca.pretraga') }}">Pretraga</a></li>
            <li class="breadcrumb-item active">Registracija nove ovce</li>
        </ol>
    </nav>

    <div class="alert alert-info border-0 d-flex align-items-start mb-4">
        <i class="bi bi-info-circle-fill me-3 fs-4 mt-1"></i>
        <div>
            Ovca sa CIPS brojem <strong>{{ $cips }}</strong> nije pronađena u sistemu.
            Popunite formu ispod da biste je registrovali.<br>
            <a href="{{ route('ovca.janje.forma') }}" class="btn btn-sm btn-warning mt-2">
                <i class="bi bi-plus-circle me-1"></i>Registruj janjetno (privremeni CIPS)
            </a>
        </div>
    </div>

    <div class="card card-farma">
        <div class="card-header">
            <i class="bi bi-plus-circle me-2"></i>Registracija nove ovce
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('ovca.registruj.snimi') }}">
                @csrf

                @include('ovca._forma', ['ovca' => null])

                <hr class="my-4">
                <div class="d-flex gap-2 justify-content-end">
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Odustani
                    </a>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="bi bi-check-circle me-1"></i>Registruj ovcu
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
