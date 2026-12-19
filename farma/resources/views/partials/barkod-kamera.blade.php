{{--
    Skeniranje barkoda sa ušne markice kamerom telefona.

    Upotreba: dugme sa atributom data-barkod="..." ili JS:
        FarmaBarkod.otvori(upit => { ... })
    "upit" je tekst spreman za pretragu: za barkod sa 8+ cifara to je zadnjih
    8 cifara (serijski broj markice, npr. 01733669 za BA 4 2 01733669), što
    pretraga pronalazi bez obzira u kojem je obliku CIPS upisan (BA42-…, BA42…).

    Android/Chrome ima ugrađen čitač (BarcodeDetector); za ostale preglednike
    (iPhone/Safari) biblioteka ZXing se učitava tek kad zatreba.
--}}
<style>
    #barkodModal .modal-body { background: #000; }
    #barkodModal .barkod-okvir { position: relative; width: 100%; aspect-ratio: 4 / 3; overflow: hidden; border-radius: 10px; background: #111; }
    #barkodModal video { width: 100%; height: 100%; object-fit: cover; }
    #barkodModal .barkod-vodic {
        position: absolute; left: 8%; right: 8%; top: 32%; height: 36%;
        border: 3px solid rgba(255, 193, 7, .9); border-radius: 10px;
        box-shadow: 0 0 0 100vmax rgba(0, 0, 0, .35); pointer-events: none;
    }
    #barkodModal .barkod-vodic.uspjeh { border-color: #20c997; }
    #barkodModal .barkod-status { color: #fff; min-height: 3rem; }
</style>

<div class="modal fade" id="barkodModal" tabindex="-1" aria-labelledby="barkodNaslov" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="barkodNaslov"><i class="bi bi-upc-scan me-2"></i>Skeniraj barkod markice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
            </div>
            <div class="modal-body p-2">
                <div class="barkod-okvir">
                    <video id="barkodVideo" playsinline muted></video>
                    <div class="barkod-vodic" id="barkodVodic"></div>
                </div>
                <div class="barkod-status text-center small mt-2" id="barkodStatus"></div>
            </div>
            <div class="modal-footer py-2 justify-content-between">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary d-none" id="barkodLampa"><i class="bi bi-lightbulb me-1"></i>Lampa</button>
                    <button type="button" class="btn btn-outline-secondary d-none" id="barkodZum"><i class="bi bi-zoom-in me-1"></i>2×</button>
                </div>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zatvori</button>
            </div>
        </div>
    </div>
</div>

