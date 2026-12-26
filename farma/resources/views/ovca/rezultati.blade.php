@extends('layouts.app')

@section('title', 'Rezultati pretrage')

@include('partials._stil-panel')

@php
    $puno = $ovce->count() >= App\Services\OvcaPretraga::MAX_KANDIDATA;
@endphp

@section('content')
<div class="container mt-4 mb-5" style="max-width: 900px;">

    <a href="{{ route('ovca.pretraga') }}" class="small text-secondary text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Pretraga</a>
    <h1 class="h2 fw-bold mb-0 text-break">„{{ $unos }}“</h1>
    <p class="text-muted">
        @if($ovce->isEmpty()) Nema ovce s tim brojem.
        @elseif($puno) Prvih {{ $ovce->count() }} ovaca s tim brojem. Upiši više cifara da suziš izbor.
        @else Ovaca s tim brojem: {{ $ovce->count() }}. Izaberi pravu.
        @endif
    </p>

    @if($ovce->isNotEmpty())
        <div class="panel mb-4">
            <table class="table table-hover align-middle mb-0 lista-ovaca">
                <thead><tr><th>Broj</th><th>Interni broj</th><th>Spol</th><th>Štala / tor</th><th>RFID</th><th>Stanje</th></tr></thead>
                <tbody>
                @foreach($ovce as $o)
                    <tr>
                        <td class="glavna"><a class="veza-zelena" href="{{ route('ovca.detalji', $o->cips) }}">{{ $o->cips }}</a></td>
                        <td data-naziv="Interni">{{ $o->interni_broj ?: '—' }}</td>
                        <td data-naziv="Spol">{{ $o->spolRel->naziv ?? '—' }}</td>
                        <td>@if($o->jeUStadu())@include('pregled._smjestaj')@else{{ $o->stalaRel ? $o->smjestaj : '—' }}@endif</td>
                        <td data-naziv="RFID">{{ $o->RFID ? 'da' : 'ne' }}</td>
                        <td>
                            @if($o->jeUStadu())<span class="oznaka oznaka-zelena">U stadu</span>
                            @else<span class="oznaka">{{ $o->razlog_izlaska_naziv }}</span>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="panel">
        <div class="panel-naslov"><h2>Traži ponovo</h2></div>
        <div class="panel-tijelo">
            @include('ovca._polje-pretrage', ['vrijednost' => '', 'fokus' => $ovce->isEmpty()])
            @if($ovce->isEmpty())
                <p class="mb-0 mt-3">Ako je ovca nova, upiši njen cijeli CIPS i otvara se forma za registraciju.</p>
            @endif
        </div>
    </div>
</div>
@endsection
