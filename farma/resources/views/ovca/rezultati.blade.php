@extends('layouts.app')

@section('title', 'Rezultati pretrage')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 900px;">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ovca.pretraga') }}">Pretraga</a></li>
            <li class="breadcrumb-item active">„{{ $unos }}"</li>
        </ol>
    </nav>

    @if($ovce->isEmpty())
        <div class="card card-farma">
            <div class="card-body text-center py-5">
                <i class="bi bi-search text-muted" style="font-size: 2.5rem;"></i>
                <h5 class="mt-3">Nije pronađena nijedna ovca za „{{ $unos }}"</h5>
                <p class="text-muted mb-4">Tražili smo po CIPS-u, zadnjim ciframa CIPS-a, internom i rednom broju.</p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <a href="{{ route('ovca.pretraga') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Nova pretraga
                    </a>
                    <a href="{{ route('ovca.registruj.forma', $unos) }}" class="btn btn-success">
                        <i class="bi bi-plus-circle me-1"></i>Registruj ovcu sa CIPS-om „{{ $unos }}"
                    </a>
                </div>
            </div>
        </div>
    @else
        <div class="card card-farma">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-ul me-2"></i>Pronađeno više ovaca za „{{ $unos }}"</span>
                <span class="badge bg-light text-dark">{{ $ovce->count() }}</span>
            </div>
            <div class="list-group list-group-flush">
                @foreach($ovce as $o)
                    <a href="{{ route('ovca.detalji', $o->cips) }}"
                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3 {{ $o->jeUStadu() ? '' : 'text-muted' }}">
                        <div>
                            <div class="fw-bold fs-5">{{ $o->cips }}</div>
                            <small>
                                @if($o->interni_broj) Interni: <strong>{{ $o->interni_broj }}</strong> · @endif
                                {{ $o->spolRel->naziv ?? '—' }} ·
                                {{ $o->stalaRel->naziv ?? '—' }}@if($o->torRel) / {{ $o->torRel->naziv }}@endif
                                @if($o->RFID) · <i class="bi bi-broadcast"></i> RFID @endif
                            </small>
                        </div>
                        @if($o->jeUStadu())
                            <span class="badge badge-ziva">U stadu</span>
                        @else
                            <span class="badge badge-uginula">{{ $o->razlog_izlaska_naziv }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
