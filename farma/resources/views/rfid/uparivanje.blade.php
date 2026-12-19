@extends('layouts.app')

@section('title', 'Uparivanje RFID markica')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 720px;">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h4 class="mb-0"><i class="bi bi-broadcast me-2 text-success"></i>Uparivanje RFID markica</h4>
        <span class="badge bg-success fs-6" id="brojac">
            Sa RFID-om: <span id="saRfid">{{ $saRfid }}</span> / {{ $ukupnoUStadu }}
        </span>
    </div>

    <div class="alert alert-light border small">
        <strong>Postupak:</strong> 1) skenirajte RFID markicu čitačem &nbsp; 2) ukucajte zadnjih 5 cifara CIPS-a (ili interni broj)
        &nbsp; 3) potvrdite. Zatim sljedeća ovca.
    </div>

    <div class="card card-farma mb-3">
        <div class="card-body">

            {{-- Korak 1: RFID --}}
            <div id="korak1">
                <label class="form-label fw-semibold">1. Skenirajte RFID markicu</label>
                <input type="text" id="rfid" class="form-control form-control-lg skener-polje" autocomplete="off"
                       inputmode="none" placeholder="čekam čitač…">
                <div class="form-text">Polje mora biti označeno (kliknite u njega) da bi čitač upisao broj.</div>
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
                <label class="form-label fw-semibold">2. Zadnjih 5 cifara CIPS-a ili interni broj</label>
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

    <div class="card card-farma">
        <div class="card-header d-flex justify-content-between">
            <span><i class="bi bi-list-check me-2"></i>Upareno u ovoj sesiji</span>
            <span class="badge bg-light text-dark" id="brojSesija">0</span>
        </div>
        <ul class="list-group list-group-flush" id="historija">
            <li class="list-group-item text-muted small" id="historijaPrazno">Još ništa.</li>
        </ul>
    </div>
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

    async function osvjeziKandidate() {
        odabrana = null;
        const ovce = await FarmaSkener.kandidati(trazi.value);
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
        if (ovce.length === 1) odabrana = ovce[0].cips;
    }

    async function povezi(cips, zamijeni = false) {
        if (!trenutniRfid || !cips) return;
        const r = await FarmaSkener.posalji(URL_POVEZI, { rfid: trenutniRfid, cips: cips, zamijeni: zamijeni });
        if (r.ok) {
            prikaziStatus('ok', '<i class="bi bi-check-circle-fill me-1"></i>' + FarmaSkener.esc(r.poruka));
            dodajUHistoriju(r.ovca, trenutniRfid);
            if (r.kod === 'povezano') $('saRfid').textContent = parseInt($('saRfid').textContent, 10) + 1;
            korak1();
        } else if (r.kod === 'ima_drugi') {
            if (confirm(r.poruka + '\n\nZamijeniti?')) povezi(cips, true);
        } else {
            prikaziStatus('greska', '<i class="bi bi-x-circle-fill me-1"></i>' + FarmaSkener.esc(r.poruka));
        }
    }

    function dodajUHistoriju(ovca, rfidBroj) {
        $('historijaPrazno')?.remove();
        brojSesija++;
        $('brojSesija').textContent = brojSesija;
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between';
        li.innerHTML = '<a href="' + URL_OVCA + encodeURIComponent(ovca.cips) + '" class="fw-bold text-success text-decoration-none">' + FarmaSkener.esc(ovca.cips) + '</a><span class="font-monospace small">' + FarmaSkener.esc(rfidBroj) + '</span>';
        $('historija').prepend(li);
    }

    rfid.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); primiRfid(); } });
    // Čitači koji ne šalju Enter: obradi nakon kratke pauze
    rfid.addEventListener('input', () => { clearTimeout(tajmer); tajmer = setTimeout(() => {
        if (rfid.value.replace(/\D/g, '').length >= 10) primiRfid();
    }, 400); });

    trazi.addEventListener('input', () => { clearTimeout(tajmer); tajmer = setTimeout(osvjeziKandidate, 250); });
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
