@extends('layouts.app')

@section('title', 'Izmjena ovce: ' . $ovca->cips)

@section('content')
<div class="container mt-4 mb-5">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ovca.pretraga') }}">Pretraga</a></li>
            <li class="breadcrumb-item">
                <a href="{{ route('ovca.detalji', $ovca->cips) }}">Ovca {{ $ovca->cips }}</a>
            </li>
            <li class="breadcrumb-item active">Izmjena podataka</li>
        </ol>
    </nav>

    <div class="card card-farma">
        <div class="card-header">
            <i class="bi bi-pencil me-2"></i>Izmjena podataka — CIPS: {{ $ovca->cips }}
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('ovca.izmijeni.snimi', $ovca->cips) }}">
                @csrf
                @method('PUT')

                @include('ovca._forma')

                <hr class="my-4">
                <div class="d-flex gap-2 justify-content-end">
                    <a href="{{ route('ovca.detalji', $ovca->cips) }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Odustani
                    </a>
                    <button type="submit" class="btn btn-warning px-4">
                        <i class="bi bi-floppy me-1"></i>Snimi izmjene
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
