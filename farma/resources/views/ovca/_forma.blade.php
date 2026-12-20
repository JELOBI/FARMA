{{-- Partial: Forma polja za ovcu --}}
{{-- Varijable: $ovca (nullable), $spolovi, $vrste, $grupe, $statusi, $porijekla, $klasifikacije, $stale, $torovi --}}

<div class="row g-3">

    {{-- CIPS --}}
    @if(!isset($ovca))
    <div class="col-md-6">
        <label class="form-label fw-semibold">CIPS <span class="text-danger">*</span></label>
        <div class="input-group">
            <input type="text" name="cips" id="inputCips"
                   class="form-control @error('cips') is-invalid @enderror"
                   value="{{ old('cips', $cips ?? '') }}" required>
            @if(isset($janje) && $janje)
            <button type="button" class="btn btn-outline-secondary" id="btnPrivremeniCips"
                    title="Generiši privremeni CIPS za janjetnu">
                <i class="bi bi-magic"></i> Privremeni CIPS
            </button>
            @endif
        </div>
        @error('cips')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @if(isset($janje) && $janje)
            <small class="text-muted">Preuzet iz pretrage ili generiši privremeni format <code>JANJE-YYYYMMDD-XXX</code></small>
        @else
            <small class="text-muted">Vrijednost preuzeta iz pretrage</small>
        @endif
    </div>
    @endif

    {{-- Redni broj --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Redni broj</label>
        <input type="text" name="redni_broj" class="form-control @error('redni_broj') is-invalid @enderror"
               value="{{ old('redni_broj', $ovca->redni_broj ?? '') }}">
        @error('redni_broj')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Interni broj --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Interni broj</label>
        <input type="text" name="interni_broj" class="form-control @error('interni_broj') is-invalid @enderror"
               value="{{ old('interni_broj', $ovca->interni_broj ?? '') }}">
        @error('interni_broj')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- RFID --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">RFID <small class="text-muted fw-normal">(skenirajte čitačem ili ukucajte)</small></label>
        <input type="text" name="RFID" inputmode="numeric" autocomplete="off" maxlength="32"
               class="form-control font-monospace @error('RFID') is-invalid @enderror"
               placeholder="npr. 070000012345678"
               value="{{ old('RFID', $ovca->RFID ?? request('rfid', '')) }}"
               onkeydown="if(event.key==='Enter'){event.preventDefault();}">
        @error('RFID')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Spol --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Spol</label>
        <select name="spol" class="form-select @error('spol') is-invalid @enderror">
            <option value="">— Odaberite —</option>
            @foreach($spolovi as $s)
                <option value="{{ $s->id_spol }}"
                    {{ old('spol', $ovca->spol ?? '') == $s->id_spol ? 'selected' : '' }}>
                    {{ $s->naziv }}
                </option>
            @endforeach
        </select>
        @error('spol')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Datum rođenja --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Datum rođenja</label>
        <input type="date" name="datum_rodjenja" class="form-control @error('datum_rodjenja') is-invalid @enderror"
               value="{{ old('datum_rodjenja', isset($ovca) && $ovca->datum_rodjenja ? $ovca->datum_rodjenja->format('Y-m-d') : (!empty($janje) ? today()->toDateString() : '')) }}">
        @error('datum_rodjenja')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Težina po rođenju --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Težina po rođenju (kg)</label>
        <input type="number" step="0.01" name="tezina_po_rodjenju"
               class="form-control @error('tezina_po_rodjenju') is-invalid @enderror"
               value="{{ old('tezina_po_rodjenju', $ovca->tezina_po_rodjenju ?? '') }}">
        @error('tezina_po_rodjenju')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Broj oca --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Broj oca (CIPS oca)</label>
        <div class="autocomplete-wrap position-relative">
            <input type="text" id="input_broj_oca" autocomplete="off"
                   class="form-control @error('broj_oca') is-invalid @enderror"
                   placeholder="Kucajte CIPS ili redni broj..."
                   value="{{ old('broj_oca', $ovca->broj_oca ?? '') }}"
                   data-spol-filter="muski">
            <input type="hidden" name="broj_oca" id="hidden_broj_oca"
                   value="{{ old('broj_oca', $ovca->broj_oca ?? '') }}">
            <div class="autocomplete-results list-group position-absolute w-100 shadow" id="results_broj_oca"
                 style="z-index:1000; display:none;"></div>
        </div>
        @error('broj_oca')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <small class="text-muted">Filtrirano po muškim ovcama</small>
    </div>

    {{-- Broj majke --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Broj majke (CIPS majke)</label>
        <div class="autocomplete-wrap position-relative">
            <input type="text" id="input_broj_majke" autocomplete="off"
                   class="form-control @error('broj_majke') is-invalid @enderror"
                   placeholder="Kucajte CIPS ili redni broj..."
                   value="{{ old('broj_majke', $ovca->broj_majke ?? '') }}"
                   data-spol-filter="zenski">
            <input type="hidden" name="broj_majke" id="hidden_broj_majke"
                   value="{{ old('broj_majke', $ovca->broj_majke ?? '') }}">
            <div class="autocomplete-results list-group position-absolute w-100 shadow" id="results_broj_majke"
                 style="z-index:1000; display:none;"></div>
        </div>
        @error('broj_majke')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <small class="text-muted">Filtrirano po ženskim ovcama</small>
    </div>

    {{-- Vrsta --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Vrsta</label>
        <select name="vrsta" class="form-select @error('vrsta') is-invalid @enderror">
            <option value="">— Odaberite —</option>
            @foreach($vrste as $v)
                <option value="{{ $v->id_vrsta }}"
                    {{ old('vrsta', $ovca->vrsta ?? '') == $v->id_vrsta ? 'selected' : '' }}>
                    {{ $v->naziv }}
                </option>
            @endforeach
        </select>
        @error('vrsta')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Grupa --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Grupa</label>
        <select name="grupa" class="form-select @error('grupa') is-invalid @enderror">
            <option value="">— Odaberite —</option>
            @foreach($grupe as $g)
                <option value="{{ $g->id_grupa }}"
                    {{ old('grupa', $ovca->grupa ?? '') == $g->id_grupa ? 'selected' : '' }}>
                    {{ $g->naziv }}
                </option>
            @endforeach
        </select>
        @error('grupa')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Klasifikacija --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Klasifikacija</label>
        <select name="klasifikacija" class="form-select @error('klasifikacija') is-invalid @enderror">
            <option value="">— Odaberite —</option>
            @foreach($klasifikacije as $k)
                <option value="{{ $k->id_klasifikacija }}"
                    {{ old('klasifikacija', $ovca->klasifikacija ?? '') == $k->id_klasifikacija ? 'selected' : '' }}>
                    {{ $k->naziv }}
                </option>
            @endforeach
        </select>
        @error('klasifikacija')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Porijeklo --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Porijeklo</label>
        <select name="porijeklo" class="form-select @error('porijeklo') is-invalid @enderror">
            <option value="">— Odaberite —</option>
            @foreach($porijekla as $p)
                <option value="{{ $p->id_porijeklo }}"
                    {{ old('porijeklo', $ovca->porijeklo ?? '') == $p->id_porijeklo ? 'selected' : '' }}>
                    {{ $p->naziv }}
                </option>
            @endforeach
        </select>
        @error('porijeklo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Status --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Status</label>
        <select name="status" class="form-select @error('status') is-invalid @enderror">
            <option value="">— Odaberite —</option>
            @foreach($statusi as $st)
                <option value="{{ $st->id_status }}"
                    {{ old('status', $ovca->status ?? '') == $st->id_status ? 'selected' : '' }}>
                    {{ $st->naziv }}
                </option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Štala --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Štala</label>
        <select name="stala" id="selectStala" class="form-select @error('stala') is-invalid @enderror">
            <option value="">— Odaberite —</option>
            @foreach($stale as $st)
                <option value="{{ $st->id_stala }}"
                    {{ old('stala', $ovca->stala ?? '') == $st->id_stala ? 'selected' : '' }}>
                    {{ $st->naziv }}
                </option>
            @endforeach
        </select>
        @error('stala')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Tor --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Tor</label>
        <select name="tor" id="selectTor" class="form-select @error('tor') is-invalid @enderror">
            <option value="">— Odaberite —</option>
        </select>
        @error('tor')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Broj janjenja --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Broj janjenja</label>
        <input type="number" name="broj_janjenja" class="form-control @error('broj_janjenja') is-invalid @enderror"
               value="{{ old('broj_janjenja', $ovca->broj_janjenja ?? '') }}" min="0">
        @error('broj_janjenja')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Datum janjenja --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Datum janjenja</label>
        <input type="date" name="datumi_janjenja" class="form-control @error('datumi_janjenja') is-invalid @enderror"
               value="{{ old('datumi_janjenja', isset($ovca) && $ovca->datumi_janjenja ? $ovca->datumi_janjenja->format('Y-m-d') : '') }}">
        @error('datumi_janjenja')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Zabilješka --}}
    <div class="col-12">
        <label class="form-label fw-semibold">Zabilješka</label>
        <textarea name="zabiljeska" class="form-control @error('zabiljeska') is-invalid @enderror"
                  rows="2">{{ old('zabiljeska', $ovca->zabiljeska ?? '') }}</textarea>
        @error('zabiljeska')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

</div>

@push('scripts')
@php
$toriJson = $torovi->map(function($t) {
    return [
        'id'          => $t->id_tor,
        'naziv'       => $t->naziv,
        'id_stala'    => $t->id_stala,
        'stala_naziv' => optional($t->stala)->naziv,
    ];
})->values();
@endphp
<script>
(function () {
    // Svi torovi kao JSON objekat
    const sviTorovi = {!! json_encode($toriJson) !!};

    const selectedTor   = '{{ old("tor", $ovca->tor ?? "") }}';
    const selectedStala = '{{ old("stala", $ovca->stala ?? "") }}';

    const stalaSelect = document.getElementById('selectStala');
    const torSelect   = document.getElementById('selectTor');

    function rebuiltTorOptions(stalaId, keepTorValue) {
        torSelect.innerHTML = '<option value="">— Odaberite —</option>';
        sviTorovi.forEach(function (t) {
            if (stalaId && String(t.id_stala) !== String(stalaId)) return;
            const opt = document.createElement('option');
            opt.value = t.id;
            opt.textContent = t.naziv + (t.stala_naziv ? ' (' + t.stala_naziv + ')' : '');
            if (String(t.id) === String(keepTorValue)) opt.selected = true;
            torSelect.appendChild(opt);
        });
    }

    // Na učitavanju stranice: filtriraj torove prema već odabranoj štali
    rebuiltTorOptions(selectedStala, selectedTor);

    // Na promjenu štale: rebuildi opcije (bez zadržavanja starog tora)
    stalaSelect.addEventListener('change', function () {
        rebuiltTorOptions(this.value, '');
    });
})();

// ── Autocomplete za Broj oca i Broj majke ──────────────────────────────────
(function () {
    const autocompleteUrl = '{{ route("ovca.autocomplete") }}';

    @php
        $spolMuski  = $spolovi->first(function($s) { return stripos($s->naziv, 'mu') !== false || stripos($s->naziv, 'ov') !== false; });
        $spolZenski = $spolovi->first(function($s) { return stripos($s->naziv, 'zen') !== false || stripos($s->naziv, 'jen') !== false || stripos($s->naziv, 'fen') !== false; });
        $idMuski  = $spolMuski  ? $spolMuski->id_spol  : null;
        $idZenski = $spolZenski ? $spolZenski->id_spol : null;
    @endphp

    const spolMap = {
        'muski':  {!! json_encode($idMuski) !!},
        'zenski': {!! json_encode($idZenski) !!},
    };

    function setupAutocomplete(inputId, hiddenId, resultsId, spolType) {
        const input   = document.getElementById(inputId);
        const hidden  = document.getElementById(hiddenId);
        const results = document.getElementById(resultsId);
        if (!input) return;

        let timer = null;

        input.addEventListener('input', function () {
            const q = this.value.trim();
            hidden.value = q; // direktno postavi dok korisnik kuca
            clearTimeout(timer);
            if (q.length < 1) { results.style.display = 'none'; return; }
            timer = setTimeout(function () {
                const spol = spolMap[spolType] || '';
                fetch(autocompleteUrl + '?q=' + encodeURIComponent(q) + (spol ? '&spol=' + spol : ''))
                    .then(r => r.json())
                    .then(function (data) {
                        results.innerHTML = '';
                        if (!data.length) { results.style.display = 'none'; return; }
                        data.forEach(function (item) {
                            const a = document.createElement('button');
                            a.type = 'button';
                            a.className = 'list-group-item list-group-item-action';
                            a.textContent = item.label;
                            a.addEventListener('click', function () {
                                input.value  = item.cips;
                                hidden.value = item.cips;
                                results.style.display = 'none';
                            });
                            results.appendChild(a);
                        });
                        results.style.display = 'block';
                    });
            }, 300);
        });

        // Sakrij listu pri kliku van
        document.addEventListener('click', function (e) {
            if (!input.contains(e.target) && !results.contains(e.target)) {
                results.style.display = 'none';
            }
        });
    }

    setupAutocomplete('input_broj_oca',   'hidden_broj_oca',   'results_broj_oca',   'muski');
    setupAutocomplete('input_broj_majke', 'hidden_broj_majke', 'results_broj_majke', 'zenski');
})();

// ── Generisanje privremenog CIPS-a ────────────────────────────────────────
(function () {
    const btn = document.getElementById('btnPrivremeniCips');
    if (!btn) return;
    btn.addEventListener('click', function () {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        fetch('{{ route("ovca.privremeni.cips") }}')
            .then(r => r.json())
            .then(function (data) {
                document.getElementById('inputCips').value = data.cips;
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-magic"></i> Privremeni CIPS';
            });
    });
})();
</script>
@endpush
