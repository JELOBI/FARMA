@extends('layouts.app')

@section('title', 'Pretraga ovce')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 720px;">

    <h1 class="h2 fw-bold mb-0">Pretraga</h1>
    <p class="text-muted">Skeniraj markicu ili upiši broj i otvara se karton ovce.</p>

    <div class="panel mb-4">
        <div class="panel-tijelo">
            @include('ovca._polje-pretrage')
        </div>
    </div>

    <div class="row g-3">
        <div class="col-sm-6">
            <a class="panel panel-link d-block h-100 panel-tijelo" href="{{ route('skeniranje.index') }}">
                <span class="d-block fw-bold">Režim štale</span>
                <span class="d-block small text-muted">Popis, lijekovi, premještanje i vaganje, ovca za ovcom</span>
            </a>
        </div>
        <div class="col-sm-6">
            @if(auth()->user()->isFarmer())
                <a class="panel panel-link d-block h-100 panel-tijelo" href="{{ route('izvjestaji.index') }}">
                    <span class="d-block fw-bold">Izvještaji</span>
                    <span class="d-block small text-muted">Stanje stada, janjenja, karenca, registar za veterinara</span>
                </a>
            @else
                <a class="panel panel-link d-block h-100 panel-tijelo" href="{{ route('stala.janje') }}">
                    <span class="d-block fw-bold">Novo janje</span>
                    <span class="d-block small text-muted">Brzi unos janjadi odmah poslije janjenja</span>
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
