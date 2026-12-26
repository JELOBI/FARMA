{{-- Polja za ovcu: registracija, janje i izmjena. Očekuje $ovca (ili null) i šifarnike; opcionalno $cips i $janje. --}}
@php
    $janje = !empty($janje);
    $danas = today()->toDateString();
    $kg    = $ovca?->tezina_po_rodjenju;
    $toriJson = $torovi->map(fn ($t) => [
        'id' => $t->id_tor, 'naziv' => $t->naziv, 'stala' => $t->id_stala, 'stala_naziv' => $t->stala?->naziv,
    ])->values();
    $izabraniTor = (string) old('tor', $ovca?->tor);
    $spolId = ['M' => App\Support\Sifarnik::spolId('M'), 'Z' => App\Support\Sifarnik::spolId('Z')];
@endphp

@if($errors->any())
    <div class="alert alert-danger">Nije snimljeno. Provjeri polja označena crvenim.</div>
@endif

<div class="panel mb-3">
    <div class="panel-naslov"><h2>Osnovno</h2></div>
    <div class="panel-tijelo"><div class="row g-3">
        @unless($ovca)
            <div class="col-md-6">
                <label class="form-label" for="f-cips">CIPS (obavezno)</label>
                <div class="input-group">
                    <input type="text" name="cips" id="f-cips" autocomplete="off" maxlength="255" required
                           class="form-control @error('cips') is-invalid @enderror" value="{{ old('cips', $cips ?? '') }}">
                    @if($janje)
                        <button type="button" class="btn btn-outline-success" id="btnPrivremeniCips">Privremeni broj</button>
                    @endif
                </div>
                @error('cips')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                <div class="text-danger small mt-1 d-none" id="greskaCips" role="alert">Broj nije dobijen. Provjeri internet pa pokušaj ponovo.</div>
            </div>
        @endunless
        @include('ovca._unos', ['polje' => 'interni_broj', 'natpis' => 'Interni broj', 'vrijednost' => $ovca?->interni_broj, 'atributi' => ['maxlength' => 255]])
        @include('ovca._unos', ['polje' => 'redni_broj', 'natpis' => 'Redni broj', 'vrijednost' => $ovca?->redni_broj, 'atributi' => ['maxlength' => 255]])
        @include('ovca._unos', ['polje' => 'RFID', 'natpis' => 'RFID markica', 'vrijednost' => $ovca ? $ovca->RFID : request('rfid', ''), 'atributi' => ['inputmode' => 'numeric', 'maxlength' => 32, 'placeholder' => 'Skeniraj ili upiši broj']])
        @include('ovca._izbor', ['polje' => 'spol', 'natpis' => 'Spol', 'opcije' => $spolovi, 'kljuc' => 'id_spol'])
        @include('ovca._unos', ['polje' => 'datum_rodjenja', 'natpis' => 'Datum rođenja', 'tip' => 'date', 'vrijednost' => $ovca ? $ovca->datum_rodjenja?->format('Y-m-d') : ($janje ? $danas : ''), 'atributi' => ['max' => $danas]])
        @include('ovca._unos', ['polje' => 'tezina_po_rodjenju', 'natpis' => 'Težina po rođenju (kg)', 'vrijednost' => $kg === null ? '' : str_replace('.', ',', (string) (float) $kg), 'atributi' => ['inputmode' => 'decimal', 'placeholder' => 'npr. 4,5']])
    </div></div>
</div>

<div class="panel mb-3">
    <div class="panel-naslov"><h2>Smještaj i status</h2></div>
    <div class="panel-tijelo"><div class="row g-3">
        @include('ovca._izbor', ['polje' => 'stala', 'natpis' => 'Štala', 'opcije' => $stale, 'kljuc' => 'id_stala'])
        <div class="col-md-6">
            <label class="form-label" for="f-tor">Tor</label>
            <select name="tor" id="f-tor" class="form-select @error('tor') is-invalid @enderror"></select>
            @error('tor')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        @include('ovca._izbor', ['polje' => 'status', 'natpis' => 'Status', 'opcije' => $statusi, 'kljuc' => 'id_status'])
        @include('ovca._izbor', ['polje' => 'klasifikacija', 'natpis' => 'Klasifikacija', 'opcije' => $klasifikacije, 'kljuc' => 'id_klasifikacija'])
    </div></div>
</div>

{{-- overflow: lista prijedloga izlazi iz okvira panela --}}
<div class="panel mb-3" style="overflow: visible;">
    <div class="panel-naslov"><h2>Roditelji i porijeklo</h2></div>
    <div class="panel-tijelo"><div class="row g-3">
        @foreach(['broj_majke' => ['Majka', 'Z'], 'broj_oca' => ['Otac', 'M']] as $polje => [$natpis, $spol])
            <div class="col-md-6">
                <label class="form-label" for="f-{{ $polje }}">{{ $natpis }}</label>
                <div class="position-relative">
                    <input type="text" name="{{ $polje }}" id="f-{{ $polje }}" autocomplete="off" maxlength="255"
                           class="form-control @error($polje) is-invalid @enderror" placeholder="Upiši dio broja, pa izaberi"
                           value="{{ old($polje, $ovca?->$polje) }}" data-roditelj="{{ $spolId[$spol] }}">
                    <div class="list-group position-absolute w-100 shadow d-none" style="z-index: 1000; max-height: 260px; overflow-y: auto;"></div>
                </div>
                @error($polje)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        @endforeach
        @include('ovca._izbor', ['polje' => 'porijeklo', 'natpis' => 'Porijeklo', 'opcije' => $porijekla, 'kljuc' => 'id_porijeklo'])
        @include('ovca._izbor', ['polje' => 'vrsta', 'natpis' => 'Vrsta', 'opcije' => $vrste, 'kljuc' => 'id_vrsta'])
        @include('ovca._izbor', ['polje' => 'grupa', 'natpis' => 'Grupa', 'opcije' => $grupe, 'kljuc' => 'id_grupa'])
    </div></div>
