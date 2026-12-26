@extends('layouts.app')

@section('title', 'Unos farme')

@include('stala._stil')

@php
    // Vrijednosti boja idu u dnevni CSV: ne mijenjati ih, mijenja se samo naziv na ekranu
    $boje = [
        'ZELENA' => ['Zelena', '#2f9a55'], 'CRVENA' => ['Crvena', '#c62828'], 'ZUTA' => ['Žuta', '#f2c230'],
        'PLAVA' => ['Plava', '#1e5fbf'], 'NARANDZASTA' => ['Narandžasta', '#ef7d22'],
    ];
@endphp

@section('content')
<div class="stala-wrap">

    <h1 class="h2 fw-bold mb-0">Unos farme</h1>
    <p class="text-muted">Ovi unosi idu u dnevni izvještaj, a ne na kartone ovaca.</p>

    <div class="alert alert-success d-none" id="sacuvano" role="status"></div>

    <form id="formaUnos" novalidate>
        <section class="stala-kartica">
            <h2>Štala</h2>
            <div class="izbori" style="--kolona: 4">
                @for($i = 1; $i <= $stajeCount; $i++)
                    <input type="radio" class="btn-check" name="staja" id="staja{{ $i }}" value="{{ $i }}">
                    <label class="btn btn-outline-success fs-4" for="staja{{ $i }}">{{ $i }}</label>
                @endfor
            </div>
        </section>

        <section class="stala-kartica">
            <h2>Status</h2>
            <div class="izbori">
                @foreach($statuses as $kod => $s)
                    <input type="radio" class="btn-check" name="status_kod" id="status{{ $kod }}" value="{{ $kod }}"
                           data-naziv="{{ $s['naziv'] }}" data-janje="{{ $s['is_new_lamb'] ? 1 : 0 }}" data-otac="{{ $s['requires_father'] ? 1 : 0 }}">
                    <label class="btn btn-outline-success" for="status{{ $kod }}">{{ $s['naziv'] }}</label>
                @endforeach
            </div>
        </section>

        <section class="stala-kartica d-none" data-dio="janje">
            <h2>Janje</h2>
            <div class="small text-muted mb-1">Markica: boja i broj</div>
            <div class="boje mb-3">
                @foreach($boje as $vrijednost => [$naziv, $hex])
                    <input type="radio" class="btn-check" name="boja" id="boja{{ $loop->index }}" value="{{ $vrijednost }}" data-naziv="{{ $naziv }}">
                    <label class="boja-krug" for="boja{{ $loop->index }}" style="background: {{ $hex }}" title="{{ $naziv }}"><span class="visually-hidden">{{ $naziv }}</span></label>
                @endforeach
                <input type="text" inputmode="numeric" name="interni_broj" class="form-control broj-markice" maxlength="20" placeholder="Broj" aria-label="Broj na markici" autocomplete="off">
            </div>
            <div class="izbori mb-3">
                <input type="radio" class="btn-check" name="gender" id="spolE" value="E" data-naziv="Muško">
                <label class="btn btn-outline-success" for="spolE">Muško</label>
                <input type="radio" class="btn-check" name="gender" id="spolR" value="R" data-naziv="Žensko">
                <label class="btn btn-outline-success" for="spolR">Žensko</label>
            </div>
            <label for="majka" class="form-label fw-semibold mb-1">Majka</label>
            <input type="text" name="mothers_id" id="majka" class="form-control polje-veliko" maxlength="20" placeholder="Interni broj ili CIPS" autocomplete="off">
        </section>

        <section class="stala-kartica d-none" data-dio="ovca">
            <h2>Ovca</h2>
            <label for="zadnjih5" class="form-label small text-muted mb-1">Zadnjih 5 cifara broja s markice</label>
            <input type="text" inputmode="numeric" name="zadnjih_5_brojeva_id" id="zadnjih5" class="form-control polje-veliko" placeholder="npr. 56313" autocomplete="off">
        </section>

        <section class="stala-kartica d-none" data-dio="otac">
            <h2>Otac</h2>
            <input type="text" name="fathers_id" class="form-control polje-veliko" maxlength="20" placeholder="Interni broj ili CIPS" aria-label="Broj oca" autocomplete="off">
        </section>

        <section class="stala-kartica">
            <h2>Ko unosi</h2>
            <label for="ime" class="form-label fw-semibold mb-1">Tvoje ime</label>
            <input type="text" name="entered_by" id="ime" class="form-control polje-veliko mb-3" maxlength="100" value="{{ auth()->user()?->name }}" autocomplete="name">
            <label for="napomena" class="form-label small text-muted mb-1">Napomena, nije obavezno</label>
            <textarea name="napomena" id="napomena" rows="2" class="form-control" maxlength="255"></textarea>
        </section>

        <div class="alert alert-danger d-none" id="greske" role="alert" style="white-space: pre-line;"></div>
        <button type="submit" class="btn btn-success btn-sacuvaj">Pregledaj unos</button>
    </form>

    <section class="stala-kartica d-none" id="provjera">
        <h2>Je li sve tačno?</h2>
        <div id="provjeraRedovi" class="mb-3"></div>
        <div class="alert alert-danger d-none" id="greskaSlanja" role="alert" style="white-space: pre-line;"></div>
        <div class="izbori">
            <button type="button" class="btn btn-outline-secondary" id="izmijeni">Izmijeni</button>
            <button type="button" class="btn btn-success" id="sacuvaj">Sačuvaj</button>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const $ = id => document.getElementById(id);
    const forma = $('formaUnos');
    const URL_UNOS = @json(route('farm.entry.store'));
    let token = document.querySelector('meta[name="csrf-token"]').content;

    const izabran = ime => forma.querySelector('input[name="' + ime + '"]:checked');
    const upis = ime => forma.elements[ime].value.trim();
    const pokazi = (el, tekst) => { el.textContent = tekst; el.classList.toggle('d-none', !tekst); };

    function osvjezi() {
        const s = izabran('status_kod');
        const vidi = { janje: s?.dataset.janje === '1', ovca: s?.dataset.janje === '0', otac: s?.dataset.otac === '1' };
        forma.querySelectorAll('[data-dio]').forEach(d => d.classList.toggle('d-none', !vidi[d.dataset.dio]));
    }
    forma.querySelectorAll('input[name=status_kod]').forEach(r => r.addEventListener('change', osvjezi));

    // Šalje se samo ono što se za izabrani status vidi na ekranu
    function podaci() {
        const s = izabran('status_kod');
        const p = { staja: izabran('staja')?.value, status_kod: s?.value, entered_by: upis('entered_by'), napomena: upis('napomena') };
        if (s?.dataset.janje === '1') Object.assign(p, { interni_broj: upis('interni_broj'), boja: izabran('boja')?.value, gender: izabran('gender')?.value, mothers_id: upis('mothers_id') });
        if (s?.dataset.janje === '0') p.zadnjih_5_brojeva_id = upis('zadnjih_5_brojeva_id');
        if (s?.dataset.otac === '1') p.fathers_id = upis('fathers_id');
        return p;
    }

    function provjeri(p) {
        const g = [];
        if (!p.staja) g.push('Izaberi štalu.');
        if (!p.status_kod) g.push('Izaberi status.');
        if ('gender' in p) {
            if (!p.boja) g.push('Izaberi boju markice.');
            if (!p.interni_broj) g.push('Upiši broj s markice.');
            if (!p.gender) g.push('Izaberi muško ili žensko.');
            if (!p.mothers_id) g.push('Upiši majku.');
        }
        if ('zadnjih_5_brojeva_id' in p && !/^\d{1,5}$/.test(p.zadnjih_5_brojeva_id)) g.push('Upiši zadnjih 5 cifara broja ovce.');
        if ('fathers_id' in p && !p.fathers_id) g.push('Upiši oca.');
        if (!p.entered_by) g.push('Upiši svoje ime.');
        return g;
    }

    forma.addEventListener('submit', e => {
        e.preventDefault();
        const p = podaci(), g = provjeri(p);
        pokazi($('sacuvano'), '');
        pokazi($('greske'), g.join('\n'));
        if (g.length) return $('greske').scrollIntoView({ block: 'center' });

        const redovi = [['Štala', p.staja], ['Status', izabran('status_kod').dataset.naziv]];
        if ('gender' in p) redovi.push(['Markica', p.interni_broj + ' ' + izabran('boja').dataset.naziv.toLowerCase()], ['Spol', izabran('gender').dataset.naziv], ['Majka', p.mothers_id]);
        else redovi.push(['Broj ovce', p.zadnjih_5_brojeva_id.padStart(5, '0')]);
        if (p.fathers_id) redovi.push(['Otac', p.fathers_id]);
        if (p.napomena) redovi.push(['Napomena', p.napomena]);
        redovi.push(['Unosi', p.entered_by]);

        $('provjeraRedovi').replaceChildren(...redovi.map(([naziv, tekst]) => {
            const red = document.createElement('div'), a = document.createElement('span'), b = document.createElement('strong');
            red.className = 'd-flex justify-content-between gap-3 py-2 border-bottom';
            a.className = 'text-muted';
            b.className = 'text-end text-break';
            a.textContent = naziv;
            b.textContent = tekst;
            red.append(a, b);
            return red;
        }));
        pokazi($('greskaSlanja'), '');
        prikaz(true);
    });

    function prikaz(provjera) {
        forma.classList.toggle('d-none', provjera);
        $('provjera').classList.toggle('d-none', !provjera);
        window.scrollTo(0, 0);
    }
    $('izmijeni').addEventListener('click', () => prikaz(false));

    const posalji = p => fetch(URL_UNOS, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify(p),
    });

    $('sacuvaj').addEventListener('click', async () => {
        const dugme = $('sacuvaj'), p = podaci();
        dugme.disabled = $('izmijeni').disabled = true;
        pokazi($('greskaSlanja'), '');
        try {
            let res = await posalji(p);
            if (res.status === 419) {
                // Stranica je dugo stajala otvorena: uzmi novi token i pošalji isti unos još jednom
                const html = await (await fetch(window.location.href)).text();
                token = new DOMParser().parseFromString(html, 'text/html').querySelector('meta[name="csrf-token"]')?.content || token;
                res = await posalji(p);
            }
            if (res.redirected) { // server šalje na prijavu
                pokazi($('greskaSlanja'), 'Nije sačuvano jer je prijava istekla. ');
                const veza = document.createElement('a');
                veza.href = @json(route('login'));
                veza.target = '_blank';
                veza.className = 'alert-link';
                veza.textContent = 'Prijavi se u novoj kartici';
                $('greskaSlanja').append(veza, ', pa se vrati ovdje i ponovo dodirni Sačuvaj.');
                dugme.disabled = $('izmijeni').disabled = false;
                return;
            }
            const odgovor = await res.json().catch(() => ({}));
            if (res.ok && odgovor.success) {
                const ime = p.entered_by;
                pokazi($('sacuvano'), 'Sačuvano: ' + Array.from($('provjeraRedovi').children).slice(0, 3).map(r => r.lastChild.textContent).join(' · ').replace(/^/, 'štala ') + '.');
                forma.reset();
                $('ime').value = ime; // ista osoba obično unosi više njih
                osvjezi();
                prikaz(false);
            } else {
                pokazi($('greskaSlanja'), odgovor.errors ? Object.values(odgovor.errors).flat().join('\n') : 'Nije sačuvano, greška na serveru. Pokušaj ponovo.');
            }
        } catch (e) {
            pokazi($('greskaSlanja'), 'Nije sačuvano. Provjeri internet i pokušaj ponovo.');
        }
        dugme.disabled = $('izmijeni').disabled = false;
    });

    osvjezi(); // preglednik poslije osvježavanja zna vratiti izabrani status
})();
</script>
@endpush
