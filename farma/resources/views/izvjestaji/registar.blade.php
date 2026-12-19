@extends('layouts.app')
@section('title', 'Registar ovaca')

@section('content')
<div class="container-fluid mt-4 mb-5 px-md-4">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Registar ovaca', 'ikona' => 'bi-journal-text',
        'podnaslov' => $ovce->count() . ' ovaca' . (request()->boolean('sve') ? ' (uključujući izašle)' : ' u stadu') . ' · stanje na dan ' . now()->format('d.m.Y'),
    ])

    <form method="GET" class="card card-farma mb-3 no-print">
        <div class="card-body row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label fw-semibold small mb-1">Štala</label>
                <select name="stala" class="form-select form-select-sm">
                    <option value="">Sve štale</option>
                    @foreach($stale as $s)
                        <option value="{{ $s->id_stala }}" {{ request('stala') == $s->id_stala ? 'selected' : '' }}>{{ $s->naziv }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label fw-semibold small mb-1">Spol</label>
                <select name="spol" class="form-select form-select-sm">
                    <option value="">Svi</option>
                    @foreach($spolovi as $s)
                        <option value="{{ $s->id_spol }}" {{ request('spol') == $s->id_spol ? 'selected' : '' }}>{{ $s->naziv }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="sve" value="1" id="sve" {{ request()->boolean('sve') ? 'checked' : '' }}>
                    <label class="form-check-label small" for="sve">Uključi i izašle iz stada</label>
                </div>
            </div>
            <div class="col-auto"><button class="btn btn-sm btn-success"><i class="bi bi-funnel me-1"></i>Prikaži</button></div>
        </div>
    </form>

    <div class="card card-farma">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover table-striped mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>#</th><th>CIPS</th><th>RFID</th><th>Interni</th><th>Spol</th><th>Rođena</th><th class="text-end">Mj.</th>
                            <th>Vrsta</th><th>Majka</th><th>Otac</th><th>Štala / Tor</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ovce as $i => $o)
                            <tr class="{{ $o->jeUStadu() ? '' : 'text-muted' }}">
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td><a href="{{ route('ovca.detalji', $o->cips) }}" class="fw-semibold text-success text-decoration-none">{{ $o->cips }}</a></td>
                                <td class="font-monospace">{{ $o->rfid_formatiran }}</td>
                                <td>{{ $o->interni_broj }}</td>
                                <td>{{ $o->spolRel->naziv ?? '' }}</td>
                                <td>{{ $o->datum_rodjenja?->format('d.m.Y') }}</td>
                                <td class="text-end">{{ $o->datum_rodjenja ? (int) $o->datum_rodjenja->diffInMonths(today()) : '' }}</td>
                                <td>{{ $o->vrstaRel->naziv ?? '' }}</td>
                                <td>{{ $o->broj_majke }}</td>
                                <td>{{ $o->broj_oca }}</td>
                                <td>{{ $o->stalaRel->naziv ?? '' }}@if($o->torRel) / {{ $o->torRel->naziv }}@endif</td>
                                <td>
                                    @if($o->jeUStadu()) {{ $o->statusRel->naziv ?? '' }}
                                    @else <span class="badge badge-uginula">{{ $o->razlog_izlaska_naziv }}</span> @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="text-center text-muted py-4">Nema ovaca za odabrane filtere.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
