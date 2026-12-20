@extends('layouts.app')

@section('title', 'Promjena CIPS-a')

@section('content')
<div class="container mt-4 mb-5">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ovca.pretraga') }}">Pretraga</a></li>
            <li class="breadcrumb-item">
                <a href="{{ route('ovca.detalji', $ovca->cips) }}">Ovca {{ $ovca->cips }}</a>
            </li>
            <li class="breadcrumb-item active">Promjena CIPS-a</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card card-farma">
                <div class="card-header">
                    <i class="bi bi-arrow-repeat me-2"></i>Promjena CIPS-a
                </div>
                <div class="card-body p-4">

                    <div class="alert alert-warning border-0">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Ovom akcijom mijenjate primarni ključ ovce. Svi povezani zapisi
                        (evidencija lijekova) će automatski biti ažurirani.
                    </div>

                    <table class="table table-sm table-borderless mb-4">
                        <tr>
                            <th class="text-muted w-50">Trenutni CIPS</th>
                            <td><code class="fs-6">{{ $ovca->cips }}</code></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Redni broj</th>
                            <td>{{ $ovca->redni_broj ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Interni broj</th>
                            <td>{{ $ovca->interni_broj ?? '—' }}</td>
                        </tr>
                    </table>

                    <form method="POST" action="{{ route('ovca.promijeni.cips.snimi', $ovca->cips) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Novi CIPS <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="novi_cips"
                                   class="form-control form-control-lg @error('novi_cips') is-invalid @enderror"
                                   value="{{ old('novi_cips') }}"
                                   placeholder="Unesite zvanični CIPS..."
                                   autofocus required>
                            @error('novi_cips')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('ovca.detalji', $ovca->cips) }}"
                               class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i>Odustani
                            </a>
                            <button type="submit" class="btn btn-primary px-4"
                                    onclick="return confirm('Sigurno želite promijeniti CIPS iz \'{{ $ovca->cips }}\' u novi?')">
                                <i class="bi bi-arrow-repeat me-1"></i>Promijeni CIPS
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
