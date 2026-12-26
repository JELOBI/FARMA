@extends('layouts.app')

@section('title', 'RFID markice')

@include('partials._stil-panel')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 720px;">

    <h1 class="h2 fw-bold mb-0">RFID markice</h1>
    <p class="text-muted">Skeniraj markicu, ukucaj zadnjih 5 cifara broja ovce i dodirni <b>Poveži</b>. Zatim sljedeća ovca.</p>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <span>S RFID-om: <strong id="saRfid">{{ $saRfid }}</strong> / {{ $ukupnoUStadu }}</span>
        <a href="#bezMarkice" class="brza">Bez RFID-a <b class="bezBroj">{{ $bez->count() }}</b></a>
    </div>
    <div class="progress mb-3" style="height: 14px;"><div class="progress-bar bg-success" id="rfidBar" style="width: {{ $ukupnoUStadu ? round($saRfid * 100 / $ukupnoUStadu) : 0 }}%"></div></div>

    <div class="panel mb-3">
        <div class="panel-tijelo">

            {{-- Korak 1: RFID --}}
            <div id="korak1">
                <label class="form-label" for="rfid">1. Skeniraj RFID markicu</label>
                <input type="text" id="rfid" class="form-control form-control-lg skener-polje" autocomplete="off"
                       inputmode="none" placeholder="čekam čitač…">
                <div class="form-text">Ako čitač ne upisuje broj, dodirni polje pa skeniraj ponovo.</div>
            </div>

            {{-- Korak 2: ovca --}}
            <div id="korak2" class="d-none">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <div class="text-muted small">RFID</div>
                        <div class="fw-bold font-monospace fs-5" id="rfidPrikaz"></div>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnNazad">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Drugo skeniranje
                    </button>
                </div>
                <label class="form-label" for="trazi">2. Zadnjih 5 cifara broja ili markica (interni broj)</label>
                <div class="input-group input-group-lg mb-2">
                    <input type="text" id="trazi" class="form-control skener-polje" autocomplete="off" inputmode="none" placeholder="npr. 33669">
                    <button type="button" class="btn btn-outline-secondary" data-barkod="#trazi" title="Skeniraj barkod kamerom">
                        <i class="bi bi-camera"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="btnTastatura" title="Sistemska tastatura (slova)">
                        <i class="bi bi-keyboard"></i>
                    </button>
                </div>
                <div id="kandidati" class="list-group mb-3"></div>
                <div id="tastatura" class="mb-2"></div>
            </div>

            <div id="status" class="skener-status p-3 mt-3 d-none"></div>
        </div>
    </div>

    <div class="panel mb-4">
        <div class="panel-naslov"><h2>Povezano sada</h2><span class="oznaka" id="brojSesija">0</span></div>
        <ul class="list-group list-group-flush" id="historija">
            <li class="list-group-item text-muted small" id="historijaPrazno">Još ništa.</li>
        </ul>
    </div>

    <section id="bezMarkice">
        <h2 class="h5 fw-bold">Bez RFID-a</h2>
        @php($poStali = $bez->groupBy(fn ($o) => $o->stalaRel ? $o->stala : 0))
        <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Štala">
            <button type="button" class="brza izabrana" data-stala="">Sve <b class="bezBroj">{{ $bez->count() }}</b></button>
            @foreach($poStali as $idStale => $uStali)
                <button type="button" class="brza" data-stala="{{ $idStale }}">{{ $idStale ? $uStali->first()->stalaRel->naziv : 'Bez štale' }} <b>{{ $uStali->count() }}</b></button>
            @endforeach
        </div>
        <div class="panel" style="max-height: 460px; overflow-y: auto;">
            <table class="table table-hover mb-0 align-middle lista-ovaca">
                <thead><tr><th scope="col">Broj</th><th scope="col">Markica</th><th scope="col">Štala / tor</th></tr></thead>
                <tbody>
                    @forelse($bez as $o)
                        <tr data-cips="{{ $o->cips }}" data-stala="{{ $o->stalaRel ? $o->stala : 0 }}">
                            <td class="glavna"><a href="{{ route('ovca.detalji', $o->cips) }}" class="veza-zelena">{{ $o->cips }}</a></td>
                            <td data-naziv="Markica">{{ $o->interni_broj ?: '—' }}</td>
                            <td>@include('pregled._smjestaj', ['o' => $o])</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Sve ovce u stadu imaju RFID.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
