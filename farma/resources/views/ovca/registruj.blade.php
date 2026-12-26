@extends('layouts.app')

@section('title', 'Registracija nove ovce')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 900px;">

    <a href="{{ route('ovca.pretraga') }}" class="small text-secondary text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Pretraga</a>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Nova ovca</h1>
            <div class="text-muted text-break">Broj <strong>{{ $cips }}</strong> još nije u sistemu. Obavezan je samo CIPS, ostalo možeš dopuniti kasnije.</div>
        </div>
        <a href="{{ route('ovca.janje.forma') }}" class="btn btn-outline-success">Janje bez broja</a>
    </div>

    <form method="POST" action="{{ route('ovca.registruj.snimi') }}" id="formaOvce">
        @csrf
        @include('ovca._forma', ['ovca' => null])

        <div class="d-flex gap-2 justify-content-end">
            <a href="{{ route('ovca.pretraga') }}" class="btn btn-outline-secondary">Odustani</a>
            <button type="submit" class="btn btn-success px-4">Registruj ovcu</button>
        </div>
    </form>
</div>
@endsection
