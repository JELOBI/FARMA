@extends('layouts.app')
@section('title', 'Parenja i gravidnost')

@include('partials._stil-panel')

@php
    $datumski = collect($filteri)->keys()->filter(fn ($k) => str_starts_with($k, 'datum'))->count();
    $adresa   = fn (?string $s) => route('admin.parenja', array_filter(['stanje' => $s]) + $filteri);
@endphp

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Parenja i gravidnost</h1>
            <div class="text-muted">{{ $parenja->total() }} u ovom prikazu</div>
        </div>
        <a href="{{ route('izvjestaji.ocekivana') }}" class="btn btn-outline-success no-print"><i class="bi bi-calendar-heart me-1"></i>Očekivana janjenja</a>
    </div>

    <form method="GET" action="{{ route('admin.parenja') }}" class="mb-3 no-print">
        @if($stanje)<input type="hidden" name="stanje" value="{{ $stanje }}">@endif
        <div class="d-flex flex-wrap gap-2">
            <div class="input-group" style="flex: 1 1 260px; max-width: 460px;">
                <input type="search" name="q" class="form-control" placeholder="Broj ili markica…" aria-label="Broj ili markica" value="{{ $filteri['q'] ?? '' }}">
                <button type="submit" class="btn btn-success" aria-label="Traži"><i class="bi bi-search"></i></button>
            </div>
            <select name="stala" class="form-select" style="width: auto;" aria-label="Štala" onchange="this.form.submit()">
                <option value="">Sve štale</option>
                @foreach($stale as $st)
                    <option value="{{ $st->id_stala }}" @selected(($filteri['stala'] ?? '') === (string) $st->id_stala)>{{ $st->naziv }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-outline-success" data-bs-toggle="collapse" data-bs-target="#visefiltera" aria-expanded="{{ $datumski ? 'true' : 'false' }}">
                <i class="bi bi-sliders me-1"></i>Datumi{{ $datumski ? ' (' . $datumski . ')' : '' }}
            </button>
            @if($filteri || $stanje)<a href="{{ route('admin.parenja') }}" class="btn btn-link text-secondary">Očisti</a>@endif
        </div>
        <div class="collapse {{ $datumski ? 'show' : '' }}" id="visefiltera">
            <div class="row g-2 align-items-end mt-1">
                @foreach(['datum_parenja_od' => 'Parenje od', 'datum_parenja_do' => 'Parenje do', 'datum_potvrde_od' => 'Potvrda od', 'datum_potvrde_do' => 'Potvrda do'] as $ime => $natpis)
                    <div class="col-6 col-md-3 col-xl-2">
                        <label class="form-label small mb-1" for="f-{{ $ime }}">{{ $natpis }}</label>
                        <input type="date" name="{{ $ime }}" id="f-{{ $ime }}" class="form-control" value="{{ $filteri[$ime] ?? '' }}">
                    </div>
                @endforeach
                <div class="col-auto"><button type="submit" class="btn btn-success">Prikaži</button></div>
            </div>
        </div>
    </form>

    <div class="d-flex flex-wrap gap-2 mb-3 no-print" role="group" aria-label="Stanje">
        <a class="brza {{ $stanje ? '' : 'izabrana' }}" href="{{ $adresa(null) }}">Sva <b>{{ $ukupno }}</b></a>
        @foreach(\App\Models\Parenje::STANJA as $kljuc => $natpis)
            <a class="brza {{ $stanje === $kljuc ? 'izabrana' : '' }}" href="{{ $adresa($kljuc) }}">{{ $natpis }} <b>{{ $brojevi[$kljuc] }}</b></a>
        @endforeach
    </div>

    <section class="panel">
        <div class="panel-naslov">
            <span class="small text-muted">Hrana: 1–2. mjesec standardna, od 3. mjeseca kvalitetna. Za upis više ovaca odjednom označi kvačice.</span>
        </div>

        <div id="bulk-toolbar" class="d-none px-3 py-2 border-bottom bg-light">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="fw-semibold text-success me-1">
                    <i class="bi bi-check2-square me-1"></i><span id="bulk-count">0</span> odabrano
                </span>
                <div class="vr"></div>
                <label class="mb-0 small fw-semibold text-secondary" for="bulk-datum-parenja">Parenje:</label>
                <input type="date" id="bulk-datum-parenja" class="form-control form-control-sm" style="width:auto">
                <button type="button" id="bulk-parenje-btn" class="btn btn-sm btn-outline-success">Dodaj parenje</button>
                <div class="vr"></div>
                <label class="mb-0 small fw-semibold text-secondary" for="bulk-datum-potvrde">Gravidnost potvrđena:</label>
                <input type="date" id="bulk-datum-potvrde" class="form-control form-control-sm" style="width:auto">
                <button type="button" id="bulk-naparene-btn" class="btn btn-sm btn-success">Potvrdi</button>
                <div class="vr"></div>
                <button type="button" id="bulk-deselect" class="btn btn-sm btn-outline-secondary">Poništi odabir</button>
            </div>
        </div>

        <table class="table table-hover mb-0 align-middle lista-ovaca">
            <thead>
                <tr>
                    <th class="text-center" style="width:36px"><input type="checkbox" id="select-all" class="form-check-input mt-0" aria-label="Odaberi sve"></th>
                    <th scope="col">Ovca</th>
                    <th scope="col">Štala / tor</th>
                    <th scope="col">Status</th>
                    <th scope="col">Parenje</th>
                    <th scope="col">Potvrda</th>
                    <th scope="col">Gravidnost</th>
                    <th scope="col">Očekivano janjenje</th>
                </tr>
            </thead>
            <tbody>
                @forelse($parenja as $par)
                    @php
                        $o      = $par->ovca;
                        $ishod  = $par->ishod;
                        $mj     = max(1, $par->mjesec_gravidnosti);
                        $dana   = (int) today()->diffInDays($par->ocekivano, false);
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="form-check-input mt-0 row-checkbox" value="{{ $par->id_ovca }}" aria-label="Odaberi {{ $par->id_ovca }}" @disabled(!$o)></td>
                        <td class="glavna">
                            @if($o)<a href="{{ route('ovca.detalji', $o->cips) }}" class="veza-zelena">{{ $o->cips }}</a>@else{{ $par->id_ovca }}@endif
                            @if($o?->interni_broj)<div class="small text-muted">{{ $o->interni_broj }}</div>@endif
                        </td>
                        <td>@if($o)@include('pregled._smjestaj', ['o' => $o])@else—@endif</td>
                        <td data-naziv="Status">@if($o?->statusRel)<span class="oznaka">{{ $o->statusRel->naziv }}</span>@else—@endif</td>
                        <td data-naziv="Parenje">{{ $par->datum_parenja->format('d.m.Y') }}</td>
                        <td data-naziv="Potvrda">{{ $par->datum_potvrde?->format('d.m.Y') ?? '—' }}</td>
                        <td>
                            @if($ishod)
                                <span class="oznaka">{{ $ishod }}</span>
                            @elseif(!$par->datum_potvrde)
                                <span class="oznaka oznaka-zuta">nije potvrđena</span>
                            @elseif($mj >= 5)
                                <span class="oznaka oznaka-zelena">{{ $mj }}. mjesec</span>@if($dana >= 0) <span class="small text-muted">bliži se janjenje</span>@endif
                            @else
                                <span class="oznaka oznaka-zelena">{{ $mj }}. mjesec</span> <span class="small text-muted">{{ $mj >= 3 ? 'kvalitetna' : 'standardna' }} hrana</span>
                            @endif
                        </td>
                        <td @unless($ishod) data-naziv="Očekivano" @endunless>
                            @unless($ishod)
                                {{ $par->ocekivano->format('d.m.Y') }}
                                @if($dana < 0)<span class="oznaka oznaka-zuta">kasni {{ -$dana }} d.</span>@endif
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Nema parenja za ovaj izbor.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($parenja->hasPages())<div class="panel-tijelo no-print">{{ $parenja->links() }}</div>@endif
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const csrfToken  = document.querySelector('meta[name="csrf-token"]').content;
    const bulkToolbar = document.getElementById('bulk-toolbar');
    const bulkCount   = document.getElementById('bulk-count');
    const selectAllCb = document.getElementById('select-all');

    // Vraća deduplicirani niz CIPS-ova odabranih redova
    function getCheckedCips() {
        const set = new Set(
            [...document.querySelectorAll('.row-checkbox:checked')].map(cb => cb.value)
        );
        return [...set];
    }

    function updateBulkToolbar() {
        const checked = document.querySelectorAll('.row-checkbox:checked').length;
        bulkCount.textContent = checked;
        bulkToolbar.classList.toggle('d-none', checked === 0);

        const all = document.querySelectorAll('.row-checkbox').length;
        selectAllCb.checked       = all > 0 && checked === all;
        selectAllCb.indeterminate = checked > 0 && checked < all;
    }

    selectAllCb.addEventListener('change', function () {
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = this.checked);
        updateBulkToolbar();
    });

    document.querySelectorAll('.row-checkbox').forEach(cb => {
        cb.addEventListener('change', updateBulkToolbar);
    });

    document.getElementById('bulk-deselect').addEventListener('click', function () {
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
        selectAllCb.checked = false;
        updateBulkToolbar();
    });

    function formatDate(isoDate) {
        const [y, m, d] = isoDate.split('-');
        return `${d}.${m}.${y}`;
    }

    // ── Bulk dodaj parenje ────────────────────────────────────────────────
    document.getElementById('bulk-parenje-btn').addEventListener('click', async function () {
        const cips = getCheckedCips();
        if (!cips.length) return;

        const datum = document.getElementById('bulk-datum-parenja').value;
        if (!datum) {
            alert('Unesite datum parenja.');
            document.getElementById('bulk-datum-parenja').focus();
            return;
        }

        if (!confirm(`Dodati parenje (${formatDate(datum)}) za ${cips.length} odabranih ovaca?`)) return;

        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        try {
            const resp = await fetch('{{ url("admin/ovce/bulk-parenje") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ cips, datum_parenja: datum }),
            });
            const data = await resp.json();
            if (!resp.ok) throw new Error(data.message || 'Greška');

            alert(`Parenje evidentirano za ${data.created} ovaca.`);
            location.reload(); // brojevi i stanja se računaju na serveru
        } catch (e) {
            alert('Greška: ' + e.message);
        } finally {
            this.disabled = false;
            this.textContent = 'Dodaj parenje';
        }
    });

    // ── Bulk potvrdi naparenu ─────────────────────────────────────────────
    document.getElementById('bulk-naparene-btn').addEventListener('click', async function () {
        const cips = getCheckedCips();
        if (!cips.length) return;

        const datum = document.getElementById('bulk-datum-potvrde').value;
        if (!datum) {
            alert('Unesite datum potvrde gravidnosti.');
            document.getElementById('bulk-datum-potvrde').focus();
            return;
        }

        if (!confirm(`Potvrditi gravidnost (${formatDate(datum)}) za ${cips.length} odabranih ovaca?`)) return;

        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        try {
            const resp = await fetch('{{ url("admin/ovce/bulk-potvrdi-naparenu") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ cips, datum_potvrde: datum }),
            });
            const data = await resp.json();
            if (!resp.ok) throw new Error(data.message || 'Greška');

            const msg = data.preskoceno > 0
                ? `Gravidnost potvrđena za ${data.azurirano} ovaca. ${data.preskoceno} preskočeno (nema otvorenog parenja).`
                : `Gravidnost potvrđena za ${data.azurirano} ovaca.`;
            alert(msg);
            location.reload();
        } catch (e) {
            alert('Greška: ' + e.message);
        } finally {
            this.disabled = false;
            this.textContent = 'Potvrdi';
        }
    });
})();
</script>
@endpush
