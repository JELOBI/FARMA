@extends('layouts.app')

@section('title', 'Promjena CIPS-a')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 720px;">

    <a href="{{ route('ovca.detalji', $ovca->cips) }}" class="small text-secondary text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Karton</a>
    <h1 class="h2 fw-bold mb-0">Promjena CIPS-a</h1>
    <p class="text-muted">Lijekovi, težine, janjenja, parenja, premještanja i potomci prelaze na novi broj.</p>

    <div class="panel">
        <div class="panel-tijelo">
            <div class="brojke mb-3">
                <div class="plo"><span>Sadašnji CIPS</span><b class="text-break">{{ $ovca->cips }}</b></div>
                <div class="plo"><span>Interni broj</span><b>{{ $ovca->interni_broj ?: '—' }}</b></div>
                <div class="plo"><span>Redni broj</span><b>{{ $ovca->redni_broj ?: '—' }}</b></div>
            </div>

            <form method="POST" action="{{ route('ovca.promijeni.cips.snimi', $ovca->cips) }}" data-stari="{{ $ovca->cips }}"
                  onsubmit="return confirm('Promijeniti CIPS ' + this.dataset.stari + ' u ' + this.novi_cips.value.trim() + '?')">
                @csrf
                <label class="form-label" for="novi_cips">Novi CIPS</label>
                <input type="text" name="novi_cips" id="novi_cips" maxlength="255" autocomplete="off" autofocus required
                       class="form-control form-control-lg @error('novi_cips') is-invalid @enderror" value="{{ old('novi_cips') }}">
                @error('novi_cips')<div class="invalid-feedback">{{ $message }}</div>@enderror

                <div class="d-flex gap-2 justify-content-end mt-3">
                    <a href="{{ route('ovca.detalji', $ovca->cips) }}" class="btn btn-outline-secondary">Odustani</a>
                    <button type="submit" class="btn btn-success px-4">Promijeni CIPS</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
