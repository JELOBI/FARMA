@extends('layouts.app')

@section('title', 'Uginuće')

@include('stala._stil')

@php
    $datum     = old('datum', today()->toDateString());
    $brzoDatum = $datum === today()->toDateString() ? 'danas' : ($datum === today()->subDay()->toDateString() ? 'jucer' : 'drugi');
@endphp

@section('content')
<div class="stala-wrap">
    <a href="{{ route('stala.index') }}" class="stala-nazad"><i class="bi bi-arrow-left me-1"></i>Štala</a>
    <h1 class="h2 fw-bold mb-3">Uginuće</h1>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Nije sačuvano:</strong>
            <ul class="mb-0 ps-3">@foreach($errors->all() as $g)<li>{{ $g }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('stala.uginuce.snimi') }}" id="formaUginuce" novalidate>
        @csrf
        <input type="hidden" name="cips" id="cips" value="{{ $ovca['cips'] ?? '' }}">

        {{-- 1. Koja životinja --}}
        <section class="stala-kartica">
            <h2>Koja životinja?</h2>

            <div id="odabrana" class="{{ $ovca ? '' : 'd-none' }}">
                <div class="ovca-kartica crvena mb-2">
                    <i class="bi bi-check-circle-fill ikona" aria-hidden="true"></i>
                    <div class="flex-grow-1">
                        <div class="fw-bold" id="odabranaNaslov">{{ $ovca['cips'] ?? '' }}</div>
                        <div class="small text-muted" id="odabranaOpis">{{ $ovca ? trim(($ovca['interni_broj'] ? 'Markica ' . $ovca['interni_broj'] . ' · ' : '') . ($ovca['spol'] ?? '') . ' · ' . ($ovca['stala'] ?? '')) : '' }}</div>
                    </div>
                    <button type="button" class="btn btn-outline-secondary" id="promijeni" style="min-height:44px;">Promijeni</button>
                </div>
            </div>

            <div id="trazi" class="{{ $ovca ? 'd-none' : '' }}">
                <button type="button" class="btn btn-success btn-veliko w-100 mb-2" id="skeniraj">
                    <i class="bi bi-camera me-1"></i>Slikaj / skeniraj markicu
                </button>

                <label for="unos" class="form-label small text-muted mb-1">ili ukucaj zadnjih 5 cifara / broj ovce</label>
                <div class="input-group mb-3">
                    <input type="search" id="unos" class="form-control polje-veliko" autocomplete="off" enterkeyhint="search">
                    <button type="button" class="btn btn-outline-success px-3" id="traziDugme" aria-label="Traži"><i class="bi bi-search"></i></button>
                </div>

                <div class="small fw-semibold mb-1">Janje: dodirni boju markice i upiši broj</div>
                <div class="boje mb-3">
                    @foreach($boje as $naziv => $hex)
                        <input type="radio" class="btn-check" name="trazi_boja" id="tBoja{{ $loop->index }}" value="{{ $naziv }}">
                        <label class="boja-krug" for="tBoja{{ $loop->index }}" style="background: {{ $hex }}" title="{{ ucfirst(mb_strtolower($naziv)) }}">
                            <span class="visually-hidden">{{ $naziv }}</span>
                        </label>
                    @endforeach
                    <input type="text" inputmode="numeric" id="tBroj" class="form-control broj-markice" placeholder="Broj" aria-label="Broj na markici janjeta" autocomplete="off">
                    <button type="button" class="btn btn-outline-success btn-veliko" id="tTrazi">Traži</button>
                </div>

                <button type="button" class="btn btn-link veza-zelena p-0 mb-2" id="poMajciOtvori">Janje nema markicu? Traži po majci</button>
                <div id="poMajci" class="d-none mb-2">
                    <label for="majkaUnos" class="form-label small text-muted mb-1">Broj majke</label>
                    <div class="input-group">
                        <input type="search" id="majkaUnos" class="form-control polje-veliko" autocomplete="off" enterkeyhint="search">
                        <button type="button" class="btn btn-outline-success px-3" id="majkaTrazi" aria-label="Traži janjad majke"><i class="bi bi-search"></i></button>
                    </div>
                </div>

                <div id="rezultati" class="d-grid gap-2"></div>
            </div>
        </section>

        {{-- 2. Kada --}}
        <section class="stala-kartica">
            <h2>Kada?</h2>
            <input type="hidden" name="datum" id="datum" value="{{ $datum }}">
            <div class="izbori" style="--kolona: 3">
                <input type="radio" class="btn-check" name="datum_brzo" id="dDanas" value="{{ today()->toDateString() }}" @checked($brzoDatum === 'danas')>
                <label class="btn btn-outline-danger" for="dDanas">Danas</label>
                <input type="radio" class="btn-check" name="datum_brzo" id="dJucer" value="{{ today()->subDay()->toDateString() }}" @checked($brzoDatum === 'jucer')>
                <label class="btn btn-outline-danger" for="dJucer">Jučer</label>
                <input type="radio" class="btn-check" name="datum_brzo" id="dDrugi" value="drugi" @checked($brzoDatum === 'drugi')>
                <label class="btn btn-outline-danger" for="dDrugi">Datum…</label>
            </div>
            <input type="date" id="datumDrugi" class="form-control polje-veliko mt-2 {{ $brzoDatum === 'drugi' ? '' : 'd-none' }}"
                   value="{{ $datum }}" max="{{ today()->toDateString() }}" min="{{ today()->subDays($unazadDana)->toDateString() }}" aria-label="Datum uginuća">
        </section>

        {{-- 3. Težina --}}
        <section class="stala-kartica">
            <h2>Težina (kg) <small>ako je vagano</small></h2>
            <input type="text" inputmode="decimal" name="tezina" id="tezina" class="form-control polje-veliko"
                   value="{{ str_replace('.', ',', (string) old('tezina')) }}" placeholder="npr. 4,5" aria-label="Težina uginule životinje u kilogramima" autocomplete="off" style="max-width: 10rem;">
        </section>

        {{-- 4. Uzrok --}}
        <section class="stala-kartica">
            <h2>Uzrok <small>nije obavezno</small></h2>
            <div class="izbori-red mb-3">
                @foreach($uzroci as $kljuc => $naziv)
                    <input type="radio" class="btn-check" name="uzrok" id="uzrok_{{ $kljuc }}" value="{{ $kljuc }}" @checked(old('uzrok') === $kljuc)>
                    <label class="btn btn-outline-danger" for="uzrok_{{ $kljuc }}">{{ $naziv }}</label>
                @endforeach
            </div>
            <label for="napomena" class="form-label small text-muted mb-1">Napomena</label>
            <textarea name="napomena" id="napomena" rows="2" class="form-control" maxlength="255">{{ old('napomena') }}</textarea>
        </section>

        <div class="alert alert-danger d-none" id="greske" role="alert" style="white-space: pre-line;"></div>
        <button type="submit" class="btn btn-danger btn-sacuvaj" id="sacuvaj" style="background:#9b1c1c;border-color:#9b1c1c;">Potvrdi uginuće</button>
    </form>
