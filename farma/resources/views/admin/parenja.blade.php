@extends('layouts.app')
@section('title', 'Pregled parenja i gravidnosti')

@section('content')
<div class="container-fluid mt-4 mb-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="bi bi-gender-female me-2 text-success"></i>Parenja i gravidnost</h2>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-success">
            <i class="bi bi-bar-chart-line me-1"></i>Dashboard
        </a>
    </div>

    {{-- Filteri --}}
    <div class="card card-farma mb-4">
        <div class="card-header"><i class="bi bi-funnel me-2"></i>Filteri</div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.parenja') }}">
                <div class="row g-2 align-items-end">
                    <div class="col-12">
                        <span class="text-muted small fw-semibold"><i class="bi bi-calendar-event me-1"></i>Datum parenja</span>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label form-label-sm mb-1">Od</label>
                        <input type="date" name="datum_parenja_od" class="form-control form-control-sm"
                               value="{{ request('datum_parenja_od') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label form-label-sm mb-1">Do</label>
                        <input type="date" name="datum_parenja_do" class="form-control form-control-sm"
                               value="{{ request('datum_parenja_do') }}">
                    </div>
                    <div class="col-md-1 d-flex align-items-end pb-1">
                        <div class="vr mx-2 h-100"></div>
                    </div>
                    <div class="col-12 mt-1">
                        <span class="text-muted small fw-semibold"><i class="bi bi-patch-check me-1"></i>Datum potvrde gravidnosti</span>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label form-label-sm mb-1">Od</label>
                        <input type="date" name="datum_potvrde_od" class="form-control form-control-sm"
                               value="{{ request('datum_potvrde_od') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label form-label-sm mb-1">Do</label>
                        <input type="date" name="datum_potvrde_do" class="form-control form-control-sm"
                               value="{{ request('datum_potvrde_do') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label form-label-sm mb-1">Status gravidnosti</label>
                        <select name="naparene" class="form-select form-select-sm">
                            <option value="">Sve (naparene + nenaparene)</option>
                            <option value="1" {{ request('naparene') === '1' ? 'selected' : '' }}>Samo naparene</option>
                            <option value="0" {{ request('naparene') === '0' ? 'selected' : '' }}>Samo nenaparene</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label form-label-sm mb-1">Štala</label>
                        <select name="stala" class="form-select form-select-sm">
                            <option value="">Sve štale</option>
                            @foreach($stale as $st)
                                <option value="{{ $st->id_stala }}" {{ request('stala') == $st->id_stala ? 'selected' : '' }}>
                                    {{ $st->naziv }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-success btn-sm w-100">
                            <i class="bi bi-search me-1"></i>Filtriraj
                        </button>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <a href="{{ route('admin.parenja') }}" class="btn btn-outline-secondary btn-sm w-100">
                            <i class="bi bi-x me-1"></i>Resetuj
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Sumarni prikaz --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #6c757d !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-secondary">{{ $ukupno }}</div>
                    <div class="text-muted small">Ukupno zapisa</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #198754 !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-success">{{ $napareneCount }}</div>
                    <div class="text-muted small">Naparene</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #ffc107 !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-warning">{{ $nenaparene }}</div>
                    <div class="text-muted small">Nenaparene</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0dcaf0 !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold" style="color:#0dcaf0">{{ $standardna }}</div>
                    <div class="text-muted small">Standardna hrana (mj. 1–2)</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #2d6a4f !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-success">{{ $kvalitetna }}</div>
                    <div class="text-muted small">Kvalitetna hrana (mj. 3+)</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabela --}}
    <div class="card card-farma">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-table me-2"></i>Lista parenja</span>
            <div class="d-flex align-items-center gap-3">
                <small class="text-white-50"><i class="bi bi-check2-square me-1"></i>Odaberite redove za bulk akcije</small>
                <span class="badge bg-light text-dark">{{ $parenja->total() }} zapisa</span>
            </div>
        </div>

        {{-- Bulk toolbar --}}
        <div id="bulk-toolbar" class="d-none px-3 py-2 border-bottom bg-light">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="fw-semibold text-success me-1">
                    <i class="bi bi-check2-square me-1"></i><span id="bulk-count">0</span> odabrano
                </span>
                <div class="vr"></div>
                <label class="form-label mb-0 small fw-semibold text-secondary">Parenje:</label>
                <input type="date" id="bulk-datum-parenja" class="form-control form-control-sm" style="width:auto" title="Datum parenja">
                <button id="bulk-parenje-btn" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-gender-female me-1"></i>Dodaj parenje
                </button>
                <div class="vr"></div>
                <label class="form-label mb-0 small fw-semibold text-secondary">Naparene:</label>
                <input type="date" id="bulk-datum-potvrde" class="form-control form-control-sm" style="width:auto" title="Datum potvrde gravidnosti">
                <button id="bulk-naparene-btn" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-patch-check me-1"></i>Potvrdi naparenu
                </button>
                <div class="vr"></div>
                <button id="bulk-deselect" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x"></i> Poništi odabir
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            @if($parenja->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="bi bi-search" style="font-size: 3rem; opacity: 0.2;"></i>
                    <p class="mt-3">Nema zapisa za odabrane filtere.</p>
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle" id="parenja-table">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center" style="width:36px">
                                <input type="checkbox" id="select-all" class="form-check-input mt-0" title="Odaberi sve">
                            </th>
                            <th>Ovca (CIPS)</th>
                            <th>Štala / Tor</th>
                            <th>Status ovce</th>
                            <th>Datum parenja</th>
                            <th>Datum potvrde</th>
                            <th>Mjesec gravidnosti</th>
                            <th>Preporuka za hranu</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($parenja as $par)
                        @php $mj = $par->datum_potvrde ? $par->mjesec_gravidnosti : null; @endphp
                        <tr data-cips="{{ $par->id_ovca }}"
                            data-parenje-id="{{ $par->id }}"
                            data-datum-parenja="{{ $par->datum_parenja->format('Y-m-d') }}"
                            data-confirmed="{{ $par->datum_potvrde ? '1' : '0' }}">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input mt-0 row-checkbox" value="{{ $par->id_ovca }}">
                            </td>
                            <td>
                                <a href="{{ route('ovca.detalji', $par->id_ovca) }}"
                                   class="fw-bold text-decoration-none text-success">
                                    {{ $par->id_ovca }}
                                </a>
                                @if($par->ovca?->uginuce)
                                    <span class="badge badge-uginula ms-1">{{ $par->ovca->razlog_izlaska_naziv }}</span>
                                @endif
                            </td>
                            <td class="small text-muted">
                                {{ $par->ovca?->stalaRel?->naziv ?? '—' }}
                                @if($par->ovca?->torRel) / {{ $par->ovca->torRel->naziv }} @endif
                            </td>
                            <td class="cell-status">
                                @if($par->ovca?->statusRel)
                                    <span class="badge bg-secondary small">{{ $par->ovca->statusRel->naziv }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $par->datum_parenja->format('d.m.Y') }}</td>
                            <td class="cell-potvrde">
                                @if($par->datum_potvrde)
                                    <span class="text-success fw-semibold">
                                        <i class="bi bi-check-circle me-1"></i>{{ $par->datum_potvrde->format('d.m.Y') }}
                                    </span>
                                @else
                                    <span class="text-muted fst-italic">Nije potvrđena</span>
                                @endif
                            </td>
                            <td class="cell-mjesec">
                                @if($mj !== null)
                                    @if($mj >= 5)
                                        <span class="badge bg-danger">{{ $mj }}. mj.</span>
                                    @elseif($mj >= 3)
                                        <span class="badge bg-success">{{ $mj }}. mj.</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $mj }}. mj.</span>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="cell-hrana">
                                @if($mj !== null)
                                    @if($mj >= 5)
                                        <span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i>Bliži se janjenje</span>
                                    @elseif($mj >= 3)
                                        <span class="badge bg-success"><i class="bi bi-star-fill me-1"></i>Kvalitetna hrana</span>
                                    @else
                                        <span class="badge bg-secondary"><i class="bi bi-dash me-1"></i>Standardna hrana</span>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('ovca.detalji', $par->id_ovca) }}"
                                   class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
        @if($parenja->hasPages())
        <div class="card-footer bg-white">
            {{ $parenja->links() }}
        </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
