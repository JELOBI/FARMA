@extends('layouts.app')

@section('title', 'Novo janje')

@include('stala._stil')

@php
    $majkaNacin = old('majka', 'baza');
    $broj       = (int) old('broj', 1);
    $datum      = old('datum', today()->toDateString());
    $brzoDatum  = $datum === today()->toDateString() ? 'danas' : ($datum === today()->subDay()->toDateString() ? 'jucer' : 'drugi');
@endphp

@section('content')
<div class="stala-wrap">
    <a href="{{ route('stala.index') }}" class="stala-nazad"><i class="bi bi-arrow-left me-1"></i>Štala</a>
    <h1 class="h2 fw-bold mb-3">Novo janje</h1>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Nije sačuvano:</strong>
            <ul class="mb-0 ps-3">@foreach($errors->all() as $g)<li>{{ $g }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('stala.janje.snimi') }}" id="formaJanje" novalidate>
        @csrf
        <input type="hidden" name="majka" id="majkaNacin" value="{{ $majkaNacin }}">
        <input type="hidden" name="majka_cips" id="majkaCips" value="{{ $majka['cips'] ?? '' }}">

        {{-- 1. Majka --}}
        <section class="stala-kartica">
            <h2>Majka</h2>

            <div id="majkaOdabrana" class="{{ $majka ? '' : 'd-none' }}">
                <div class="ovca-kartica mb-2">
                    <i class="bi bi-check-circle-fill ikona" aria-hidden="true"></i>
                    <div class="flex-grow-1">
                        <div class="fw-bold" id="majkaNaslov">{{ $majka['cips'] ?? '' }}</div>
                        <div class="small text-muted" id="majkaOpis">{{ $majka ? trim(($majka['interni_broj'] ? 'Interni ' . $majka['interni_broj'] . ' · ' : '') . ($majka['stala'] ?? '')) : '' }}</div>
                    </div>
                    <button type="button" class="btn btn-outline-secondary" id="majkaPromijeni" style="min-height:44px;">Promijeni</button>
                </div>
            </div>

            <div id="majkaTrazi" class="{{ $majka || $majkaNacin !== 'baza' ? 'd-none' : '' }}">
                <button type="button" class="btn btn-success btn-veliko w-100 mb-2" id="majkaSkeniraj">
                    <i class="bi bi-camera me-1"></i>Slikaj / skeniraj markicu
                </button>
                <label for="majkaUnos" class="form-label small text-muted mb-1">ili ukucaj zadnjih 5 cifara / interni broj</label>
                <div class="input-group mb-2">
                    <input type="search" id="majkaUnos" class="form-control polje-veliko" autocomplete="off" enterkeyhint="search">
                    <button type="button" class="btn btn-outline-success px-3" id="majkaTraziDugme" aria-label="Traži majku"><i class="bi bi-search"></i></button>
                </div>
                <div id="majkaRezultati" class="d-grid gap-2 mb-2"></div>
            </div>

            <div id="majkaNijeUBazi" class="{{ $majkaNacin === 'nije_u_bazi' ? '' : 'd-none' }} mb-2">
                <label for="majkaBroj" class="form-label fw-semibold mb-1">Broj majke (nije u bazi)</label>
                <input type="text" name="majka_broj" id="majkaBroj" class="form-control polje-veliko" value="{{ old('majka_broj') }}" autocomplete="off">
            </div>
            <div id="majkaNepoznataTekst" class="{{ $majkaNacin === 'nepoznata' ? '' : 'd-none' }} text-muted mb-2">
                Janje se upisuje bez majke.
            </div>

            <div class="izbori" id="majkaDugmad">
                <button type="button" class="btn btn-outline-secondary {{ $majkaNacin === 'nije_u_bazi' ? 'active' : '' }}" data-majka="nije_u_bazi">Nije u bazi</button>
                <button type="button" class="btn btn-outline-secondary {{ $majkaNacin === 'nepoznata' ? 'active' : '' }}" data-majka="nepoznata">Nepoznata</button>
            </div>
        </section>

        {{-- 2. Otac --}}
        <section class="stala-kartica">
            <h2>Otac <small>nije obavezno</small></h2>
            <div class="input-group">
                <input type="text" name="otac" id="otac" class="form-control polje-veliko" list="oceviLista"
                       value="{{ old('otac') }}" placeholder="Broj ovna" autocomplete="off">
                <button type="button" class="btn btn-outline-secondary px-3" id="otacNepoznat">Nepoznat</button>
            </div>
            <datalist id="oceviLista"></datalist>
        </section>

        {{-- 3. Koliko janjadi --}}
        <section class="stala-kartica">
            <h2>Koliko janjadi?</h2>
            <div class="izbori" style="--kolona: 3">
                @for($n = 1; $n <= $maxJanjadi; $n++)
                    <input type="radio" class="btn-check" name="broj" id="broj{{ $n }}" value="{{ $n }}" @checked($broj === $n)>
                    <label class="btn btn-outline-success fs-3" for="broj{{ $n }}">{{ $n }}</label>
                @endfor
            </div>
        </section>

        {{-- 4. Svako janje --}}
        @for($i = 0; $i < $maxJanjadi; $i++)
            @php
                $spol = old("janjad.$i.spol");
                $zivo = old("janjad.$i.zivo", '1');
                $boja = old("janjad.$i.boja");
            @endphp
            <section class="stala-kartica janje-kartica {{ $i < $broj ? '' : 'd-none' }}" data-i="{{ $i }}">
                <h2>Janje {{ $i + 1 }}</h2>
                <div class="izbori mb-2">
                    <input type="radio" class="btn-check" name="janjad[{{ $i }}][spol]" id="spolM{{ $i }}" value="M" @checked($spol === 'M')>
                    <label class="btn btn-outline-success" for="spolM{{ $i }}">Muško</label>
                    <input type="radio" class="btn-check" name="janjad[{{ $i }}][spol]" id="spolZ{{ $i }}" value="Z" @checked($spol === 'Z')>
                    <label class="btn btn-outline-success" for="spolZ{{ $i }}">Žensko</label>
                    <input type="radio" class="btn-check zivo" name="janjad[{{ $i }}][zivo]" id="zivo{{ $i }}" value="1" @checked($zivo === '1')>
                    <label class="btn btn-outline-success" for="zivo{{ $i }}">Živo</label>
                    <input type="radio" class="btn-check zivo" name="janjad[{{ $i }}][zivo]" id="mrtvo{{ $i }}" value="0" @checked($zivo === '0')>
                    <label class="btn btn-outline-danger" for="mrtvo{{ $i }}">Mrtvo rođeno</label>
                </div>
                <div class="markica {{ $zivo === '0' ? 'd-none' : '' }}">
                    <div class="small text-muted mb-1">Markica: boja i broj</div>
                    <div class="boje">
                        @foreach($boje as $naziv => $hex)
                            <input type="radio" class="btn-check" name="janjad[{{ $i }}][boja]" id="boja{{ $i }}{{ $loop->index }}" value="{{ $naziv }}" @checked($boja === $naziv)>
                            <label class="boja-krug" for="boja{{ $i }}{{ $loop->index }}" style="background: {{ $hex }}" title="{{ ucfirst(mb_strtolower($naziv)) }}">
                                <span class="visually-hidden">{{ $naziv }}</span>
                            </label>
                        @endforeach
                        <input type="text" inputmode="numeric" name="janjad[{{ $i }}][broj]" class="form-control broj-markice"
                               value="{{ old("janjad.$i.broj") }}" aria-label="Broj na markici janjeta {{ $i + 1 }}" placeholder="Broj" autocomplete="off">
                    </div>
                    <label for="tezina{{ $i }}" class="small text-muted mt-3 mb-1 d-block">Težina (kg), ako je vagano</label>
                    <input type="text" inputmode="decimal" name="janjad[{{ $i }}][tezina]" id="tezina{{ $i }}" class="form-control polje-veliko tezina"
                           value="{{ str_replace('.', ',', (string) old("janjad.$i.tezina")) }}" placeholder="npr. 4,5" autocomplete="off" style="max-width: 10rem;">
                </div>
            </section>
        @endfor

        {{-- 5. Kada i gdje --}}
        <section class="stala-kartica">
            <h2>Kada i gdje?</h2>
            <input type="hidden" name="datum" id="datum" value="{{ $datum }}">
            <div class="izbori mb-2" style="--kolona: 3">
                <input type="radio" class="btn-check" name="datum_brzo" id="dDanas" value="{{ today()->toDateString() }}" @checked($brzoDatum === 'danas')>
                <label class="btn btn-outline-success" for="dDanas">Danas</label>
                <input type="radio" class="btn-check" name="datum_brzo" id="dJucer" value="{{ today()->subDay()->toDateString() }}" @checked($brzoDatum === 'jucer')>
                <label class="btn btn-outline-success" for="dJucer">Jučer</label>
                <input type="radio" class="btn-check" name="datum_brzo" id="dDrugi" value="drugi" @checked($brzoDatum === 'drugi')>
                <label class="btn btn-outline-success" for="dDrugi">Datum…</label>
            </div>
            <input type="date" id="datumDrugi" class="form-control polje-veliko mb-3 {{ $brzoDatum === 'drugi' ? '' : 'd-none' }}"
                   value="{{ $datum }}" max="{{ today()->toDateString() }}" min="{{ today()->subDays($unazadDana)->toDateString() }}" aria-label="Datum rođenja">

            <label for="stala" class="form-label fw-semibold mb-1">Štala</label>
            <select name="stala" id="stala" class="form-select polje-veliko">
                <option value="">Izaberi</option>
                @foreach($stale as $s)
                    <option value="{{ $s->id_stala }}" @selected((string) old('stala', $majka['id_stala'] ?? '') === (string) $s->id_stala)>{{ $s->naziv }}</option>
                @endforeach
            </select>
            <div class="small text-muted mt-1" id="stalaNapomena">{{ $majka ? 'Uzeto od majke. Promijeni ako treba.' : '' }}</div>

            <label for="tor" class="form-label fw-semibold mb-1 mt-3">Tor</label>
            <select name="tor" id="tor" class="form-select polje-veliko" data-izabran="{{ old('tor', $majka['id_tor'] ?? '') }}">
                <option value="">Izaberi</option>
                @foreach($torovi as $t)
                    <option value="{{ $t->id_tor }}" data-stala="{{ $t->id_stala }}">{{ $t->naziv }}</option>
                @endforeach
            </select>
            <div class="small text-danger mt-1 d-none" id="nemaTorova">Ova štala nema unesenih torova. Javi administratoru.</div>
        </section>

        <div class="alert alert-danger d-none" id="greske" role="alert" style="white-space: pre-line;"></div>
        <button type="submit" class="btn btn-success btn-sacuvaj" id="sacuvaj">Sačuvaj janje</button>
    </form>