@include('partials.skener-js')
<script>
(function () {
    const URL_OBRADI = @json(route('skeniranje.obradi'));
    const URL_POVEZI = @json(route('rfid.povezi'));
    const URL_OVCA   = @json(url('/ovca')) + '/';

    const $ = id => document.getElementById(id);
    const rfid = $('rfid'), trazi = $('trazi'), lista = $('kandidati'), status = $('status');
    const UKUPNO = {{ $ukupnoUStadu }};
    let trenutniRfid = null, odabrana = null, tajmer = null, brojSesija = 0;

    function prikaziStatus(vrsta, html) {
        const boje = { ok: 'bg-success-subtle border border-success', upozorenje: 'bg-warning-subtle border border-warning', greska: 'bg-danger-subtle border border-danger' };
        status.className = 'skener-status p-3 mt-3 ' + (boje[vrsta] || '');
        status.innerHTML = html;
        FarmaSkener.signal(vrsta);
    }

    function korak1() {
        trenutniRfid = null; odabrana = null;
        rfid.value = ''; trazi.value = ''; lista.innerHTML = '';
        $('korak1').classList.remove('d-none');
        $('korak2').classList.add('d-none');
        rfid.focus();
    }

    async function primiRfid() {
        const vrijednost = rfid.value.trim();
        if (!vrijednost) return;
        rfid.value = '';
        // Provjera: da li je markica već povezana?
        const r = await FarmaSkener.posalji(URL_OBRADI, { akcija: 'pregled', kod: vrijednost });
        if (r.status === 'ok' && r.ovca) {
            prikaziStatus('upozorenje', '<i class="bi bi-info-circle me-1"></i>Markica je već povezana sa ovcom <a href="' + FarmaSkener.esc(r.ovca.url) + '" class="fw-bold">' + FarmaSkener.esc(r.ovca.cips) + '</a>.');
            rfid.focus();
            return;
        }
        if (r.status !== 'nepoznat_rfid') {
            prikaziStatus('greska', FarmaSkener.esc(r.poruka || 'To nije ispravan RFID broj.'));
            rfid.focus();
            return;
        }
        trenutniRfid = r.rfid;
        $('rfidPrikaz').textContent = r.rfid.length === 15 ? r.rfid.slice(0, 3) + ' ' + r.rfid.slice(3) : r.rfid;
        $('korak1').classList.add('d-none');
        $('korak2').classList.remove('d-none');
        status.classList.add('d-none');
        trazi.focus();
    }

    const osvjeziKandidate = FarmaSkener.trazilica(trazi, ovce => {
        lista.innerHTML = '';
        if (!ovce.length && trazi.value.trim()) {
            lista.innerHTML = '<div class="list-group-item text-muted">Nema ovce za taj unos.</div>';
        }
        ovce.forEach(o => {
            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'list-group-item list-group-item-action py-3';
            el.innerHTML = '<div class="d-flex justify-content-between align-items-center"><div><div class="fw-bold fs-5">' + FarmaSkener.esc(o.cips) + '</div><small>' + FarmaSkener.opisOvce(o) + '</small></div><span class="btn btn-success">Poveži</span></div>';
            el.addEventListener('click', () => povezi(o.cips));
            lista.appendChild(el);
        });
        odabrana = ovce.length === 1 ? ovce[0].cips : null;
    }, () => { odabrana = null; lista.innerHTML = ''; });

    async function povezi(cips, zamijeni = false) {
        if (!trenutniRfid || !cips) return;
        const r = await FarmaSkener.posalji(URL_POVEZI, { rfid: trenutniRfid, cips: cips, zamijeni: zamijeni });
        if (r.ok) {
            prikaziStatus('ok', '<i class="bi bi-check-circle-fill me-1"></i>' + FarmaSkener.esc(r.poruka));
            dodajUHistoriju(r.ovca, trenutniRfid);
            skiniSaListe(r.ovca.cips);
            korak1();
        } else if (r.kod === 'ima_drugi') {
            if (confirm(r.poruka + '\n\nZamijeniti?')) povezi(cips, true);
        } else {
            prikaziStatus('greska', '<i class="bi bi-x-circle-fill me-1"></i>' + FarmaSkener.esc(r.poruka));
        }
    }

    // Ovca je dobila markicu: skini je s liste i osvježi brojeve (zamjena markice ne mijenja brojeve)
    function skiniSaListe(cips) {
        const red = [...document.querySelectorAll('#bezMarkice tr[data-cips]')].find(x => x.dataset.cips === cips);
        if (!red) return;
        const dugme = document.querySelector('#bezMarkice .brza[data-stala="' + red.dataset.stala + '"] b');
        dugme.textContent = Number(dugme.textContent) - 1;
        red.remove();
        const bez = document.querySelectorAll('#bezMarkice tr[data-cips]').length;
        document.querySelectorAll('.bezBroj').forEach(b => b.textContent = bez);
        $('saRfid').textContent = UKUPNO - bez;
        $('rfidBar').style.width = Math.round((UKUPNO - bez) * 100 / UKUPNO) + '%';
    }

    document.querySelectorAll('#bezMarkice .brza').forEach(d => d.addEventListener('click', () => {
        document.querySelectorAll('#bezMarkice .brza').forEach(x => x.classList.toggle('izabrana', x === d));
        document.querySelectorAll('#bezMarkice tr[data-cips]').forEach(t => t.classList.toggle('d-none', d.dataset.stala !== '' && t.dataset.stala !== d.dataset.stala));
    }));

    function dodajUHistoriju(ovca, rfidBroj) {
        $('historijaPrazno')?.remove();
        brojSesija++;
        $('brojSesija').textContent = brojSesija;
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between';
        li.innerHTML = '<a href="' + URL_OVCA + encodeURIComponent(ovca.cips) + '" class="veza-zelena">' + FarmaSkener.esc(ovca.cips) + '</a><span class="font-monospace small">' + FarmaSkener.esc(rfidBroj) + '</span>';
        $('historija').prepend(li);
    }

    rfid.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); primiRfid(); } });
    // Čitači koji ne šalju Enter: obradi nakon kratke pauze
    rfid.addEventListener('input', () => { clearTimeout(tajmer); tajmer = setTimeout(() => {
        if (rfid.value.replace(/\D/g, '').length >= 10) primiRfid();
    }, 400); });

    trazi.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); odabrana ? povezi(odabrana) : osvjeziKandidate(); }
        if (e.key === 'Escape') korak1();
    });

    FarmaSkener.tastatura($('tastatura'), trazi, () => odabrana ? povezi(odabrana) : osvjeziKandidate(),
        { okTekst: '<i class="bi bi-link-45deg"></i> Poveži' });

    $('btnNazad').addEventListener('click', korak1);
    $('btnTastatura').addEventListener('click', () => {
        trazi.setAttribute('inputmode', trazi.getAttribute('inputmode') === 'none' ? 'text' : 'none');
        trazi.blur(); trazi.focus();
    });

    korak1();
})();
</script>
@endpush