</div>

<div class="panel mb-3">
    <div class="panel-naslov"><h2>{{ $janje ? 'Zabilješka' : 'Janjenja i zabilješka' }}</h2></div>
    <div class="panel-tijelo"><div class="row g-3">
        @unless($janje)
            @include('ovca._unos', ['polje' => 'broj_janjenja', 'natpis' => 'Broj janjenja', 'tip' => 'number', 'vrijednost' => $ovca?->broj_janjenja, 'atributi' => ['min' => 0]])
            @include('ovca._unos', ['polje' => 'datumi_janjenja', 'natpis' => 'Datum zadnjeg janjenja', 'tip' => 'date', 'vrijednost' => $ovca?->datumi_janjenja?->format('Y-m-d'), 'atributi' => ['max' => $danas]])
        @endunless
        <div class="col-12">
            <label class="form-label" for="f-zabiljeska">Zabilješka</label>
            <textarea name="zabiljeska" id="f-zabiljeska" rows="2" maxlength="255"
                      class="form-control @error('zabiljeska') is-invalid @enderror">{{ old('zabiljeska', $ovca?->zabiljeska) }}</textarea>
            @error('zabiljeska')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div></div>
</div>

@push('scripts')
<script>
(function () {
    // ── Tor prema štali ──
    const torovi = @json($toriJson);
    const stala = document.getElementById('f-stala');
    const tor = document.getElementById('f-tor');

    function popuniTorove(izabran) {
        tor.innerHTML = '<option value="">Nije upisano</option>';
        torovi.forEach(t => {
            const nijeTu = stala.value && String(t.stala) !== stala.value;
            // Upisani tor ostaje vidljiv i kad ne pripada štali, da se ne izgubi bez znanja
            if (nijeTu && String(t.id) !== izabran) return;
            const naziv = !stala.value || nijeTu ? t.naziv + ' (' + (t.stala_naziv || 'bez štale') + ')' : t.naziv;
            tor.add(new Option(naziv, t.id, false, String(t.id) === izabran));
        });
    }
    popuniTorove(@json($izabraniTor));
    stala.addEventListener('change', () => popuniTorove(''));
    tor.addEventListener('change', () => {
        const t = torovi.find(x => String(x.id) === tor.value);
        if (t && !stala.value && t.stala) { stala.value = String(t.stala); popuniTorove(String(t.id)); }
    });

    // ── Čitač na kraju šalje Enter: ne smije snimiti nedovršenu formu ──
    document.getElementById('formaOvce').addEventListener('keydown', e => {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault();
    });

    // ── Majka i otac: prijedlozi dok se kuca ──
    document.querySelectorAll('[data-roditelj]').forEach(polje => {
        const lista = polje.nextElementSibling;
        let tajmer = null, zadnji = 0;
        const zatvori = () => { zadnji++; clearTimeout(tajmer); lista.classList.add('d-none'); };

        function trazi() {
            const q = polje.value.trim(), broj = ++zadnji;
            const upit = new URLSearchParams({ q });
            if (polje.dataset.roditelj) upit.set('spol', polje.dataset.roditelj);
            fetch(@json(route('ovca.autocomplete')) + '?' + upit, { headers: { Accept: 'application/json' } })
                .then(r => r.ok ? r.json() : [])
                .catch(() => [])
                .then(ovce => {
                    if (broj !== zadnji) return; // stigao je odgovor na stariji unos
                    lista.innerHTML = '';
                    ovce.forEach(o => {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'list-group-item list-group-item-action';
                        b.textContent = o.label;
                        b.addEventListener('click', () => { polje.value = o.cips; zatvori(); polje.focus(); });
                        lista.appendChild(b);
                    });
                    lista.classList.toggle('d-none', !ovce.length);
                });
        }
        polje.addEventListener('input', () => {
            zatvori();
            if (polje.value.trim()) tajmer = setTimeout(trazi, 300);
        });
        polje.parentElement.addEventListener('keydown', e => { if (e.key === 'Escape') { zatvori(); polje.focus(); } });
        polje.parentElement.addEventListener('focusout', e => { if (e.relatedTarget && !polje.parentElement.contains(e.relatedTarget)) zatvori(); });
        document.addEventListener('click', e => { if (!polje.parentElement.contains(e.target)) zatvori(); });
    });

    // ── Privremeni broj za janje ──
    const dugme = document.getElementById('btnPrivremeniCips');
    dugme?.addEventListener('click', () => {
        const greska = document.getElementById('greskaCips');
        dugme.disabled = true;
        greska.classList.add('d-none');
        fetch(@json(route('ovca.privremeni.cips')), { headers: { Accept: 'application/json' } })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(d => { document.getElementById('f-cips').value = d.cips; })
            .catch(() => greska.classList.remove('d-none'))
            .finally(() => { dugme.disabled = false; });
    });
})();
</script>
@endpush
