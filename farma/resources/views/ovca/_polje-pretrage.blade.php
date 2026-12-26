{{-- Veliko polje za pretragu (početna pretraga i rezultati). Opcionalno $vrijednost i $fokus. --}}
<form method="POST" action="{{ route('ovca.pretrazi') }}">
    @csrf
    <label class="form-label" for="poljePretrage">Broj ili markica</label>
    <div class="input-group input-group-lg">
        <input type="text" name="cips" id="poljePretrage" class="form-control @error('cips') is-invalid @enderror"
               placeholder="npr. 33669" value="{{ old('cips', $vrijednost ?? '') }}" autocomplete="off" @if($fokus ?? true) autofocus @endif>
        <button type="button" class="btn btn-outline-secondary" title="Skeniraj barkod kamerom" aria-label="Skeniraj barkod kamerom"
                data-barkod="#poljePretrage" data-barkod-posalji>
            <i class="bi bi-camera"></i><span class="d-none d-sm-inline ms-1">Barkod</span>
        </button>
        <button type="submit" class="btn btn-success">Traži</button>
    </div>
    @error('cips')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    <div class="form-text">Može cijeli broj (CIPS), zadnjih 5 cifara, interni ili redni broj, ili RFID markica.</div>
</form>