(function () {
    const csrfToken  = document.querySelector('meta[name="csrf-token"]').content;
    const bulkToolbar = document.getElementById('bulk-toolbar');
    const bulkCount   = document.getElementById('bulk-count');
    const selectAllCb = document.getElementById('select-all');

    if (!bulkToolbar) return; // Nema tabele (prazni rezultati)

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

    // ── Helpers za ažuriranje ćelija nakon bulk akcije ────────────────────

    function mjBadgeHtml(mj) {
        if (mj >= 5) return `<span class="badge bg-danger">${mj}. mj.</span>`;
        if (mj >= 3) return `<span class="badge bg-success">${mj}. mj.</span>`;
        return `<span class="badge bg-secondary">${mj}. mj.</span>`;
    }

    function hranaBadgeHtml(mj) {
        if (mj >= 5) return `<span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i>Bliži se janjenje</span>`;
        if (mj >= 3) return `<span class="badge bg-success"><i class="bi bi-star-fill me-1"></i>Kvalitetna hrana</span>`;
        return `<span class="badge bg-secondary"><i class="bi bi-dash me-1"></i>Standardna hrana</span>`;
    }

    function formatDate(isoDate) {
        const [y, m, d] = isoDate.split('-');
        return `${d}.${m}.${y}`;
    }

    function daysBetween(dateStr) {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const d = new Date(dateStr);
        return Math.floor((today - d) / 86400000);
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

            // Ažuriraj status badge za sve redove s tim CIPS-om
            if (data.status_id && data.status_naziv) {
                cips.forEach(c => {
                    document.querySelectorAll(`tr[data-cips="${c}"] .cell-status`).forEach(cell => {
                        cell.innerHTML = `<span class="badge bg-secondary small">${data.status_naziv}</span>`;
                    });
                });
            }

            bulkToolbar.style.background = 'rgba(25,135,84,0.12)';
            setTimeout(() => bulkToolbar.style.background = '', 600);
            document.getElementById('bulk-datum-parenja').value = '';
            alert(`Parenje evidentirano za ${data.created} ovaca.`);
        } catch (e) {
            alert('Greška: ' + e.message);
        } finally {
            this.disabled = false;
            this.innerHTML = '<i class="bi bi-gender-female me-1"></i>Dodaj parenje';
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

        if (!confirm(`Potvrditi naparenu (${formatDate(datum)}) za ${cips.length} odabranih ovaca?`)) return;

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

            // Ažuriraj redove koji su sada potvrđeni (samo nepotvrđeni redovi tog CIPS-a)
            cips.forEach(c => {
                document.querySelectorAll(`tr[data-cips="${c}"][data-confirmed="0"]`).forEach(row => {
                    const datumParenja = row.dataset.datumParenja;
                    // Provjeri da datum potvrde nije prije datuma parenja
                    if (datum < datumParenja) return;

                    const days = daysBetween(datumParenja);
                    const mj   = Math.floor(days / 30) + 1;

                    row.dataset.confirmed = '1';
                    row.querySelector('.cell-potvrde').innerHTML =
                        `<span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>${formatDate(datum)}</span>`;
                    row.querySelector('.cell-mjesec').innerHTML = mjBadgeHtml(mj);
                    row.querySelector('.cell-hrana').innerHTML  = hranaBadgeHtml(mj);
                });

                // Status badge
                if (data.status_id && data.status_naziv) {
                    document.querySelectorAll(`tr[data-cips="${c}"] .cell-status`).forEach(cell => {
                        cell.innerHTML = `<span class="badge bg-secondary small">${data.status_naziv}</span>`;
                    });
                }
            });

            bulkToolbar.style.background = 'rgba(25,135,84,0.12)';
            setTimeout(() => bulkToolbar.style.background = '', 600);
            document.getElementById('bulk-datum-potvrde').value = '';

            const msg = data.preskoceno > 0
                ? `Gravidnost potvrđena za ${data.azurirano} ovaca. ${data.preskoceno} preskočeno (nema otvorenog parenja).`
                : `Gravidnost potvrđena za ${data.azurirano} ovaca.`;
            alert(msg);
        } catch (e) {
            alert('Greška: ' + e.message);
        } finally {
            this.disabled = false;
            this.innerHTML = '<i class="bi bi-patch-check me-1"></i>Potvrdi naparenu';
        }
    });
})();
</script>
@endpush
