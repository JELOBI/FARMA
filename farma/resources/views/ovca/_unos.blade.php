{{-- Polje za unos. Očekuje $polje, $natpis, $vrijednost; opcionalno $tip, $atributi (niz), $pomoc. --}}
<div class="col-md-6">
    <label class="form-label" for="f-{{ $polje }}">{{ $natpis }}</label>
    <input type="{{ $tip ?? 'text' }}" name="{{ $polje }}" id="f-{{ $polje }}" autocomplete="off"
           class="form-control @error($polje) is-invalid @enderror" value="{{ ($atributi['inputmode'] ?? '') === 'decimal' ? str_replace('.', ',', (string) old($polje, $vrijednost)) : old($polje, $vrijednost) }}"
           @foreach($atributi ?? [] as $a => $v) {{ $a }}="{{ $v }}" @endforeach>
    @error($polje)<div class="invalid-feedback">{{ $message }}</div>@enderror
    @isset($pomoc)<div class="form-text">{{ $pomoc }}</div>@endisset
</div>
