{{-- Zajednički JS za skeniranje: zvuk, vibracija, pretraga kandidata, JSON pozivi --}}
<style>
    .farma-tastatura { display: grid; grid-template-columns: repeat(3, 1fr); gap: .4rem; }
    .farma-tastatura .farma-tastatura-ok { grid-column: 1 / -1; }
    .skener-polje { font-size: 1.6rem; font-family: ui-monospace, monospace; text-align: center; }
    .skener-status { min-height: 5.5rem; border-radius: 12px; transition: background-color .2s; }
</style>
<script>
window.FarmaSkener = (function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const URL_KANDIDATI = @json(route('ovca.kandidati'));
    let audioCtx = null;

    function ton(frekvencija, trajanjeMs, pauzaMs = 0) {
        try {
            audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = 'square';
            osc.frequency.value = frekvencija;
            gain.gain.value = 0.08;
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            const start = audioCtx.currentTime + pauzaMs / 1000;
            osc.start(start);
            osc.stop(start + trajanjeMs / 1000);
        } catch (e) { /* zvuk nije obavezan */ }
    }

    function signal(vrsta) {
        if (vrsta === 'ok') {
            ton(1800, 90);
            navigator.vibrate && navigator.vibrate(60);
        } else if (vrsta === 'upozorenje') {
            ton(900, 120); ton(900, 120, 180);
            navigator.vibrate && navigator.vibrate([80, 60, 80]);
        } else {
            ton(300, 450);
            navigator.vibrate && navigator.vibrate([250, 100, 250]);
        }
    }

    async function posalji(url, podaci, metoda = 'POST') {
        let res;
        try { res = await fetch(url, {
            method: metoda,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
            },
            body: metoda === 'GET' ? undefined : JSON.stringify(podaci || {}),
        }); } catch (e) {
            return { status: 'greska', poruka: 'Nema veze sa serverom. Provjerite internet i pokušajte ponovo.', _http: 0 };
        }
        let json = {};
        try { json = await res.json(); } catch (e) {}
        if (res.status === 422 && json.errors) {
            json.status = json.status || 'greska';
            json.poruka = Object.values(json.errors).flat().join(' ');
        } else if (res.status === 419) {
            json = { status: 'greska', poruka: 'Sesija je istekla — osvježite stranicu (F5).' };
        } else if (!res.ok && !json.poruka) {
            json = { status: 'greska', poruka: 'Greška na serveru (' + res.status + ').' };
        }
        json._http = res.status;
        return json;
    }

    async function kandidati(q) {
        if (!q || !q.trim()) return [];
        const res = await fetch(URL_KANDIDATI + '?q=' + encodeURIComponent(q.trim()), {
            headers: { 'Accept': 'application/json' },
        });
        return res.ok ? res.json() : [];
    }

    /**
     * Pretraga ovce dok se kuca. Čim se unos promijeni, stari pogodak prestaje
     * važiti, a zakašnjeli odgovor za stari unos se odbacuje — da se markica
     * nikad ne poveže sa ovcom od prethodnog unosa.
     */
    function trazilica(polje, prikazi, naPromjenu) {
        let tajmer = null, redni = 0;
        async function trazi() {
            clearTimeout(tajmer);
            const moj = ++redni;
            const ovce = await kandidati(polje.value);
            if (moj === redni) prikazi(ovce);
        }
        polje.addEventListener('input', () => {
            redni++;
            naPromjenu();
            clearTimeout(tajmer);
            tajmer = setTimeout(trazi, 250);
        });
        return trazi;
    }

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function opisOvce(o) {
        return [
            o.interni_broj ? 'Interni: ' + esc(o.interni_broj) : null,
            esc(o.spol || ''),
            esc((o.stala || '—') + (o.tor ? ' / ' + o.tor : '')),
            o.rfid ? '<i class="bi bi-broadcast"></i> ima RFID' : null,
            o.u_stadu ? null : '<span class="text-danger">' + esc(o.izlazak || 'Nije u stadu') + '</span>',
        ].filter(Boolean).join(' · ');
    }

    /**
     * Numerička tastatura na ekranu. Kad je RFID čitač spojen kao Bluetooth
     * tastatura, telefon često sakrije svoju tastaturu — ova je uvijek tu.
     */
    function tastatura(kontejner, polje, onOk, opcije = {}) {
        const tipke = ['1','2','3','4','5','6','7','8','9', opcije.decimalna ? ',' : 'C', '0', '⌫'];
        kontejner.innerHTML = '';
        kontejner.classList.add('farma-tastatura');
        tipke.forEach(t => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-light border fs-4 py-3';
            b.textContent = t;
            b.addEventListener('click', () => {
                if (t === '⌫') polje.value = polje.value.slice(0, -1);
                else if (t === 'C') polje.value = '';
                else if (t === ',') { if (!polje.value.includes('.')) polje.value += polje.value ? '.' : '0.'; }
                else polje.value += t;
                polje.dispatchEvent(new Event('input', { bubbles: true }));
            });
            kontejner.appendChild(b);
        });
        const ok = document.createElement('button');
        ok.type = 'button';
        ok.className = 'btn btn-success fs-4 py-3 farma-tastatura-ok';
        ok.innerHTML = opcije.okTekst || '<i class="bi bi-check-lg"></i> OK';
        ok.addEventListener('click', () => onOk && onOk());
        kontejner.appendChild(ok);
    }

    return { signal, posalji, kandidati, trazilica, esc, opisOvce, tastatura };
})();
</script>
