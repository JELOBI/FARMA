@extends('layouts.app')
@section('title', 'Izlasci iz stada')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Izlasci iz stada',
        'podnaslov' => $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y'),
    ])

    @include('izvjestaji._period')

    <div class="d-flex flex-wrap gap-2 mb-3 no-print" role="group" aria-label="Razlog">
        @foreach(['' => 'Svi razlozi'] + \App\Models\Ovca::RAZLOZI_IZLASKA as $kljuc => $naziv)
            <a class="brza {{ (string) $razlog === $kljuc ? 'izabrana' : '' }}" href="{{ request()->fullUrlWithQuery(['razlog' => $kljuc ?: null]) }}">{{ $naziv }} <b>{{ $kljuc ? $poRazlogu[$kljuc] : $poRazlogu->sum() }}</b></a>
        @endforeach
    </div>
    @if($bezDatuma)
        <p class="small text-muted">Napomena: {{ $bezDatuma }} ovaca je označeno kao uginulo prije uvođenja datuma izlaska, pa nisu uključene u period.</p>
    @endif

    <div class="panel mb-4">
        <div class="panel-naslov"><h2>Po mjesecima</h2></div>
        <div class="panel-tabela">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Mjesec</th>
                            @foreach(\App\Models\Ovca::RAZLOZI_IZLASKA as $naziv)<th class="text-end">{{ $naziv }}</th>@endforeach
                            <th class="text-end">Ukupno</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($mjeseci as $m)
                            <tr class="{{ $m->ukupno ? '' : 'text-muted' }}">
                                <td>{{ $m->mjesec->format('m/Y') }}</td>
                                @foreach($m->broj as $b)<td class="text-end">{{ $b ?: '' }}</td>@endforeach
                                <td class="text-end fw-bold">{{ $m->ukupno ?: '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-naslov">
            <h2>{{ $razlog ? \App\Models\Ovca::RAZLOZI_IZLASKA[$razlog] . ' u periodu' : 'Sve ovce koje su izašle u periodu' }}</h2>
            <span class="oznaka">{{ $izlasci->count() }}</span>
        </div>
        <div class="panel-tabela">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Datum</th><th>Razlog</th><th>Ovca</th><th>Spol</th><th>Rođena</th><th>Štala</th><th>Uzrok / napomena</th></tr></thead>
                    <tbody>
                        @forelse($izlasci as $o)
                            <tr>
                                <td>{{ $o->datum_izlaska->format('d.m.Y') }}</td>
                                <td>{{ $o->razlog_izlaska_naziv }}</td>
                                <td><a href="{{ route('ovca.detalji', $o->cips) }}" class="veza-zelena">{{ $o->cips }}</a></td>
                                <td>{{ $o->spolRel->naziv ?? '—' }}</td>
                                <td>{{ $o->datum_rodjenja?->format('d.m.Y') ?? '—' }}</td>
                                <td>{{ $o->stalaRel->naziv ?? '—' }}</td>
                                <td class="small text-muted">{{ collect([$o->uzrok_uginuca_naziv, $o->tezina_uginuca_tekst, $o->napomena_izlaska])->filter()->implode(' · ') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Nema izlazaka za ovaj izbor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
