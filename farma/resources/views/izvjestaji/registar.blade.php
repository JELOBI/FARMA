@extends('layouts.app')
@section('title', 'Registar ovaca')

@section('content')
<div class="container-fluid mt-4 mb-5 px-md-4">
    @include('izvjestaji._zaglavlje', [
        'naslov' => 'Registar ovaca',
        'podnaslov' => $ovce->count() . ' ovaca' . (request()->boolean('sve') ? ' (uključujući izašle)' : ' u stadu') . ' · stanje na dan ' . now()->format('d.m.Y'),
    ])

    <form method="GET" class="mb-3 no-print">
        <div class="row g-2 align-items-center">
            <div class="col-6 col-md-3">
                <select name="stala" class="form-select" aria-label="Štala" onchange="this.form.submit()">
                    <option value="">Sve štale</option>
                    @foreach($stale as $s)
                        <option value="{{ $s->id_stala }}" {{ request('stala') == $s->id_stala ? 'selected' : '' }}>{{ $s->naziv }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="spol" class="form-select" aria-label="Spol" onchange="this.form.submit()">
                    <option value="">Svi spolovi</option>
                    @foreach($spolovi as $s)
                        <option value="{{ $s->id_spol }}" {{ request('spol') == $s->id_spol ? 'selected' : '' }}>{{ $s->naziv }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="sve" value="1" id="sve" onchange="this.form.submit()" {{ request()->boolean('sve') ? 'checked' : '' }}>
                    <label class="form-check-label" for="sve">Uključi i izašle iz stada</label>
                </div>
            </div>
        </div>
    </form>

    <div class="panel">
        <div class="panel-tabela">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead>
                        <tr>
                            <th>#</th><th>CIPS</th><th>RFID</th><th>Interni</th><th>Spol</th><th>Rođena</th><th class="text-end">Mj.</th>
                            <th>Vrsta</th><th>Majka</th><th>Otac</th><th>Štala / Tor</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ovce as $i => $o)
                            <tr class="{{ $o->jeUStadu() ? '' : 'text-muted' }}">
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td><a href="{{ route('ovca.detalji', $o->cips) }}" class="veza-zelena">{{ $o->cips }}</a></td>
                                <td class="font-monospace">{{ $o->rfid_formatiran }}</td>
                                <td>{{ $o->interni_broj }}</td>
                                <td>{{ $o->spolRel->naziv ?? '' }}</td>
                                <td>{{ $o->datum_rodjenja?->format('d.m.Y') }}</td>
                                <td class="text-end">{{ $o->datum_rodjenja ? (int) $o->datum_rodjenja->diffInMonths(today()) : '' }}</td>
                                <td>{{ $o->vrstaRel->naziv ?? '' }}</td>
                                <td>{{ $o->broj_majke }}</td>
                                <td>{{ $o->broj_oca }}</td>
                                <td>@if($o->jeUStadu())@include('pregled._smjestaj', ['o' => $o])@else{{ $o->smjestaj }}@endif</td>
                                <td>
                                    @if($o->jeUStadu()) {{ $o->statusRel->naziv ?? '' }}
                                    @else <span class="oznaka oznaka-crvena">{{ $o->razlog_izlaska_naziv }}</span> @endif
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
