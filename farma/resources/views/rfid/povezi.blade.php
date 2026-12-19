@extends('layouts.app')

@section('title', 'Nepoznata RFID markica')

@section('content')
<div class="container mt-4 mb-5" style="max-width: 720px;">

    <div class="card card-farma mb-4">
        <div class="card-header"><i class="bi bi-broadcast me-2"></i>RFID markica nije povezana</div>
        <div class="card-body">
            <form method="POST" action="{{ route('rfid.povezi') }}" id="formPovezi">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">RFID broj</label>
                    <input type="text" name="rfid" id="rfidPolje" class="form-control form-control-lg font-monospace"
                           value="{{ old('rfid', $rfid) }}" inputmode="numeric" autocomplete="off" required
                           placeholder="Skenirajte markicu…">
                    <div class="form-text">Ova markica još nije povezana ni sa jednom ovcom. Pronađite ovcu i potvrdite.</div>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-semibold">Koja je ovca? <small class="text-muted fw-normal">(zadnjih 5 cifara CIPS-a, interni broj ili cijeli CIPS)</small></label>
                    <div class="input-group input-group-lg">
                        <input type="text" id="trazi" class="form-control" inputmode="numeric" autocomplete="off"
                               placeholder="npr. 33669" value="{{ old('cips', $cips) }}">
                        <button type="button" class="btn btn-outline-secondary" data-barkod="#trazi" title="Skeniraj barkod kamerom">
                            <i class="bi bi-camera"></i><span class="d-none d-sm-inline ms-1">Barkod</span>
                        </button>
                    </div>
                </div>
                <div id="kandidati" class="list-group mb-3"></div>

                <input type="hidden" name="cips" id="cipsPolje" value="{{ old('cips', $cips) }}">

                @if(session('rfid_kod') === 'ima_drugi')
                    <div class="form-check mb-3 p-3 border border-warning rounded bg-warning-subtle">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="zamijeni" value="1" id="zamijeni">
                        <label class="form-check-label fw-semibold" for="zamijeni">Da, zamijeni staru markicu ovom novom</label>
                    </div>
                @endif

                <button type="submit" class="btn btn-success btn-lg w-100" id="btnPovezi" disabled>
                    <i class="bi bi-link-45deg me-1"></i>Poveži markicu sa ovcom <span id="odabrana"></span>
                </button>
            </form>
        </div>
    </div>

    <div class="card card-farma">
        <div class="card-body">
            <h6 class="mb-2"><i class="bi bi-plus-circle me-1 text-success"></i>Nova ovca u sistemu?</h6>
            <p class="text-muted small mb-2">Ako ovca još nije registrovana, unesite njen CIPS — RFID će biti popunjen u formi.</p>
            <form class="d-flex gap-2" id="formNova">
                <input type="text" id="noviCips" class="form-control" placeholder="CIPS nove ovce" required>
                <button class="btn btn-outline-success text-nowrap" type="submit">Registruj</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('partials.skener-js')
<script>
(function () {
    const trazi = document.getElementById('trazi');
    const lista = document.getElementById('kandidati');
    const cipsPolje = document.getElementById('cipsPolje');
    const btn = document.getElementById('btnPovezi');
    const odabrana = document.getElementById('odabrana');
    const rfidPolje = document.getElementById('rfidPolje');
    let tajmer = null;

    function odaberi(cips) {
        cipsPolje.value = cips;
        odabrana.textContent = cips;
        btn.disabled = !cips || !rfidPolje.value.trim();
        lista.querySelectorAll('.list-group-item').forEach(el => el.classList.toggle('active', el.dataset.cips === cips));
    }

    async function osvjezi() {
        const ovce = await FarmaSkener.kandidati(trazi.value);
        lista.innerHTML = ovce.length ? '' : (trazi.value.trim() ? '<div class="list-group-item text-muted">Nema ovce za taj unos.</div>' : '');
        ovce.forEach(o => {
            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'list-group-item list-group-item-action py-3';
            el.dataset.cips = o.cips;
            el.innerHTML = '<div class="fw-bold fs-5">' + FarmaSkener.esc(o.cips) + '</div><small>' + FarmaSkener.opisOvce(o) + '</small>';
            el.addEventListener('click', () => odaberi(o.cips));
            lista.appendChild(el);
        });
        if (ovce.length === 1) odaberi(ovce[0].cips);
    }

    trazi.addEventListener('input', () => { clearTimeout(tajmer); tajmer = setTimeout(osvjezi, 250); });
    trazi.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); osvjezi(); } });
    rfidPolje.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); trazi.focus(); } });
    rfidPolje.addEventListener('input', () => odaberi(cipsPolje.value));

    if (trazi.value) osvjezi();
    (rfidPolje.value ? trazi : rfidPolje).focus();

    document.getElementById('formNova').addEventListener('submit', function (e) {
        e.preventDefault();
        const cips = document.getElementById('noviCips').value.trim();
        if (!cips) return;
        const url = @json(url('/registruj')) + '/' + encodeURIComponent(cips) + '?rfid=' + encodeURIComponent(rfidPolje.value.trim());
        window.location.href = url;
    });
})();
</script>
@endpush