</div>
@endsection

@push('scripts')
@include('partials.skener-js')
<script>
(function () {
    const $ = id => document.getElementById(id);
    const forma = $('formaJanje');
    const URL_OCEVI = @json(route('ovca.autocomplete'));
    const SPOL_M = @json(\App\Support\Sifarnik::spolId('M'));
    const MUSKI = @json($muski);

    // ── Majka ───────────────────────────────────────────────────────────
    let potraga = 0; // zakašnjeli odgovor ne smije promijeniti ono što je radnik u međuvremenu izabrao
    const poruka = html => { $('majkaRezultati').innerHTML = '<div class="alert alert-warning py-2 mb-0">' + html + '</div>'; FarmaSkener.signal('greska'); };

    function postaviNacin(nacin) {
        potraga++;
        $('majkaNacin').value = nacin;
        const izBaze = nacin === 'baza';
        if (!izBaze) $('majkaCips').value = '';
        $('majkaOdabrana').classList.toggle('d-none', !(izBaze && $('majkaCips').value));
        $('majkaTrazi').classList.toggle('d-none', !(izBaze && !$('majkaCips').value));
        $('majkaNijeUBazi').classList.toggle('d-none', nacin !== 'nije_u_bazi');
        $('majkaNepoznataTekst').classList.toggle('d-none', nacin !== 'nepoznata');
        document.querySelectorAll('[data-majka]').forEach(b => b.classList.toggle('active', b.dataset.majka === nacin));
        if (nacin === 'nije_u_bazi') $('majkaBroj').focus();
    }

    function izaberiMajku(o) {
        if (MUSKI && o.spol === MUSKI) return poruka('<b>' + FarmaSkener.esc(o.cips) + '</b> je muško i ne može biti majka. Provjeri broj.');
        $('majkaCips').value = o.cips;
        $('majkaNaslov').textContent = o.cips;
        $('majkaOpis').textContent = [o.interni_broj ? 'Interni ' + o.interni_broj : null, o.stala, o.u_stadu ? null : (o.izlazak || 'nije u stadu')].filter(Boolean).join(' · ');
        $('majkaRezultati').innerHTML = '';
        if (o.id_stala) {
            $('stala').value = o.id_stala;
            $('stalaNapomena').textContent = 'Uzeto od majke. Promijeni ako treba.';
            filtrirajTorove(o.id_tor);
        }
        postaviNacin('baza');
        FarmaSkener.signal('ok');
    }

    async function traziMajku(q) {
        q = (q || '').trim();
        if (!q) return;
        const moja = ++potraga;
        const box = $('majkaRezultati');
        box.innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Tražim…</div>';
        let lista;
        try { lista = await FarmaSkener.kandidati(q); } catch (e) { lista = null; }
        if (moja !== potraga) return;
        if (!lista) return poruka('Nema veze sa serverom. Provjeri internet i pokušaj ponovo.');
        if (lista.length === 1) return izaberiMajku(lista[0]);
        if (!lista.length) {
            return poruka('Nije pronađena ovca „' + FarmaSkener.esc(q) + '“. Provjeri broj ili izaberi <b>Nije u bazi</b>.');
        }
        box.innerHTML = '<div class="small text-muted">Pronađeno više. Izaberi pravu:</div>';
        lista.forEach(o => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-light border kandidat';
            b.innerHTML = '<b>' + FarmaSkener.esc(o.cips) + '</b><br><span class="small text-muted">' + FarmaSkener.opisOvce(o) + '</span>';
            b.addEventListener('click', () => izaberiMajku(o));
            box.appendChild(b);
        });
    }

    $('majkaTraziDugme').addEventListener('click', () => traziMajku($('majkaUnos').value));
    $('majkaUnos').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); traziMajku($('majkaUnos').value); } });
    $('majkaSkeniraj').addEventListener('click', () => {
        if (!FarmaBarkod.podrzano) { $('majkaUnos').focus(); return; }
        FarmaBarkod.otvori(upit => { $('majkaUnos').value = upit; traziMajku(upit); });
    });
    $('majkaPromijeni').addEventListener('click', () => {
        $('majkaCips').value = '';
        postaviNacin('baza');
        $('majkaUnos').value = '';
        $('majkaUnos').focus();
    });
    document.querySelectorAll('[data-majka]').forEach(b => b.addEventListener('click', () => {
        // Drugi dodir na isto dugme vraća na traženje u bazi
        postaviNacin($('majkaNacin').value === b.dataset.majka ? 'baza' : b.dataset.majka);
    }));

    // ── Otac: prijedlozi ovnova dok se kuca ──────────────────────────────
    let tajmerOtac = null, redniOtac = 0;
    $('otac').addEventListener('input', () => {
        clearTimeout(tajmerOtac);
        const moj = ++redniOtac;
        const q = $('otac').value.trim();
        if (q.length < 2) return;
        tajmerOtac = setTimeout(async () => {
            let res;
            try { res = await fetch(URL_OCEVI + '?q=' + encodeURIComponent(q) + (SPOL_M ? '&spol=' + SPOL_M : ''), { headers: { Accept: 'application/json' } }); } catch (e) { return; } // samo prijedlozi
            if (!res.ok) return;
            const lista = await res.json();
            if (moj !== redniOtac) return;
            $('oceviLista').innerHTML = lista.map(o => '<option value="' + FarmaSkener.esc(o.cips) + '">' + FarmaSkener.esc(o.label) + '</option>').join('');
        }, 250);
    });
    $('otacNepoznat').addEventListener('click', () => { $('otac').value = ''; });

    // ── Broj janjadi i kartice ──────────────────────────────────────────
    function osvjeziJanjad() {
        const broj = parseInt(forma.querySelector('input[name=broj]:checked')?.value || '1', 10);
        let zivih = 0;
        document.querySelectorAll('.janje-kartica').forEach(k => {
            const vidljiva = parseInt(k.dataset.i, 10) < broj;
            k.classList.toggle('d-none', !vidljiva);
            // Skrivene kartice se ne šalju
            k.querySelectorAll('input').forEach(inp => inp.disabled = !vidljiva);
            const zivo = k.querySelector('input.zivo:checked')?.value !== '0';
            k.querySelector('.markica').classList.toggle('d-none', !zivo);
            if (vidljiva && zivo) zivih++;
        });
        const rijec = broj === 1 ? 'janje' : (broj <= 4 ? 'janjeta' : 'janjadi');
        $('sacuvaj').textContent = 'Sačuvaj ' + broj + ' ' + rijec + (zivih < broj ? ' (' + (broj - zivih) + ' mrtvo)' : '');
    }
    forma.querySelectorAll('input[name=broj], input.zivo').forEach(r => r.addEventListener('change', osvjeziJanjad));

    // ── Tor: samo torovi izabrane štale ─────────────────────────────────
    const sviTorovi = Array.from($('tor').options).filter(o => o.value);
    function filtrirajTorove(izabrani) {
        const stala = $('stala').value;
        const sel = $('tor');
        const prije = izabrani !== undefined ? String(izabrani ?? '') : sel.value;
        sel.innerHTML = '<option value="">Izaberi</option>';
        const uStali = sviTorovi.filter(o => o.dataset.stala === stala);
        uStali.forEach(o => sel.appendChild(o));
        sel.value = uStali.some(o => o.value === prije) ? prije : (uStali.length === 1 ? uStali[0].value : '');
        $('nemaTorova').classList.toggle('d-none', !stala || uStali.length > 0);
    }
    $('stala').addEventListener('change', () => { $('stalaNapomena').textContent = ''; filtrirajTorove(''); });
    filtrirajTorove($('tor').dataset.izabran);

    // ── Datum ────────────────────────────────────────────────────────────
    forma.querySelectorAll('input[name=datum_brzo]').forEach(r => r.addEventListener('change', () => {
        const drugi = r.value === 'drugi';
        $('datumDrugi').classList.toggle('d-none', !drugi);
        $('datum').value = drugi ? $('datumDrugi').value : r.value;
        if (drugi) $('datumDrugi').focus();
    }));
    $('datumDrugi').addEventListener('change', () => { $('datum').value = $('datumDrugi').value; });

    // ── Slanje: osnovne provjere da radnik odmah vidi šta fali ──────────
    forma.addEventListener('submit', e => {
        const greske = [];
        const nacin = $('majkaNacin').value;
        if (nacin === 'baza' && !$('majkaCips').value) greske.push('Izaberi majku, ili dodirni „Nije u bazi“ ili „Nepoznata“.');
        if (nacin === 'nije_u_bazi' && !$('majkaBroj').value.trim()) greske.push('Upiši broj majke.');
        document.querySelectorAll('.janje-kartica:not(.d-none)').forEach(k => {
            const n = parseInt(k.dataset.i, 10) + 1;
            if (!k.querySelector('input[name$="[spol]"]:checked')) greske.push('Janje ' + n + ': izaberi muško ili žensko.');
            const zivo = k.querySelector('input.zivo:checked')?.value !== '0';
            if (zivo && !k.querySelector('input[name$="[broj]"]').value.trim()) greske.push('Janje ' + n + ': upiši broj sa markice.');
            const kg = k.querySelector('input.tezina').value.trim().replace(',', '.');
            if (zivo && kg && !(Number(kg) >= 0.3 && Number(kg) <= 20)) greske.push('Janje ' + n + ': težina treba biti broj između 0,3 i 20 kg (npr. 4,5).');
        });
        if (!$('datum').value) greske.push('Izaberi datum.');
        if (!$('stala').value) greske.push('Izaberi štalu.');
        else if (!$('tor').value) greske.push('Izaberi tor.');
        $('greske').textContent = greske.join('\n');
        $('greske').classList.toggle('d-none', !greske.length);
        if (greske.length) {
            e.preventDefault();
            FarmaSkener.signal('greska');
            $('greske').scrollIntoView({ block: 'center' });
            return;
        }
        $('sacuvaj').disabled = true; // spriječi dvostruko slanje
    });

    // Čitač i tastatura na telefonu šalju Enter: ne smije sačuvati nedovršen unos
    forma.addEventListener('keydown', e => {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); e.target.blur(); }
    });
    // Povratak na stranicu (dugme Nazad) ponovo uključuje dugme
    window.addEventListener('pageshow', () => { $('sacuvaj').disabled = false; });

    osvjeziJanjad();
})();
</script>
@endpush
