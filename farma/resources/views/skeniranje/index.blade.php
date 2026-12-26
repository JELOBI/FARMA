@extends('layouts.app')

@section('title', 'Režim štale')

@push('styles')
<style>
    .akcija-btn { min-height: 92px; }
    .akcija-btn i { font-size: 1.8rem; display: block; }
    .akcija-btn.active { box-shadow: 0 0 0 3px #ffc107 inset; }
    #ekranSkeniranja .skener-status h5 { margin-bottom: .25rem; }
    .historija-stavka.ponisteno { opacity: .5; text-decoration: line-through; }
</style>
@endpush

@section('content')
<div class="container mt-3 mb-5" style="max-width: 760px;">

    {{-- ── Postavke ───────────────────────────────────────────────────── --}}
    <div id="ekranPostavke">
        <h4 class="mb-3"><i class="bi bi-upc-scan me-2 text-success"></i>Režim štale</h4>
        <p class="text-muted">Izaberite šta radite, pa skenirajte ovce jednu za drugom RFID čitačem,
            barkod markice kamerom (<i class="bi bi-camera"></i>) ili ukucajte zadnjih 5 cifara CIPS-a. Svako skeniranje se odmah upisuje i može se poništiti.</p>

        <div class="row g-2 mb-3" id="akcije">
            @foreach($akcije as $kljuc => $a)
                <div class="col-6 col-md-4">
                    <button type="button" class="btn btn-outline-success w-100 akcija-btn" data-akcija="{{ $kljuc }}">
                        <i class="bi {{ $a['ikona'] }}"></i>{{ $a['naziv'] }}
                    </button>
                </div>
            @endforeach
        </div>

        <div class="card card-farma mb-3 d-none" id="parametri">
            <div class="card-body">
                {{-- Datum (sve osim popisa i pregleda) --}}
                <div class="mb-3 param param-lijek param-premjestanje param-tezina param-parenje">
                    <label class="form-label fw-semibold">Datum</label>
                    <input type="date" class="form-control" id="pDatum" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}">
                </div>

                {{-- Lijek --}}
                <div class="mb-3 param param-lijek">
                    <label class="form-label fw-semibold">Lijek <span class="text-danger">*</span></label>
                    <select class="form-select" id="pLijek">
                        <option value="">— Odaberite lijek —</option>
                        @foreach($lijekovi as $l)
                            <option value="{{ $l->id_lijek }}">{{ $l->naziv }}@if($l->karenca_meso_dana) (karenca meso {{ $l->karenca_meso_dana }} d)@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3 param param-lijek">
                    <label class="form-label fw-semibold">Doza</label>
                    <input type="text" class="form-control" id="pDoza" placeholder="npr. 5 ml">
                </div>

                {{-- Štala / tor --}}
                <div class="row g-2 mb-3 param param-popis param-premjestanje">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Štala <span class="text-danger param param-premjestanje">*</span></label>
                        <select class="form-select" id="pStala">
                            <option value="">— Sve / odaberite —</option>
                            @foreach($stale as $s)
                                <option value="{{ $s->id_stala }}">{{ $s->naziv }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Tor</label>
                        <select class="form-select" id="pTor">
                            <option value="">— Bez tora / svi —</option>
                            @foreach($torovi as $t)
                                <option value="{{ $t->id_tor }}" data-stala="{{ $t->id_stala }}">{{ $t->naziv }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3 param param-popis">
                    @if(auth()->user()->isAdmin())
                        <button type="button" class="btn btn-outline-danger btn-sm" id="btnNoviPopis"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset: počni novi popis…</button>
                    @else
                        <div class="small text-muted">Skeniranjem se nastavlja postojeći popis. Novi popis (reset oznaka) može započeti samo administrator.</div>
                    @endif
                </div>

                {{-- Napomena --}}
                <div class="mb-3 param param-lijek param-premjestanje param-tezina param-parenje">
                    <label class="form-label fw-semibold">Napomena <small class="text-muted fw-normal">(za sve skenirane ovce)</small></label>
                    <input type="text" class="form-control" id="pNapomena" maxlength="255">
                </div>

                <button type="button" class="btn btn-success btn-lg w-100" id="btnPocni">
                    <i class="bi bi-play-fill me-1"></i>Počni skeniranje
                </button>
            </div>
        </div>
    </div>

    {{-- ── Skeniranje ─────────────────────────────────────────────────── --}}
    <div id="ekranSkeniranja" class="d-none">
        <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
            <div>
                <div class="fw-bold fs-5" id="naslovAkcije"></div>
                <div class="text-muted small" id="opisParametara"></div>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm text-nowrap" id="btnPromijeni">
                <i class="bi bi-sliders me-1"></i>Promijeni
            </button>
        </div>

        {{-- Popis: napredak --}}
        <div id="popisNapredak" class="mb-3 d-none">
            <div class="d-flex justify-content-between small mb-1">
                <span>Prebrojano: <strong id="popisSkenirano">0</strong> / <span id="popisUkupno">0</span></span>
                <a href="#" id="btnPreostale" class="text-decoration-none"><i class="bi bi-list-ul me-1"></i>Koje fale?</a>
            </div>
            <div class="progress" style="height: 14px;">
                <div class="progress-bar bg-success" id="popisBar" style="width: 0%"></div>
            </div>
            <ul class="list-group mt-2 d-none small" id="listaPreostalih" style="max-height: 260px; overflow:auto;"></ul>
        </div>

        <div class="input-group input-group-lg mb-2">
            <input type="text" id="kod" class="form-control skener-polje" autocomplete="off" inputmode="none"
                   placeholder="Skenirajte ovcu…">
            <button type="button" class="btn btn-outline-secondary" id="btnKamera" title="Skeniraj barkod kamerom">
                <i class="bi bi-camera"></i>
            </button>
            <button type="button" class="btn btn-outline-secondary" id="btnTastatura" title="Sistemska tastatura">
                <i class="bi bi-keyboard"></i>
            </button>
        </div>

        <div id="status" class="skener-status p-3 mb-3 bg-light border">
            <div class="text-muted"><i class="bi bi-broadcast me-1"></i>Čekam skeniranje…</div>
        </div>

        {{-- Dodatni panel: izbor ovce / težina / povezivanje markice --}}
        <div id="panel" class="mb-3 d-none"></div>

        <details class="mb-3" id="rucniUnos">
            <summary class="text-muted small">Ručni unos (zadnjih 5 cifara CIPS-a / interni broj)</summary>
            <div id="tastaturaKod" class="mt-2"></div>
        </details>

        <div class="card card-farma">
            <div class="card-header d-flex justify-content-between">
                <span><i class="bi bi-clock-history me-2"></i>Ova sesija</span>
                <span class="badge bg-light text-dark" id="brojUspjesnih">0</span>
            </div>
            <ul class="list-group list-group-flush" id="historija">
                <li class="list-group-item text-muted small" id="historijaPrazno">Još ništa skenirano.</li>
            </ul>
        </div>
    </div>
</div>

@if(auth()->user()->isAdmin())
<div class="modal fade" id="modalReset" tabindex="-1" aria-labelledby="modalResetNaslov" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalResetNaslov">Reset popisa: <span id="resetGdje"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2"><strong>Šta će se desiti</strong></p>
                <ul>
                    <li>Brišu se oznake popisa: <strong id="resetUStali"></strong> „U štali“ i <strong id="resetNema"></strong> „Nema je“.</li>
                    <li>Svih <strong id="resetUkupno"></strong> životinja <span id="resetOpseg"></span> postaje „Nije provjerena“ i popis kreće od nule.</li>
                    <li>Obrisane oznake se <strong>ne mogu vratiti</strong>.</li>
                </ul>
                <p class="small text-muted">Ne briše se nijedna životinja. Štala, tor, težine, lijekovi, parenja i janjenja ostaju isti, kao i popis u drugim štalama.</p>
                <div class="form-check p-3 ps-5 border border-danger rounded">
                    <input class="form-check-input" type="checkbox" id="resetSaglasnost">
                    <label class="form-check-label" for="resetSaglasnost">Razumijem šta reset radi i dajem saglasnost da se ove oznake trajno obrišu.</label>
                </div>
                <div class="text-danger small mt-2 d-none" id="resetGreska" role="alert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Odustani</button>
                <button type="button" class="btn btn-danger" id="btnResetPotvrdi" disabled>Obriši oznake i počni popis</button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@include('partials.skener-js')
<script>
(function () {
    const URL_OBRADI    = @json(route('skeniranje.obradi'));
    const URL_PONISTI   = @json(url('/skeniranje')) + '/';
    const URL_POVEZI    = @json(route('rfid.povezi'));
    const URL_PREOSTALE = @json(auth()->user()->isFarmer() ? route('skeniranje.preostale') : null);
    const URL_RESET     = @json(auth()->user()->isAdmin() ? route('skeniranje.popis.reset') : null);
    const AKCIJE        = @json($akcije);
    const KLJUC_POSTAVKI = 'farma.skeniranje.postavke';

    const $ = id => document.getElementById(id);
    const kod = $('kod'), status = $('status'), panel = $('panel');
    const esc = FarmaSkener.esc;

    let akcija = null, params = {}, zauzet = false, brojUspjesnih = 0, tajmer = null;

    // ── Postavke ──────────────────────────────────────────────────────────
    function izaberiAkciju(a) {
        akcija = a;
        document.querySelectorAll('.akcija-btn').forEach(b => b.classList.toggle('active', b.dataset.akcija === a));
        document.querySelectorAll('#parametri .param').forEach(el => {
            el.classList.toggle('d-none', !el.classList.contains('param-' + a));
        });
        $('parametri').classList.remove('d-none');
        if (a === 'pregled') pocni();
    }

    function filtrirajTorove() {
        const stala = $('pStala').value;
        document.querySelectorAll('#pTor option').forEach(o => {
            if (!o.value) return;
            o.hidden = stala ? o.dataset.stala !== stala : false;
        });
        if ($('pTor').selectedOptions[0]?.hidden) $('pTor').value = '';
    }

    function procitajParametre() {
        const p = {};
        if (['lijek', 'premjestanje', 'tezina', 'parenje'].includes(akcija)) {
            p.datum = $('pDatum').value;
            if ($('pNapomena').value.trim()) p.napomena = $('pNapomena').value.trim();
        }
        if (akcija === 'lijek') {
            p.id_lijek = $('pLijek').value;
            if ($('pDoza').value.trim()) p.doza = $('pDoza').value.trim();
        }
        if (['popis', 'premjestanje'].includes(akcija)) {
            if ($('pStala').value) p.stala = $('pStala').value;
            if ($('pTor').value) p.tor = $('pTor').value;
        }
        return p;
    }

    function opisParametara() {
        const dijelovi = [];
        if (params.datum) dijelovi.push(params.datum.split('-').reverse().join('.'));
        if (params.id_lijek) dijelovi.push($('pLijek').selectedOptions[0].text + (params.doza ? ' — ' + params.doza : ''));
        if (params.stala) dijelovi.push((akcija === 'premjestanje' ? '→ ' : '') + $('pStala').selectedOptions[0].text + (params.tor ? ' / ' + $('pTor').selectedOptions[0].text : ''));
        return dijelovi.join(' · ');
    }

    async function pocni() {
        params = procitajParametre();
        if (akcija === 'lijek' && !params.id_lijek) { alert('Odaberite lijek.'); return; }
        if (akcija === 'premjestanje' && !params.stala) { alert('Odaberite štalu u koju premještate.'); return; }

        localStorage.setItem(KLJUC_POSTAVKI, JSON.stringify({
            akcija, lijek: $('pLijek').value, doza: $('pDoza').value, stala: $('pStala').value, tor: $('pTor').value,
        }));

        $('naslovAkcije').innerHTML = '<i class="bi ' + AKCIJE[akcija].ikona + ' me-1"></i>' + esc(AKCIJE[akcija].naziv);
        $('opisParametara').textContent = opisParametara();
        $('ekranPostavke').classList.add('d-none');
        $('ekranSkeniranja').classList.remove('d-none');

        const popisSaStalom = akcija === 'popis' && params.stala && URL_PREOSTALE;
        $('popisNapredak').classList.toggle('d-none', !popisSaStalom);
        if (popisSaStalom) ucitajPreostale(false);

        zatvoriPanel();
        fokus();
    }

    // ── Skeniranje ────────────────────────────────────────────────────────
    function fokus() { setTimeout(() => kod.focus(), 50); }

    function prikazi(vrsta, naslov, detalji = '') {
        const boje = {
            ok: 'bg-success-subtle border-success', info: 'bg-info-subtle border-info',
            upozorenje: 'bg-warning-subtle border-warning', greska: 'bg-danger-subtle border-danger',
        };
        const ikone = { ok: 'bi-check-circle-fill text-success', info: 'bi-info-circle-fill text-info', upozorenje: 'bi-exclamation-triangle-fill text-warning', greska: 'bi-x-circle-fill text-danger' };
        status.className = 'skener-status p-3 mb-3 border ' + (boje[vrsta] || 'bg-light');
        status.innerHTML = '<h5><i class="bi ' + (ikone[vrsta] || '') + ' me-1"></i>' + naslov + '</h5>' + detalji;
        FarmaSkener.signal(vrsta === 'info' ? 'upozorenje' : vrsta);
    }

    function detaljiOvce(o, upozorenja) {
        let html = o ? '<div class="small">' + FarmaSkener.opisOvce(o) + (o.status ? ' · Status: ' + esc(o.status) : '') +
            ' · <a href="' + esc(o.url) + '" target="_blank">karton</a></div>' : '';
        (upozorenja || []).forEach(u => {
            html += '<div class="mt-1 fw-semibold text-danger"><i class="bi bi-exclamation-octagon me-1"></i>' + esc(u) + '</div>';
        });
        return html;
    }

    async function obradi(dodatno = {}) {
        if (zauzet) return;
        const unos = kod.value.trim();
        if (!unos && !dodatno.cips) return;
        zauzet = true;
        kod.value = '';
        zatvoriPanel();

        const zahtjev = Object.assign({ akcija, kod: unos }, params, dodatno);
        let r;
        try {
            r = await FarmaSkener.posalji(URL_OBRADI, zahtjev);
        } catch (e) {
            r = { status: 'greska', poruka: 'Nema veze sa serverom. Provjerite internet.' };
        }
        zauzet = false;

        switch (r.status) {
            case 'ok':
                prikazi(r.upozorenja?.length ? 'upozorenje' : 'ok', esc(r.poruka), detaljiOvce(r.ovca, r.upozorenja));
                if (r.skeniranje_id) dodajUHistoriju(r);
                if (r.progres) azurirajNapredak(r.progres);
                break;
            case 'info':
                prikazi('info', esc(r.poruka), detaljiOvce(r.ovca, r.upozorenja));
                if (r.progres) azurirajNapredak(r.progres);
                break;
            case 'treba_tezinu':
                prikazi('info', esc(r.ovca.cips) + ' — unesite težinu', detaljiOvce(r.ovca, r.upozorenja));
                panelTezina(r.ovca);
                return;
            case 'duplikat':
                prikazi('upozorenje', esc(r.poruka), detaljiOvce(r.ovca));
                panelPotvrda(r.ovca, zahtjev);
                return;
            case 'vise':
                prikazi('upozorenje', esc(r.poruka));
                panelIzbor(r.ovce);
                return;
            case 'nepoznat_rfid':
                prikazi('upozorenje', 'Nepoznata markica', '<div class="font-monospace">' + esc(r.rfid) + '</div>');
                panelPovezi(r.rfid);
                return;
            case 'nije_u_stadu':
                prikazi('greska', esc(r.poruka), detaljiOvce(r.ovca));
                break;
            default:
                prikazi('greska', esc(r.poruka || 'Greška.'));
        }
        fokus();
    }

    // ── Paneli ────────────────────────────────────────────────────────────
    function zatvoriPanel() { panel.classList.add('d-none'); panel.innerHTML = ''; }

    function otvoriPanel(html) {
        panel.innerHTML = '<div class="card card-farma"><div class="card-body">' + html + '</div></div>';
        panel.classList.remove('d-none');
    }

    function panelIzbor(ovce) {
        otvoriPanel('<div class="fw-semibold mb-2">Koja ovca?</div><div class="list-group" id="izborOvce"></div>' +
            '<button type="button" class="btn btn-link mt-2" id="btnOdustani">Odustani</button>');
        ovce.forEach(o => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'list-group-item list-group-item-action py-3';
            b.innerHTML = '<div class="fw-bold fs-5">' + esc(o.cips) + '</div><small>' + FarmaSkener.opisOvce(o) + '</small>';
            b.addEventListener('click', () => obradi({ cips: o.cips }));
            $('izborOvce').appendChild(b);
        });
        $('btnOdustani').addEventListener('click', () => { zatvoriPanel(); fokus(); });
    }

    function panelTezina(ovca) {
        otvoriPanel(
            '<label class="form-label fw-semibold">Težina (kg) — ' + esc(ovca.cips) + '</label>' +
            '<input type="text" id="tezina" class="form-control form-control-lg skener-polje mb-2" inputmode="none" autocomplete="off" placeholder="0.0">' +
            '<div id="tastaturaTezina"></div>' +
            '<button type="button" class="btn btn-link mt-2" id="btnOdustani">Odustani</button>');
        const polje = $('tezina');
        const sacuvaj = () => {
            const t = parseFloat(polje.value.replace(',', '.'));
            if (!t || t <= 0) { FarmaSkener.signal('greska'); return; }
            obradi({ cips: ovca.cips, tezina: t });
        };
        FarmaSkener.tastatura($('tastaturaTezina'), polje, sacuvaj, { decimalna: true, okTekst: '<i class="bi bi-save"></i> Sačuvaj' });
        polje.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); sacuvaj(); } });
        $('btnOdustani').addEventListener('click', () => { zatvoriPanel(); fokus(); });
        polje.focus();
    }

    function panelPotvrda(ovca, zahtjev) {
        otvoriPanel('<div class="d-flex gap-2">' +
            '<button type="button" class="btn btn-warning btn-lg flex-fill" id="btnDa">Da, ponovi</button>' +
            '<button type="button" class="btn btn-outline-secondary btn-lg flex-fill" id="btnNe">Ne</button></div>');
        $('btnDa').addEventListener('click', () => obradi({ cips: ovca.cips, potvrdi: 1 }));
        $('btnNe').addEventListener('click', () => { zatvoriPanel(); fokus(); });
    }

    function panelPovezi(rfid) {
        otvoriPanel(
            '<div class="fw-semibold mb-1">Poveži markicu sa ovcom</div>' +
            '<div class="text-muted small mb-2">Ukucajte zadnjih 5 cifara CIPS-a ili interni broj:</div>' +
            '<input type="text" id="traziOvcu" class="form-control form-control-lg skener-polje mb-2" inputmode="none" autocomplete="off">' +
            '<div class="list-group mb-2" id="kandidatiPovezi"></div>' +
            '<div id="tastaturaPovezi"></div>' +
            '<button type="button" class="btn btn-link mt-2" id="btnOdustani">Preskoči ovu ovcu</button>');
        const polje = $('traziOvcu');
        let jedina = null, t = null;

        async function povezi(cips, zamijeni = false) {
            const r = await FarmaSkener.posalji(URL_POVEZI, { rfid, cips, zamijeni });
            if (r.ok) {
                FarmaSkener.signal('ok');
                obradi({ cips });            // odmah nastavi sa odabranom akcijom
            } else if (r.kod === 'ima_drugi' && confirm(r.poruka + '\n\nZamijeniti?')) {
                povezi(cips, true);
            } else if (!r.ok) {
                prikazi('greska', esc(r.poruka));
            }
        }

        async function trazi() {
            const ovce = await FarmaSkener.kandidati(polje.value);
            const lista = $('kandidatiPovezi');
            lista.innerHTML = '';
            jedina = ovce.length === 1 ? ovce[0].cips : null;
            ovce.forEach(o => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'list-group-item list-group-item-action';
                b.innerHTML = '<span class="fw-bold">' + esc(o.cips) + '</span> <small>' + FarmaSkener.opisOvce(o) + '</small>';
                b.addEventListener('click', () => povezi(o.cips));
                lista.appendChild(b);
            });
        }

        polje.addEventListener('input', () => { clearTimeout(t); t = setTimeout(trazi, 250); });
        polje.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); jedina ? povezi(jedina) : trazi(); } });
        FarmaSkener.tastatura($('tastaturaPovezi'), polje, () => jedina ? povezi(jedina) : trazi(), { okTekst: '<i class="bi bi-link-45deg"></i> Poveži' });
        $('btnOdustani').addEventListener('click', () => { zatvoriPanel(); fokus(); });
        polje.focus();
    }

    // ── Historija i poništavanje ──────────────────────────────────────────
    function dodajUHistoriju(r) {
        $('historijaPrazno')?.remove();
        brojUspjesnih++;
        $('brojUspjesnih').textContent = brojUspjesnih;
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between align-items-center historija-stavka';
        const vrijeme = new Date().toLocaleTimeString('bs-BA', { hour: '2-digit', minute: '2-digit' });
        li.innerHTML = '<div><span class="text-muted small me-2">' + vrijeme + '</span>' + esc(r.poruka) + '</div>' +
            '<button type="button" class="btn btn-sm btn-outline-danger ms-2" title="Poništi"><i class="bi bi-arrow-counterclockwise"></i></button>';
        li.querySelector('button').addEventListener('click', async function () {
            if (!confirm('Poništiti: ' + r.poruka + '?')) return;
            const res = await FarmaSkener.posalji(URL_PONISTI + r.skeniranje_id + '/ponisti', {});
            if (res.status === 'ok') {
                li.classList.add('ponisteno');
                this.remove();
                brojUspjesnih--;
                $('brojUspjesnih').textContent = brojUspjesnih;
                prikazi('info', esc(res.poruka));
                if (akcija === 'popis' && params.stala) ucitajPreostale(false);
            } else {
                prikazi('greska', esc(res.poruka));
            }
            fokus();
        });
        $('historija').prepend(li);
    }

    // ── Popis: napredak i lista preostalih ────────────────────────────────
    function azurirajNapredak(p) {
        $('popisSkenirano').textContent = p.skenirano;
        $('popisUkupno').textContent = p.ukupno;
        $('popisBar').style.width = (p.ukupno ? Math.round(p.skenirano * 100 / p.ukupno) : 0) + '%';
        if (!$('listaPreostalih').classList.contains('d-none')) ucitajPreostale(true);
    }

    const urlPreostale = (stala, tor) => URL_PREOSTALE + '?stala=' + encodeURIComponent(stala) + (tor ? '&tor=' + encodeURIComponent(tor) : '');

    async function ucitajPreostale(prikaziListu) {
        const url = urlPreostale(params.stala, params.tor);
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const d = await res.json();
        $('popisSkenirano').textContent = d.skenirano;
        $('popisUkupno').textContent = d.ukupno;
        $('popisBar').style.width = (d.ukupno ? Math.round(d.skenirano * 100 / d.ukupno) : 0) + '%';
        if (!prikaziListu) return;
        const ul = $('listaPreostalih');
        ul.innerHTML = d.preostale.length ? '' : '<li class="list-group-item text-success">Sve ovce su prebrojane.</li>';
        d.preostale.forEach(o => {
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex justify-content-between';
            li.innerHTML = '<a href="' + esc(o.url) + '" target="_blank" class="fw-semibold">' + esc(o.cips) + '</a>' +
                '<span class="text-muted">' + esc(o.interni_broj || '') + (o.tor ? ' · ' + esc(o.tor) : '') +
                (o.chekiraj === 2 ? ' · <span class="text-danger">nema je</span>' : '') + '</span>';
            ul.appendChild(li);
        });
        ul.classList.remove('d-none');
    }

    // ── Reset popisa (samo administrator, uz saglasnost) ──────────────────
    if (URL_RESET) {
        const saglasnost = $('resetSaglasnost'), potvrdi = $('btnResetPotvrdi'), greska = $('resetGreska');
        let opseg = null;
        const pokaziGresku = t => { greska.textContent = t; greska.classList.toggle('d-none', !t); };

        $('btnNoviPopis').addEventListener('click', async () => {
            const stala = $('pStala').value, tor = $('pTor').value;
            if (!stala) { alert('Za novi popis prvo odaberite štalu.'); $('pStala').focus(); return; }
            let d;
            try {
                const res = await fetch(urlPreostale(stala, tor), { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error(res.status);
                d = await res.json();
            } catch (e) { alert('Ne mogu učitati stanje popisa. Osvježite stranicu i pokušajte ponovo.'); return; }

            opseg = { stala, tor: tor || null };
            $('resetGdje').textContent = $('pStala').selectedOptions[0].text + (tor ? ' / ' + $('pTor').selectedOptions[0].text : ' (svi torovi)');
            $('resetOpseg').textContent = tor ? 'u ovom toru' : 'u ovoj štali';
            $('resetUkupno').textContent = d.ukupno;
            $('resetUStali').textContent = d.skenirano;
            $('resetNema').textContent = d.preostale.filter(o => o.chekiraj === 2).length;
            saglasnost.checked = false;
            potvrdi.disabled = true;
            pokaziGresku('');
            bootstrap.Modal.getOrCreateInstance($('modalReset')).show();
        });

        saglasnost.addEventListener('change', () => { potvrdi.disabled = !saglasnost.checked; });

        potvrdi.addEventListener('click', async () => {
            if (!saglasnost.checked || !opseg) return;
            potvrdi.disabled = true;
            let r;
            try { r = await FarmaSkener.posalji(URL_RESET, { ...opseg, saglasnost: true }); }
            catch (e) { r = { status: 'greska', poruka: 'Nema veze sa serverom. Pokušajte ponovo.' }; }
            if (r.status !== 'ok') { pokaziGresku(r.poruka); potvrdi.disabled = !saglasnost.checked; return; }
            bootstrap.Modal.getInstance($('modalReset')).hide();
            pocni();
        });
    }

    // ── Događaji ──────────────────────────────────────────────────────────
    document.querySelectorAll('.akcija-btn').forEach(b => b.addEventListener('click', () => izaberiAkciju(b.dataset.akcija)));
    $('pStala').addEventListener('change', filtrirajTorove);
    $('btnPocni').addEventListener('click', pocni);
    $('btnPromijeni').addEventListener('click', () => {
        $('ekranSkeniranja').classList.add('d-none');
        $('ekranPostavke').classList.remove('d-none');
    });
    $('btnPreostale').addEventListener('click', e => {
        e.preventDefault();
        const ul = $('listaPreostalih');
        if (ul.classList.contains('d-none')) ucitajPreostale(true); else ul.classList.add('d-none');
    });
    $('btnTastatura').addEventListener('click', () => {
        kod.setAttribute('inputmode', kod.getAttribute('inputmode') === 'none' ? 'text' : 'none');
        kod.blur(); fokus();
    });

    // Barkod kamerom: očitani broj ide u isto polje i odmah se obrađuje
    if (window.FarmaBarkod && FarmaBarkod.podrzano) {
        $('btnKamera').addEventListener('click', () => FarmaBarkod.otvori(upit => { kod.value = upit; obradi(); }));
    } else {
        $('btnKamera').classList.add('d-none');
    }

    kod.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); clearTimeout(tajmer); obradi(); }
    });
    // Čitači koji ne šalju Enter: obradi dugi broj nakon kratke pauze
    kod.addEventListener('input', () => {
        clearTimeout(tajmer);
        tajmer = setTimeout(() => { if (kod.value.replace(/\D/g, '').length >= 10) obradi(); }, 400);
    });

    FarmaSkener.tastatura($('tastaturaKod'), kod, () => obradi(), { okTekst: '<i class="bi bi-search"></i> Traži' });

    // Klik bilo gdje van kontrola vraća fokus na polje za skeniranje
    document.addEventListener('click', e => {
        if ($('ekranSkeniranja').classList.contains('d-none')) return;
        if (e.target.closest('input, select, textarea, button, a, summary, details')) return;
        if (panel.classList.contains('d-none')) fokus();
    });

    // Vrati zadnje postavke
    try {
        const z = JSON.parse(localStorage.getItem(KLJUC_POSTAVKI) || 'null');
        if (z) {
            if (z.lijek) $('pLijek').value = z.lijek;
            if (z.doza) $('pDoza').value = z.doza;
            if (z.stala) { $('pStala').value = z.stala; filtrirajTorove(); }
            if (z.tor) $('pTor').value = z.tor;
            if (z.akcija && AKCIJE[z.akcija] && z.akcija !== 'pregled') izaberiAkciju(z.akcija);
        }
    } catch (e) {}
    const trazena = new URLSearchParams(location.search).get('akcija');
    if (trazena && AKCIJE[trazena]) izaberiAkciju(trazena);
})();
</script>
@endpush
