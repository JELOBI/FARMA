@extends('layouts.app')
@section('title', 'Vakcinacijski kalendar')
@section('content')
<div class="container mt-4 mb-5">
    <h2 class="mb-4"><i class="bi bi-capsule me-2 text-success"></i>Vakcinacijski kalendar</h2>

    <div class="card card-farma mb-4">
        <div class="card-header"><i class="bi bi-funnel me-2"></i>Filter</div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.vakcinacije') }}">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Lijek</label>
                        <select name="lijek" class="form-select" required>
                            <option value="">— Odaberite lijek —</option>
                            @foreach($lijekovi as $l)
                                <option value="{{ $l->id_lijek }}"
                                    {{ $selLijek == $l->id_lijek ? 'selected' : '' }}>
                                    {{ $l->naziv }}
                                    @if($l->interval_dana) (interval: {{ $l->interval_dana }} dana) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Prekoračenje (dana)</label>
                        <input type="number" name="dana" class="form-control" value="{{ $selDana }}" min="1">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-search me-1"></i>Prikaži
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($selLijek && $rezultati->isNotEmpty())
    {{-- Sumarni prikaz --}}
    @php
        $prekoracene = $rezultati->where('prekoraceno', true)->count();
        $uredne      = $rezultati->where('prekoraceno', false)->count();
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm" style="border-left: 4px solid #dc3545 !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-danger">{{ $prekoracene }}</div>
                    <div class="text-muted small">Ovce kojima treba tretman</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm" style="border-left: 4px solid #198754 !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-success">{{ $uredne }}</div>
                    <div class="text-muted small">Ovce uredne s tretmanom</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm" style="border-left: 4px solid #ffc107 !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-warning">{{ $selDana }}</div>
                    <div class="text-muted small">Dana — postavljeni interval</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-farma">
        <div class="card-header d-flex justify-content-between">
            <span><i class="bi bi-table me-2"></i>Status po ovcama</span>
            <span class="badge bg-light text-dark">{{ $rezultati->count() }} ovaca</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>CIPS</th>
                            <th>Štala / Tor</th>
                            <th>Zadnji tretman</th>
                            <th>Proteklo dana</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rezultati as $r)
                        <tr class="{{ $r->prekoraceno ? 'table-danger' : '' }}">
                            <td>
                                <a href="{{ route('ovca.detalji', $r->ovca->cips) }}"
                                   class="fw-bold text-decoration-none text-success">
                                    {{ $r->ovca->cips }}
                                </a>
                            </td>
                            <td class="text-muted small">
                                {{ $r->ovca->stalaRel->naziv ?? '—' }}
                                @if($r->ovca->torRel) / {{ $r->ovca->torRel->naziv }} @endif
                            </td>
                            <td>
                                @if($r->zadnji_datum)
                                    {{ \Carbon\Carbon::parse($r->zadnji_datum)->format('d.m.Y') }}
                                @else
                                    <span class="text-danger fw-bold">Nikad</span>
                                @endif
                            </td>
                            <td>
                                @if($r->dana_proslo !== null)
                                    <span class="fw-bold {{ $r->prekoraceno ? 'text-danger' : 'text-success' }}">
                                        {{ $r->dana_proslo }} dana
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($r->prekoraceno)
                                    <span class="badge bg-danger">
                                        <i class="bi bi-exclamation-triangle me-1"></i>Potreban tretman
                                    </span>
                                @else
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1"></i>Uredna
                                    </span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('ovca.detalji', $r->ovca->cips) }}"
                                   class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @elseif($selLijek)
        <div class="alert alert-success border-0">
            <i class="bi bi-check-circle-fill me-2"></i>Nema ovaca kojima je potreban tretman.
        </div>
    @endif
</div>
@endsection
