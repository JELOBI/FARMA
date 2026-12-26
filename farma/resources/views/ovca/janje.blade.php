@extends('layouts.app')

@section('title', 'Registracija janjeta')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 900px;">

    <a href="{{ route('ovca.pretraga') }}" class="small text-secondary text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Pretraga</a>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Novo janje, puna forma</h1>
            <div class="text-muted text-break">Ako janje još nema svoj CIPS, uzmi privremeni broj. Pravi upisuješ kasnije, pod <a class="veza-zelena" href="{{ route('stala.pravi-brojevi') }}">Pravi brojevi</a>.</div>
        </div>
        <a href="{{ route('stala.janje') }}" class="btn btn-outline-success">Brzi unos janjadi</a>
    </div>

    <form method="POST" action="{{ route('ovca.registruj.snimi') }}" id="formaOvce">
        @csrf
        @include('ovca._forma', ['ovca' => null, 'cips' => '', 'janje' => true])

        <div class="d-flex gap-2 justify-content-end">
            <a href="{{ route('ovca.pretraga') }}" class="btn btn-outline-secondary">Odustani</a>
            <button type="submit" class="btn btn-success px-4">Registruj janje</button>
        </div>
    </form>
</div>
@endsection
