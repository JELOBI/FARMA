@extends('layouts.app')
@section('title', 'Izlasci iz stada')

@section('content')
<div class="container mt-4 mb-5">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Izlasci iz stada', 'ikona' => 'bi-box-arrow-right',
        'podnaslov' => $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y'),
    ])

    <form method="GET" class="card card-farma mb-4 no-print">
        <div class="card-body row g-2 align-items-end">
            @include('izvjestaji._period')
            <div class="col-auto"><button class="btn btn-sm btn-success"><i class="bi bi-funnel me-1"></i>Prikaži</button></div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        @foreach(\App\Models\Ovca::RAZLOZI_IZLASKA as $kljuc => $naziv)
            <div class="col-6 col-md-3">
                <div class="card card-farma border-start border-4 border-{{ $kljuc === 'uginuce' ? 'danger' : ($kljuc === 'prodaja' ? 'success' : 'secondary') }}">
                    <div class="card-body py-2">
                        <div class="fs-3 fw-bold">{{ $poRazlogu[$kljuc] }}</div>
                        <div class="small text-muted">{{ $naziv }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @if($bezDatuma)
        <p class="small text-muted">Napomena: {{ $bezDatuma }} ovaca je označeno kao uginulo prije uvođenja datuma izlaska, pa nisu uključene u period.</p>
    @endif

    <div class="card card-farma mb-4">
        <div class="card-header"><i class="bi bi-calendar3 me-2"></i>Po mjesecima</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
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

    <div class="card card-farma">
        <div class="card-header d-flex justify-content-between">
            <span><i class="bi bi-list-ul me-2"></i>Sve ovce koje su izašle u periodu</span>
            <span class="badge bg-light text-dark">{{ $izlasci->count() }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Datum</th><th>Razlog</th><th>Ovca</th><th>Spol</th><th>Rođena</th><th>Štala</th><th>Napomena</th></tr></thead>
                    <tbody>
                        @forelse($izlasci as $o)
                            <tr>
                                <td>{{ $o->datum_izlaska->format('d.m.Y') }}</td>
                                <td>{{ $o->razlog_izlaska_naziv }}</td>
                                <td><a href="{{ route('ovca.detalji', $o->cips) }}" class="fw-semibold text-success text-decoration-none">{{ $o->cips }}</a></td>
                                <td>{{ $o->spolRel->naziv ?? '—' }}</td>
                                <td>{{ $o->datum_rodjenja?->format('d.m.Y') ?? '—' }}</td>
                                <td>{{ $o->stalaRel->naziv ?? '—' }}</td>
                                <td class="small text-muted">{{ $o->napomena_izlaska }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Nema izlazaka u odabranom periodu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