<script>
window.FarmaBarkod = (function () {
    const ZXING_URL = 'https://cdn.jsdelivr.net/npm/@zxing/browser@0.2.1/umd/zxing-browser.min.js';
    const ZXING_SRI = 'sha384-HRtzk9lZgkbSgvUyQrnfC/GxiXZgwaNyD7hC9wcXlsBpDhkS80ISl73juef2FRuf';
    // Linijski barkodovi sa markica + 2D kodovi (neke markice imaju DataMatrix/QR)
    const FORMATI = ['code_128', 'code_39', 'code_93', 'itf', 'ean_13', 'ean_8', 'codabar', 'upc_a', 'upc_e', 'data_matrix', 'qr_code'];

    const podrzano = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia) && window.isSecureContext;

    const el = id => document.getElementById(id);
    let modal = null, stream = null, track = null, detektor = null, zxing = null;
    let petlja = null, zauzet = false, gotovo = false, povratni = null;
    let zadnjaVrijednost = null, lampa = false, zum = false;
    let tajmerPredaje = null, predajem = false;
    const platno = document.createElement('canvas');

    /** Tekst iz barkoda → tekst za pretragu ovce. */
    function uUpit(tekst) {
        const t = String(tekst || '').trim();
        const cifre = t.replace(/\D/g, '');
        return cifre.length >= 8 ? cifre.slice(-8) : t;
    }

    function status(html) { el('barkodStatus').innerHTML = html; }

    function signal() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator(), g = ctx.createGain();
            osc.type = 'square'; osc.frequency.value = 1800; g.gain.value = 0.08;
            osc.connect(g); g.connect(ctx.destination);
            osc.start(); osc.stop(ctx.currentTime + 0.09);
            setTimeout(() => ctx.close(), 300);
        } catch (e) {}
        navigator.vibrate && navigator.vibrate(60);
    }

    function ucitajZxing() {
        if (window.ZXingBrowser) return Promise.resolve();
        return new Promise((ok, greska) => {
            const s = document.createElement('script');
            s.src = ZXING_URL; s.integrity = ZXING_SRI; s.crossOrigin = 'anonymous';
            s.onload = ok; s.onerror = () => greska(new Error('zxing'));
            document.head.appendChild(s);
        });
    }

    async function pripremiDetektor() {
        if ('BarcodeDetector' in window) {
            try {
                const podrzani = await BarcodeDetector.getSupportedFormats();
                const formati = FORMATI.filter(f => podrzani.includes(f));
                if (formati.length) { detektor = new BarcodeDetector({ formats: formati }); return; }
            } catch (e) {}
        }
        if (!zxing) {
            await ucitajZxing();
            // 3 = DecodeHintType.TRY_HARDER (sporije, ali bolje čita izgrebane/prljave markice)
            zxing = new ZXingBrowser.BrowserMultiFormatReader(new Map([[3, true]]));
        }
    }

    async function pokreniKameru() {
        stream = await navigator.mediaDevices.getUserMedia({
            audio: false,
            video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
        });
        track = stream.getVideoTracks()[0];
        const video = el('barkodVideo');
        video.srcObject = stream;
        await video.play();

        const mog = (track.getCapabilities && track.getCapabilities()) || {};
        if (mog.focusMode && mog.focusMode.includes('continuous')) {
            track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
        }
        el('barkodLampa').classList.toggle('d-none', !mog.torch);
        el('barkodZum').classList.toggle('d-none', !(mog.zoom && mog.zoom.max >= 2));
    }

    function zaustavi() {
        clearTimeout(petlja); petlja = null;
        if (stream) stream.getTracks().forEach(t => t.stop());
        stream = null; track = null; lampa = false; zum = false;
        el('barkodVideo').srcObject = null;
    }

    /** Isječak sredine slike (unutar žutog okvira) — ZXing tako čita brže i pouzdanije. */
    function isjecak(video) {
        const w = video.videoWidth, h = video.videoHeight;
        const sw = Math.round(w * 0.9), sh = Math.round(h * 0.5);
        platno.width = sw; platno.height = sh;
        platno.getContext('2d', { willReadFrequently: true })
            .drawImage(video, (w - sw) / 2, (h - sh) / 2, sw, sh, 0, 0, sw, sh);
        return platno;
    }

    async function procitaj(video) {
        if (detektor) {
            const nadjeni = await detektor.detect(video);
            return nadjeni.length ? nadjeni[0].rawValue : null;
        }
        try { return zxing.decodeFromCanvas(isjecak(video)).getText(); }
        catch (e) { return null; } // NotFoundException = nema barkoda na ovoj slici
    }

    async function korak() {
        const video = el('barkodVideo');
        if (gotovo || !stream) return;
        if (!zauzet && video.readyState >= 2) {
            zauzet = true;
            try {
                const v = await procitaj(video);
                // Ista vrijednost dva puta zaredom — štiti od pogrešno očitanih (djelimičnih) barkodova
                if (v && v === zadnjaVrijednost) return uspjeh(v);
                zadnjaVrijednost = v || zadnjaVrijednost;
            } catch (e) {
                // pojedinačna slika nije uspjela — nastavi
            } finally {
                zauzet = false;
            }
        }
        petlja = setTimeout(korak, detektor ? 100 : 180);
    }

    function uspjeh(vrijednost) {
        gotovo = true;
        signal();
        el('barkodVodic').classList.add('uspjeh');
        status('<i class="bi bi-check-circle-fill text-success me-1"></i>Očitano: <span class="font-monospace">' +
            vrijednost.replace(/[&<>"']/g, '') + '</span>');
        const cb = povratni;
        // Kratko pokaži šta je očitano; ako korisnik u međuvremenu zatvori prozor — odustao je
        tajmerPredaje = setTimeout(() => {
            predajem = true;
            modal.hide();
            predajem = false;
            cb && cb(uUpit(vrijednost), vrijednost);
        }, 450);
    }

    async function otvori(cb) {
        if (!podrzano) { alert('Kamera nije dostupna u ovom pregledniku.'); return; }
        clearTimeout(tajmerPredaje);
        povratni = cb; gotovo = false; zadnjaVrijednost = null;
        el('barkodVodic').classList.remove('uspjeh');
        el('barkodLampa').classList.add('d-none');
        el('barkodZum').classList.add('d-none');
        status('<span class="spinner-border spinner-border-sm me-1"></span>Pokrećem kameru…');
        modal = modal || new bootstrap.Modal(el('barkodModal'));
        modal.show();

        try {
            await Promise.all([pokreniKameru(), pripremiDetektor()]);
        } catch (e) {
            zaustavi();
            if (gotovo) return;
            const poruke = {
                NotAllowedError: 'Pristup kameri nije dozvoljen. Dozvolite kameru za ovu stranicu (ikona lokota pored adrese).',
                NotFoundError: 'Kamera nije pronađena.',
                NotReadableError: 'Kameru koristi druga aplikacija — zatvorite je i pokušajte ponovo.',
            };
            status('<span class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>' +
                (poruke[e.name] || (e.message === 'zxing' ? 'Čitač barkoda se nije učitao — provjerite internet.' : 'Kamera se ne može pokrenuti.')) + '</span>');
            return;
        }
        // Modal zatvoren dok se kamera pokretala → ugasi je odmah
        if (gotovo) { zaustavi(); return; }
        status('Usmjerite kameru na barkod žute markice, 10–20 cm udaljeno.' +
            (el('barkodLampa').classList.contains('d-none') ? '' : ' U mraku upalite lampu.'));
        korak();
    }

    document.addEventListener('DOMContentLoaded', () => {
        const m = el('barkodModal');
        m.addEventListener('hide.bs.modal', () => {
            if (!predajem) clearTimeout(tajmerPredaje);
            gotovo = true;
            zaustavi();
        });

        el('barkodLampa').addEventListener('click', () => {
            if (!track) return;
            lampa = !lampa;
            track.applyConstraints({ advanced: [{ torch: lampa }] }).catch(() => {});
            el('barkodLampa').classList.toggle('active', lampa);
        });
        el('barkodZum').addEventListener('click', () => {
            if (!track) return;
            zum = !zum;
            track.applyConstraints({ advanced: [{ zoom: zum ? 2 : 1 }] }).catch(() => {});
            el('barkodZum').classList.toggle('active', zum);
        });

        // Dugmad: data-barkod="#id-polja" (upiše u polje i pošalje formu / pokrene pretragu)
        document.querySelectorAll('[data-barkod]').forEach(b => {
            if (!podrzano) { b.classList.add('d-none'); return; }
            b.addEventListener('click', () => otvori(upit => {
                const polje = document.querySelector(b.dataset.barkod);
                if (!polje) return;
                polje.value = upit;
                polje.dispatchEvent(new Event('input', { bubbles: true }));
                if (b.dataset.barkodPosalji !== undefined && polje.form) {
                    polje.form.requestSubmit ? polje.form.requestSubmit() : polje.form.submit();
                }
            }));
        });
    });

    return { podrzano, otvori, uUpit };
})();
</script>
