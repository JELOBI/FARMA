{{-- Red za količinu jednog hraniva. Očekuje $h, $stanja; opcionalno $vrijednost [količina, jedinica] i $napomenaReda. --}}
@php
    $stari = old("stavke.{$h->id}");
    [$kol, $jed] = is_array($stari) ? [$stari['kolicina'] ?? '', $stari['jedinica'] ?? 'kg'] : ($vrijednost ?? ['', $podrazumijevana ?? 'kg']);
@endphp
<div class="hrana-red" data-hranivo="{{ $h->id }}">
    <label for="kol{{ $h->id }}">
        <b>{{ $h->naziv }}</b>
        <span class="small text-muted d-block">{{ $napomenaReda ?? 'na stanju ' . \App\Support\Kolicina::tekst($stanja[$h->id] ?? 0) }}</span>
    </label>
    <div class="input-group">
        <input type="text" inputmode="decimal" name="stavke[{{ $h->id }}][kolicina]" id="kol{{ $h->id }}" autocomplete="off"
               class="form-control polje-veliko @error("stavke.{$h->id}.kolicina") is-invalid @enderror" value="{{ $kol }}">
        <select name="stavke[{{ $h->id }}][jedinica]" class="form-select hrana-jedinica" aria-label="Jedinica mjere: {{ $h->naziv }}">
            @foreach($h->jedinice() as $kljuc => [$natpis, $kg])
                <option value="{{ $kljuc }}" data-kg="{{ $kg }}" @selected($jed === $kljuc)>{{ $natpis }}</option>
            @endforeach
        </select>
    </div>
    <div class="hrana-kg small text-muted" aria-live="polite"></div>
</div>