</div>
@endsection

@push('scripts')
@include('partials.skener-js')
<script>
(function () {
    const $ = id => document.getElementById(id);
    const URL_JANJAD_MAJKE = @json(route('stala.api.janjad-majke'));
    const esc = FarmaSkener.esc;

    let potraga = 0; // zakašnjeli odgovor ne smije izabrati pogrešnu životinju
    const poruka = html => { $('rezultati').innerHTML = '<div class="alert alert-warning py-2 mb-0">' + html + '</div>'; FarmaSkener.signal('greska'); };

    function izaberi(o) {
        potraga++;
        if (!o.u_stadu) return poruka('<b>' + esc(o.naziv || o.cips) + '</b> više nije u stadu (' + esc(o.izlazak || 'izašla') + ').');
        $('cips').value = o.cips;
        $('odabranaNaslov').textContent = o.naziv || o.cips;
        $('odabranaOpis').textContent = [o.naziv ? o.cips : null, o.interni_broj && !o.naziv ? 'Markica ' + o.interni_broj : null, o.spol, o.stala]
            .filter(Boolean).join(' · ');
        $('rezultati').innerHTML = '';
        $('odabrana').classList.remove('d-none');
        $('trazi').classList.add('d-none');
        FarmaSkener.signal('ok');
    }

    function prikazi(lista, prazno) {
        const box = $('rezultati');
        if (lista.length === 1) return izaberi(lista[0]);
        if (!lista.length) return poruka(prazno);
        box.innerHTML = '<div class="small text-muted">Pronađeno više. Izaberi pravu:</div>';
        lista.forEach(o => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-light border kandidat';
            b.innerHTML = '<b>' + esc(o.naziv || o.cips) + '</b><br><span class="small text-muted">' +
                (o.datum_rodjenja ? 'rođeno ' + esc(o.datum_rodjenja) + ' · ' : '') + FarmaSkener.opisOvce(o) + '</span>';
            b.addEventListener('click', () => izaberi(o));
            box.appendChild(b);
        });
    }

    async function dohvati(upit, prazno) {
        const moja = ++potraga;
        let lista;
        try { lista = await upit(); } catch (e) { lista = null; }
        if (moja !== potraga) return;
        lista ? prikazi(lista, prazno) : poruka('Nema veze sa serverom. Provjeri internet i pokušaj ponovo.');
    }

    function trazi(q) {
        q = (q || '').trim();
        if (!q) return;
        $('rezultati').innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Tražim…</div>';
        dohvati(() => FarmaSkener.kandidati(q), 'Nije pronađeno „' + esc(q) + '“. Provjeri broj.');
    }

    function traziPoMajci(q) {
        q = (q || '').trim();
        if (!q) return;
        $('rezultati').innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Tražim janjad…</div>';
        dohvati(async () => {
            const res = await fetch(URL_JANJAD_MAJKE + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
            return res.ok ? res.json() : [];
        }, 'Majka „' + esc(q) + '“ nema janjadi u stadu.');
    }

    $('traziDugme').addEventListener('click', () => trazi($('unos').value));
    $('unos').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); trazi($('unos').value); } });
    $('skeniraj').addEventListener('click', () => {
        if (!FarmaBarkod.podrzano) { $('unos').focus(); return; }
        FarmaBarkod.otvori(upit => { $('unos').value = upit; trazi(upit); });
    });

    function traziMarkicu() {
        const boja = document.querySelector('input[name=trazi_boja]:checked');
        const broj = $('tBroj').value.trim();
        if (!broj) { $('tBroj').focus(); return; }
        trazi(broj + (boja ? ' ' + boja.value : ''));
    }
    $('tTrazi').addEventListener('click', traziMarkicu);
    $('tBroj').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); traziMarkicu(); } });

    $('poMajciOtvori').addEventListener('click', () => { $('poMajci').classList.toggle('d-none'); $('majkaUnos').focus(); });
    $('majkaTrazi').addEventListener('click', () => traziPoMajci($('majkaUnos').value));
    $('majkaUnos').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); traziPoMajci($('majkaUnos').value); } });

    $('promijeni').addEventListener('click', () => {
        $('cips').value = '';
        $('odabrana').classList.add('d-none');
        $('trazi').classList.remove('d-none');
        $('unos').value = '';
        $('unos').focus();
    });

    document.querySelectorAll('input[name=datum_brzo]').forEach(r => r.addEventListener('change', () => {
        const drugi = r.value === 'drugi';
        $('datumDrugi').classList.toggle('d-none', !drugi);
        $('datum').value = drugi ? $('datumDrugi').value : r.value;
        if (drugi) $('datumDrugi').focus();
    }));
    $('datumDrugi').addEventListener('change', () => { $('datum').value = $('datumDrugi').value; });

    // Dodir na već izabran uzrok ga poništava (uzrok nije obavezan)
    document.querySelectorAll('input[name=uzrok]').forEach(r => {
        let bio = r.checked;
        r.addEventListener('click', () => { if (bio) { r.checked = false; } bio = r.checked; document.querySelectorAll('input[name=uzrok]').forEach(o => { if (o !== r) o.dispatchEvent(new Event('odznaci')); }); });
        r.addEventListener('odznaci', () => { bio = false; });
    });

    $('formaUginuce').addEventListener('submit', e => {
        const greske = [];
        if (!$('cips').value) greske.push('Prvo izaberi životinju (skeniraj ili ukucaj broj).');
        if (!$('datum').value) greske.push('Izaberi datum.');
        const kg = $('tezina').value.trim().replace(',', '.');
        if (kg && !(Number(kg) >= 0.3 && Number(kg) <= 300)) greske.push('Težina treba biti broj između 0,3 i 300 kg (npr. 4,5).');
        $('greske').textContent = greske.join('\n');
        $('greske').classList.toggle('d-none', !greske.length);
        if (greske.length) {
            e.preventDefault();
            FarmaSkener.signal('greska');
            $('greske').scrollIntoView({ block: 'center' });
            return;
        }
        $('sacuvaj').disabled = true;
    });

    // Čitač i tastatura na telefonu šalju Enter: ne smije sačuvati nedovršen unos
    $('formaUginuce').addEventListener('keydown', e => {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); e.target.blur(); }
    });
    // Povratak na stranicu (dugme Nazad) ponovo uključuje dugme
    window.addEventListener('pageshow', () => { $('sacuvaj').disabled = false; });
})();
</script>
@endpush
