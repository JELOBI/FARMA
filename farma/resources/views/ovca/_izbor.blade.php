{{-- Padajući izbor iz šifarnika. Očekuje $polje, $natpis, $opcije, $kljuc (naziv ID kolone), $ovca. --}}
<div class="col-md-6">
    <label class="form-label" for="f-{{ $polje }}">{{ $natpis }}</label>
    <select name="{{ $polje }}" id="f-{{ $polje }}" class="form-select @error($polje) is-invalid @enderror">
        <option value="">Nije upisano</option>
        @foreach($opcije as $x)
            <option value="{{ $x->$kljuc }}" @selected(old($polje, $ovca?->$polje) == $x->$kljuc)>{{ $x->naziv }}</option>
        @endforeach
    </select>
    @error($polje)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
