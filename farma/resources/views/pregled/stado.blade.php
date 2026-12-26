@extends('layouts.app')

@section('title', 'Stado')

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <a href="{{ route('pregled.index', array_filter(['stala' => $stala])) }}" class="small text-decoration-none no-print"><i class="bi bi-arrow-left me-1"></i>Pregled</a>
            <h1 class="h2 fw-bold mb-0">Stado</h1>
            <div class="text-muted">{{ \App\Http\Controllers\PregledController::STADO[$prikaz] }} · {{ number_format($ovce->total(), 0, ',', '.') }} živih</div>
        </div>
        <form method="GET" action="{{ route('pregled.stado') }}" class="no-print">
            <input type="hidden" name="prikaz" value="{{ $prikaz }}">
            <label for="filterStala" class="visually-hidden">Štala</label>
            <select name="stala" id="filterStala" class="form-select" onchange="this.form.submit()">
                <option value="">Sve štale</option>
                @foreach($stale as $s)
                    <option value="{{ $s->id_stala }}" @selected($stala === $s->id_stala)>{{ $s->naziv }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3 no-print" role="group" aria-label="Prikaz">
        @foreach(\App\Http\Controllers\PregledController::STADO as $kljuc => $natpis)
            @if($brojevi[$kljuc] || $kljuc === $prikaz)
                <a href="{{ route('pregled.stado', array_filter(['prikaz' => $kljuc, 'stala' => $stala])) }}"
                   class="btn btn-sm {{ $prikaz === $kljuc ? 'btn-dark' : 'btn-outline-dark' }}">{{ $natpis }} {{ number_format($brojevi[$kljuc], 0, ',', '.') }}</a>
            @endif
        @endforeach
    </div>

    <div class="card card-farma">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Broj</th>
                            <th scope="col">Markica</th>
                            <th scope="col">Spol</th>
                            <th scope="col">Starost</th>
                            <th scope="col">Štala / tor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ovce as $o)
                            <tr>
                                <td><a href="{{ route('ovca.detalji', $o->cips) }}" class="text-decoration-none">{{ $o->cips }}</a></td>
                                <td>{{ $o->interni_broj ?: '—' }}</td>
                                <td>{{ $o->spolRel->naziv ?? '—' }}</td>
                                <td class="text-nowrap">{{ $o->starostTekst() ?: '—' }}</td>
                                <td class="text-nowrap">{{ $o->smjestaj ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Nema životinja u ovom prikazu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="mt-3 no-print">{{ $ovce->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
