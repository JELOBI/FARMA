@extends('layouts.app')

@section('title', 'Izmjena ovce: ' . $ovca->cips)

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 900px;">

    <a href="{{ route('ovca.detalji', $ovca->cips) }}" class="small text-secondary text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Karton</a>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Izmjena podataka</h1>
            <div class="text-muted text-break">{{ $ovca->cips }}</div>
        </div>
    </div>

    <form method="POST" action="{{ route('ovca.izmijeni.snimi', $ovca->cips) }}" id="formaOvce">
        @csrf
        @method('PUT')
        @include('ovca._forma')

        <div class="d-flex gap-2 justify-content-end">
            <a href="{{ route('ovca.detalji', $ovca->cips) }}" class="btn btn-outline-secondary">Odustani</a>
            <button type="submit" class="btn btn-success px-4">Snimi izmjene</button>
        </div>
    </form>
</div>
@endsection
