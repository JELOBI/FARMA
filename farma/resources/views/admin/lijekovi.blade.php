@extends('layouts.app')
@section('title', 'Lijekovi i karenca')
@section('content')
<div class="container mt-4 mb-5">
    <h2 class="mb-2"><i class="bi bi-prescription2 me-2 text-success"></i>Lijekovi i karenca</h2>
    <p class="text-muted mb-4">
        <strong>Karenca</strong> je broj dana nakon tretmana u kojem se ovca ne smije klati/prodati za meso,
        odnosno mlijeko se ne smije koristiti (piše na uputstvu lijeka). Aplikacija upozorava na kartonu ovce,
        u režimu štale i u izvještaju "Tretmani i karenca".
    </p>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-farma">
                <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Novi lijek</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.lijekovi.kreiraj') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Naziv <span class="text-danger">*</span></label>
                            <input type="text" name="naziv" class="form-control" value="{{ old('naziv') }}" required maxlength="255">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Opis</label>
                            <input type="text" name="opis" class="form-control" value="{{ old('opis') }}" maxlength="255">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Interval ponavljanja (dana)</label>
                            <input type="number" name="interval_dana" class="form-control" min="1" value="{{ old('interval_dana') }}"
                                   placeholder="npr. 180 za vakcinu svakih 6 mj.">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Karenca meso (dana)</label>
                                <input type="number" name="karenca_meso_dana" class="form-control" min="0" value="{{ old('karenca_meso_dana') }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Karenca mlijeko (dana)</label>
                                <input type="number" name="karenca_mlijeko_dana" class="form-control" min="0" value="{{ old('karenca_mlijeko_dana') }}">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success w-100"><i class="bi bi-plus-circle me-1"></i>Dodaj lijek</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-farma">
                <div class="card-header d-flex justify-content-between">
                    <span><i class="bi bi-list-ul me-2"></i>Svi lijekovi</span>
                    <span class="badge bg-light text-dark">{{ $lijekovi->count() }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Naziv</th>
                                    <th class="text-center">Interval</th>
                                    <th class="text-center">Karenca meso</th>
                                    <th class="text-center">Karenca mlijeko</th>
                                    <th class="text-center">Tretmana</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($lijekovi as $l)
                                    <tr>
                                        <td>
                                            <strong>{{ $l->naziv }}</strong>
                                            @if($l->opis)<div class="small text-muted">{{ $l->opis }}</div>@endif
                                        </td>
                                        <td class="text-center">{{ $l->interval_dana ? $l->interval_dana . ' d' : '—' }}</td>
                                        <td class="text-center">
                                            @if($l->karenca_meso_dana === null)<span class="badge bg-warning text-dark" title="Nije uneseno">?</span>
                                            @else {{ $l->karenca_meso_dana }} d @endif
                                        </td>
                                        <td class="text-center">
                                            @if($l->karenca_mlijeko_dana === null)<span class="badge bg-warning text-dark" title="Nije uneseno">?</span>
                                            @else {{ $l->karenca_mlijeko_dana }} d @endif
                                        </td>
                                        <td class="text-center">{{ $l->primjene_count }}</td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#izmijeni{{ $l->id_lijek }}">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">Nema unesenih lijekova.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@foreach($lijekovi as $l)
<div class="modal fade" id="izmijeni{{ $l->id_lijek }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.lijekovi.azuriraj', $l->id_lijek) }}">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Izmjena: {{ $l->naziv }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Naziv</label>
                        <input type="text" name="naziv" class="form-control" value="{{ $l->naziv }}" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Opis</label>
                        <input type="text" name="opis" class="form-control" value="{{ $l->opis }}" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Interval ponavljanja (dana)</label>
                        <input type="number" name="interval_dana" class="form-control" min="1" value="{{ $l->interval_dana }}">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Karenca meso (dana)</label>
                            <input type="number" name="karenca_meso_dana" class="form-control" min="0" value="{{ $l->karenca_meso_dana }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Karenca mlijeko (dana)</label>
                            <input type="number" name="karenca_mlijeko_dana" class="form-control" min="0" value="{{ $l->karenca_mlijeko_dana }}">
                        </div>
                    </div>
                    <div class="form-text">Ostavite prazno ako nije poznato; 0 = bez karence.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                    <button type="submit" class="btn btn-success">Sačuvaj</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection
