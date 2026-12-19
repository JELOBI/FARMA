@extends('layouts.app')

@section('title', 'Sve ovce')

@section('content')
<div class="container-fluid mt-4 mb-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="bi bi-list-ul me-2 text-success"></i>Sve ovce</h2>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-success">
            <i class="bi bi-bar-chart-line me-1"></i>Dashboard
        </a>
    </div>

    {{-- Filteri --}}
    <div class="card card-farma mb-4">
        <div class="card-header">
            <i class="bi bi-funnel me-2"></i>Filteri
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.ovce') }}">
                <div class="row g-2">
                    <div class="col-md-2">
                        <input type="text" name="cips" class="form-control form-control-sm"
                               placeholder="CIPS..." value="{{ request('cips') }}">
                    </div>
                    <div class="col-md-2">
                        <select name="spol" class="form-select form-select-sm">
                            <option value="">Svi spolovi</option>
                            @foreach($spolovi as $s)
                                <option value="{{ $s->id_spol }}" {{ request('spol') == $s->id_spol ? 'selected' : '' }}>
                                    {{ $s->naziv }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="stala" id="filter-stala" class="form-select form-select-sm">
                            <option value="">Sve štale</option>
                            @foreach($stale as $st)
                                <option value="{{ $st->id_stala }}" {{ request('stala') == $st->id_stala ? 'selected' : '' }}>
                                    {{ $st->naziv }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="tor" id="filter-tor" class="form-select form-select-sm">
                            <option value="">Svi torovi</option>
                            @foreach($torovi as $t)
                                <option value="{{ $t->id_tor }}"
                                    data-stala="{{ $t->id_stala }}"
                                    {{ request('tor') == $t->id_tor ? 'selected' : '' }}>
                                    {{ $t->naziv }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="klasifikacija" class="form-select form-select-sm">
                            <option value="">Sve klasifikacije</option>
                            @foreach($klasifikacije as $k)
                                <option value="{{ $k->id_klasifikacija }}" {{ request('klasifikacija') == $k->id_klasifikacija ? 'selected' : '' }}>
                                    {{ $k->naziv }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="vrsta" class="form-select form-select-sm">
                            <option value="">Sve vrste</option>
                            @foreach($vrste as $v)
                                <option value="{{ $v->id_vrsta }}" {{ request('vrsta') == $v->id_vrsta ? 'selected' : '' }}>
                                    {{ $v->naziv }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">Svi statusi</option>
                            @foreach($statusi as $st)
                                <option value="{{ $st->id_status }}" {{ request('status') == $st->id_status ? 'selected' : '' }}>
                                    {{ $st->naziv }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="uginuce" class="form-select form-select-sm">
                            <option value="">Sve (žive + uginule)</option>
                            <option value="0" {{ request('uginuce') === '0' ? 'selected' : '' }}>Samo žive</option>
                            <option value="1" {{ request('uginuce') === '1' ? 'selected' : '' }}>Samo uginule</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success btn-sm w-100">
                            <i class="bi bi-search me-1"></i>Filtriraj
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ route('admin.ovce') }}" class="btn btn-outline-secondary btn-sm w-100">
                            <i class="bi bi-x me-1"></i>Resetuj
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabela ovaca --}}
    <div class="card card-farma">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-table me-2"></i>Lista ovaca</span>
            <div class="d-flex align-items-center gap-3">
                <small class="text-white-50"><i class="bi bi-pencil-square me-1"></i>Kliknite red pa ćeliju za uređivanje</small>
                <span class="badge bg-light text-dark">Ukupno: {{ $ovce->total() }}</span>
            </div>
        </div>
        {{-- Bulk edit toolbar --}}
        <div id="bulk-toolbar" class="d-none px-3 py-2 border-bottom bg-light">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="fw-semibold text-success me-1">
                    <i class="bi bi-check2-square me-1"></i><span id="bulk-count">0</span> odabrano
                </span>
                <div class="vr"></div>
                <select id="bulk-klasifikacija" class="form-select form-select-sm" style="width:auto">
                    <option value="">Klasifikacija...</option>
                    @foreach($klasifikacije as $k)
                        <option value="{{ $k->id_klasifikacija }}">{{ $k->naziv }}</option>
                    @endforeach
                </select>
                <div class="vr"></div>
                <select id="bulk-stala" class="form-select form-select-sm" style="width:auto">
                    <option value="">Štala...</option>
                    @foreach($stale as $s)
                        <option value="{{ $s->id_stala }}">{{ $s->naziv }}</option>
                    @endforeach
                </select>
                <select id="bulk-tor" class="form-select form-select-sm" style="width:auto">
                    <option value="">Tor...</option>
                    @foreach($torovi as $t)
                        <option value="{{ $t->id_tor }}">{{ $t->naziv }}</option>
                    @endforeach
                </select>
                <div class="vr"></div>
                <select id="bulk-status" class="form-select form-select-sm" style="width:auto">
                    <option value="">Status...</option>
                    @foreach($statusi as $s)
                        <option value="{{ $s->id_status }}">{{ $s->naziv }}</option>
                    @endforeach
                </select>
                <div class="vr"></div>
                <select id="bulk-uginuce" class="form-select form-select-sm" style="width:auto">
                    <option value="">Stanje...</option>
                    <option value="0">Živa</option>
                    <option value="1">Uginula</option>
                </select>
                <div class="vr"></div>
                <select id="bulk-chekiraj" class="form-select form-select-sm" style="width:auto">
                    <option value="">U štali...</option>
                    <option value="1">Da</option>
                    <option value="0">Ne</option>
                </select>
                <div class="vr"></div>
                <button id="bulk-apply-btn" class="btn btn-sm btn-success">
                    <i class="bi bi-check2 me-1"></i>Primijeni
                </button>
                <button id="bulk-deselect" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x"></i> Poništi odabir
                </button>
                <div class="vr mx-1"></div>
                <label class="form-label mb-0 small fw-semibold text-secondary">Parenje:</label>
                <input type="date" id="bulk-datum-parenja" class="form-control form-control-sm" style="width:auto" title="Datum parenja">
                <button id="bulk-parenje-btn" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-gender-female me-1"></i>Dodaj parenje
                </button>
                <div class="vr mx-1"></div>
                <label class="form-label mb-0 small fw-semibold text-secondary">Naparene:</label>
                <input type="date" id="bulk-datum-potvrde" class="form-control form-control-sm" style="width:auto" title="Datum potvrde gravidnosti">
                <button id="bulk-naparene-btn" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-patch-check me-1"></i>Potvrdi naparenu
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            @if($ovce->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="bi bi-search" style="font-size: 3rem; opacity: 0.2;"></i>
                    <p class="mt-3">Nema rezultata za odabrane filtere.</p>
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle" id="ovce-table">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center" style="width:36px">
                                <input type="checkbox" id="select-all" class="form-check-input mt-0" title="Odaberi sve">
                            </th>
                            <th>CIPS</th>
                            <th class="d-none">Red. br.</th>
                            <th class="d-none">Int. br.</th>
                            <th>Spol</th>
                            <th class="d-none">Vrsta</th>
                            <th>Klasifikacija</th>
                            <th>Štala</th>
                            <th>Tor</th>
                            <th>Status</th>
                            <th>Stanje</th>
                            <th title="U štali?">U štali</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ovce as $ovca)
                        <tr class="{{ $ovca->uginuce ? 'table-secondary text-muted' : '' }}" data-cips="{{ $ovca->cips }}">
                            <td class="text-center" onclick="event.stopPropagation()">
                                <input type="checkbox" class="form-check-input mt-0 row-checkbox" value="{{ $ovca->cips }}">
                            </td>
                            <td>
                                <a href="{{ route('ovca.detalji', $ovca->cips) }}"
                                   class="fw-bold text-decoration-none text-success">
                                    {{ $ovca->cips }}
                                </a>
                            </td>
                            <td class="d-none editable-cell editable-text" data-field="redni_broj"
                                data-value="{{ $ovca->redni_broj }}">
                                <span class="cell-display">{{ $ovca->redni_broj ?? '—' }}</span>
                            </td>
                            <td class="d-none editable-cell editable-text" data-field="interni_broj"
                                data-value="{{ $ovca->interni_broj }}">
                                <span class="cell-display">{{ $ovca->interni_broj ?? '—' }}</span>
                            </td>
                            <td class="editable-cell editable-select" data-field="spol"
                                data-value="{{ $ovca->spol }}">
                                <span class="cell-display">{{ $ovca->spolRel->naziv ?? '—' }}</span>
                            </td>
                            <td class="d-none editable-cell editable-select" data-field="vrsta"
                                data-value="{{ $ovca->vrsta }}">
                                <span class="cell-display">{{ $ovca->vrstaRel->naziv ?? '—' }}</span>
                            </td>
                            <td class="editable-cell editable-select" data-field="klasifikacija"
                                data-value="{{ $ovca->klasifikacija }}">
                                <span class="cell-display">{{ $ovca->klasifikacijaRel->naziv ?? '—' }}</span>
                            </td>
                            <td class="editable-cell editable-select" data-field="stala"
                                data-value="{{ $ovca->stala }}">
                                <span class="cell-display">{{ $ovca->stalaRel->naziv ?? '—' }}</span>
                            </td>
                            <td class="editable-cell editable-select" data-field="tor"
                                data-value="{{ $ovca->tor }}">
                                <span class="cell-display">{{ $ovca->torRel->naziv ?? '—' }}</span>
                            </td>
                            <td class="editable-cell editable-select" data-field="status"
                                data-value="{{ $ovca->status }}">
                                <span class="cell-display">
                                    @if($ovca->statusRel)
                                        <span class="badge bg-secondary small">{{ $ovca->statusRel->naziv }}</span>
                                    @else
                                        —
                                    @endif
                                </span>
                            </td>
                            <td>
                                @if($ovca->uginuce)
                                    <span class="badge badge-uginula"><i class="bi bi-x-circle me-1"></i>{{ $ovca->razlog_izlaska_naziv }}</span>
                                @else
                                    <span class="badge badge-ziva"><i class="bi bi-check-circle me-1"></i>Živa</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <button type="button"
                                    class="btn btn-sm chekiraj-toggle {{ $ovca->chekiraj ? 'btn-success' : 'btn-outline-secondary' }}"
                                    data-cips="{{ $ovca->cips }}"
                                    data-value="{{ $ovca->chekiraj ? 1 : 0 }}"
                                    title="{{ $ovca->chekiraj ? 'U štali — kliknite da uklonite' : 'Nije u štali — kliknite da označite' }}">
                                    <i class="bi {{ $ovca->chekiraj ? 'bi-house-check-fill' : 'bi-house' }}"></i>
                                </button>
                            </td>
                            <td>
                                <a href="{{ route('ovca.detalji', $ovca->cips) }}"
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
        @if($ovce->hasPages())
        <div class="card-footer bg-white">
            {{ $ovce->links() }}
        </div>
        @endif
    </div>

</div>

<style>
/* Rows are clickable to activate */
#ovce-table tbody tr {
    cursor: pointer;
}
#ovce-table tbody tr.row-active {
    outline: 2px solid #2d6a4f;
    outline-offset: -2px;
    background: rgba(45, 106, 79, 0.06) !important;
}
/* Editable cells - only show affordance when row is active */
.editable-cell {
    position: relative;
}
tr.row-active .editable-cell {
    cursor: text;
}
tr.row-active .editable-cell:hover .cell-display {
    background: rgba(45, 106, 79, 0.12);
    border-radius: 4px;
    padding: 1px 4px;
}
tr.row-active .editable-cell.editable-select {
    cursor: pointer;
}
.editable-cell .inline-input,
.editable-cell .inline-select {
    font-size: 0.8rem;
    padding: 2px 4px;
    min-width: 80px;
    border: 1px solid #2d6a4f;
    border-radius: 4px;
    outline: none;
}
.editable-cell.saving {
    opacity: 0.6;
}
.editable-cell.saved .cell-display {
    animation: flash-green 0.5s ease;
}
.editable-cell.error .cell-display {
    animation: flash-red 0.5s ease;
}
@keyframes flash-green {
    0%   { background: rgba(25, 135, 84, 0.3); }
    100% { background: transparent; }
}
@keyframes flash-red {
    0%   { background: rgba(220, 53, 69, 0.3); }
    100% { background: transparent; }
}
</style>

<script>
(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const selectOptions = {
        spol: @json($spolovi->map(fn($s) => ['id' => $s->id_spol, 'naziv' => $s->naziv])),
        vrsta: @json($vrste->map(fn($v) => ['id' => $v->id_vrsta, 'naziv' => $v->naziv])),
        klasifikacija: @json($klasifikacije->map(fn($k) => ['id' => $k->id_klasifikacija, 'naziv' => $k->naziv])),
        stala: @json($stale->map(fn($s) => ['id' => $s->id_stala, 'naziv' => $s->naziv])),
        tor: @json($torovi->map(fn($t) => ['id' => $t->id_tor, 'naziv' => $t->naziv, 'stala' => $t->id_stala])),
        status: @json($statusi->map(fn($s) => ['id' => $s->id_status, 'naziv' => $s->naziv])),
    };

    function getUpdateUrl(cips) {
        return '{{ url("admin/ovca") }}/' + encodeURIComponent(cips) + '/inline-update';
    }

    async function saveField(cips, field, value, cell) {
        cell.classList.add('saving');
        try {
            const resp = await fetch(getUpdateUrl(cips), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ field, value }),
            });
            cell.classList.remove('saving');
            if (resp.ok) {
                cell.classList.add('saved');
                setTimeout(() => cell.classList.remove('saved'), 600);
            } else {
                cell.classList.add('error');
                setTimeout(() => cell.classList.remove('error'), 600);
            }
        } catch (e) {
            cell.classList.remove('saving');
            cell.classList.add('error');
            setTimeout(() => cell.classList.remove('error'), 600);
        }
    }

    // ── Row activation ────────────────────────────────────────────────────
    let activeRow = null;

    function activateRow(row) {
        if (activeRow && activeRow !== row) deactivateRow(activeRow);
        row.classList.add('row-active');
        activeRow = row;
    }

    function deactivateRow(row) {
        // Close any open inline editor first
        row.querySelectorAll('.inline-input, .inline-select').forEach(el => {
            el.dispatchEvent(new Event('blur'));
        });
        row.classList.remove('row-active');
        if (activeRow === row) activeRow = null;
    }

    // Click on row body activates it; clicks on links/buttons are left alone
    document.querySelectorAll('#ovce-table tbody tr').forEach(row => {
        row.addEventListener('click', function (e) {
            // Don't intercept link clicks or button clicks
            if (e.target.closest('a, button')) return;
            activateRow(row);
            e.stopPropagation();
        });
    });

    // Click outside table deactivates
    document.addEventListener('click', function (e) {
        if (activeRow && !activeRow.contains(e.target)) {
            deactivateRow(activeRow);
        }
    });

    // ── Cell editing ──────────────────────────────────────────────────────

    function openTextCell(cell) {
        if (cell.querySelector('.inline-input')) return;
        const row = cell.closest('tr');
        if (!row.classList.contains('row-active')) return;

        const display = cell.querySelector('.cell-display');
        const currentValue = cell.dataset.value || '';
        const cips = row.dataset.cips;
        const field = cell.dataset.field;

        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'inline-input';
        input.value = currentValue;
        display.style.display = 'none';
        cell.appendChild(input);
        input.focus();
        input.select();

        function commit() {
            const newVal = input.value.trim();
            input.remove();
            display.style.display = '';
            if (newVal !== currentValue) {
                cell.dataset.value = newVal;
                display.textContent = newVal || '—';
                saveField(cips, field, newVal, cell);
            }
        }

        input.addEventListener('blur', commit);
        input.addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); commit(); }
            if (e.key === 'Escape') { input.remove(); display.style.display = ''; }
        });
    }

    function openSelectCell(cell) {
        if (cell.querySelector('.inline-select')) return;
        const row = cell.closest('tr');
        if (!row.classList.contains('row-active')) return;

        const display = cell.querySelector('.cell-display');
        const currentValue = cell.dataset.value || '';
        const cips = row.dataset.cips;
        const field = cell.dataset.field;
        // For tor field, filter by current stala of this row
        let options = selectOptions[field] || [];
        if (field === 'tor') {
            const stalaCell = cell.closest('tr').querySelector('.editable-cell[data-field="stala"]');
            const stalaVal = stalaCell ? stalaCell.dataset.value : '';
            if (stalaVal) {
                options = options.filter(o => String(o.stala) === String(stalaVal));
            }
        }

        const select = document.createElement('select');
        select.className = 'inline-select';

        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = '—';
        if (!currentValue) emptyOpt.selected = true;
        select.appendChild(emptyOpt);

        options.forEach(opt => {
            const o = document.createElement('option');
            o.value = opt.id;
            o.textContent = opt.naziv;
            if (String(opt.id) === String(currentValue)) o.selected = true;
            select.appendChild(o);
        });

        display.style.display = 'none';
        cell.appendChild(select);
        select.focus();

        function commit() {
            const newVal = select.value;
            const newLabel = newVal ? select.options[select.selectedIndex].textContent : '—';
            select.remove();
            display.style.display = '';
            if (newVal !== currentValue) {
                cell.dataset.value = newVal;
                if (field === 'status' && newVal) {
                    display.innerHTML = '<span class="badge bg-secondary small">' + newLabel + '</span>';
                } else {
                    display.textContent = newLabel;
                }
                saveField(cips, field, newVal, cell);
                // When štala changes, reset tor cell and filter its options
                if (field === 'stala') {
                    const torCell = cell.closest('tr').querySelector('.editable-cell[data-field="tor"]');
                    if (torCell) {
                        torCell.dataset.value = '';
                        torCell.querySelector('.cell-display').textContent = '—';
                        saveField(cips, 'tor', '', torCell);
                    }
                }
            }
        }

        select.addEventListener('change', commit);
        select.addEventListener('blur', commit);
        select.addEventListener('keydown', e => {
            if (e.key === 'Escape') { select.remove(); display.style.display = ''; }
        });
    }

    document.querySelectorAll('.editable-cell.editable-text').forEach(cell => {
        cell.addEventListener('click', function (e) {
            e.stopPropagation();
            openTextCell(cell);
        });
    });

    document.querySelectorAll('.editable-cell.editable-select').forEach(cell => {
        cell.addEventListener('click', function (e) {
            e.stopPropagation();
            openSelectCell(cell);
        });
    });

    // ── Chekiraj toggle ───────────────────────────────────────────────────
    document.querySelectorAll('.chekiraj-toggle').forEach(btn => {
        btn.addEventListener('click', async function (e) {
            e.stopPropagation();
            const cips = btn.dataset.cips;
            const current = parseInt(btn.dataset.value);
            const newVal = current ? 0 : 1;

            btn.disabled = true;
            btn.dataset.value = newVal;

            if (newVal) {
                btn.classList.replace('btn-outline-secondary', 'btn-success');
                btn.querySelector('i').className = 'bi bi-house-check-fill';
                btn.title = 'U štali — kliknite da uklonite';
            } else {
                btn.classList.replace('btn-success', 'btn-outline-secondary');
                btn.querySelector('i').className = 'bi bi-house';
                btn.title = 'Nije u štali — kliknite da označite';
            }

            try {
                await fetch(getUpdateUrl(cips), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ field: 'chekiraj', value: newVal }),
                });
            } catch (e) {
                btn.dataset.value = current;
                if (current) {
                    btn.classList.replace('btn-outline-secondary', 'btn-success');
                    btn.querySelector('i').className = 'bi bi-house-check-fill';
                } else {
                    btn.classList.replace('btn-success', 'btn-outline-secondary');
                    btn.querySelector('i').className = 'bi bi-house';
                }
            } finally {
                btn.disabled = false;
            }
        });
    });
    // ── Bulk edit ─────────────────────────────────────────────────────────
    const bulkToolbar  = document.getElementById('bulk-toolbar');
    const bulkCount    = document.getElementById('bulk-count');
    const selectAllCb  = document.getElementById('select-all');

    function getChecked() {
        return [...document.querySelectorAll('.row-checkbox:checked')].map(cb => cb.value);
    }

    function updateBulkToolbar() {
        const checked = getChecked();
        bulkCount.textContent = checked.length;
        bulkToolbar.classList.toggle('d-none', checked.length === 0);
        // Sync select-all state
        const all = document.querySelectorAll('.row-checkbox');
        selectAllCb.checked = all.length > 0 && checked.length === all.length;
        selectAllCb.indeterminate = checked.length > 0 && checked.length < all.length;
    }

    selectAllCb.addEventListener('change', function () {
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = selectAllCb.checked);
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

    // Filter tor options in bulk toolbar when bulk-stala changes
    function rebuildBulkTor(stalaVal) {
        const torSel = document.getElementById('bulk-tor');
        torSel.innerHTML = '<option value="">Tor...</option>';
        const filtered = stalaVal
            ? selectOptions.tor.filter(t => String(t.stala) === String(stalaVal))
            : selectOptions.tor;
        filtered.forEach(t => {
            const o = document.createElement('option');
            o.value = t.id;
            o.textContent = t.naziv;
            torSel.appendChild(o);
        });
    }

    document.getElementById('bulk-stala').addEventListener('change', function () {
        rebuildBulkTor(this.value);
    });

    // Bulk apply — single button, applies all fields that have a value selected
    const bulkFields = [
        { field: 'klasifikacija', srcId: 'bulk-klasifikacija' },
        { field: 'stala',         srcId: 'bulk-stala' },
        { field: 'tor',           srcId: 'bulk-tor' },
        { field: 'status',        srcId: 'bulk-status' },
        { field: 'uginuce',       srcId: 'bulk-uginuce' },
        { field: 'chekiraj',      srcId: 'bulk-chekiraj' },
    ];

    async function applyBulkField(field, value, label, cips) {
        const resp = await fetch('{{ url("admin/ovce/bulk-update") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ cips, field, value }),
        });
        if (!resp.ok) throw new Error(field);

        cips.forEach(c => {
            const row = document.querySelector(`tr[data-cips="${c}"]`);
            if (!row) return;

            if (field === 'uginuce') {
                const td = row.querySelector('td:nth-child(11)');
                if (td) {
                    td.innerHTML = value === '1'
                        ? '<span class="badge badge-uginula"><i class="bi bi-x-circle me-1"></i>Uginula</span>'
                        : '<span class="badge badge-ziva"><i class="bi bi-check-circle me-1"></i>Živa</span>';
                }
                row.className = value === '1' ? 'table-secondary text-muted' : '';
            } else if (field === 'chekiraj') {
                const b = row.querySelector('.chekiraj-toggle');
                if (b) {
                    b.dataset.value = value;
                    if (value === '1') {
                        b.classList.replace('btn-outline-secondary', 'btn-success');
                        b.querySelector('i').className = 'bi bi-house-check-fill';
                        b.title = 'U štali — kliknite da uklonite';
                    } else {
                        b.classList.replace('btn-success', 'btn-outline-secondary');
                        b.querySelector('i').className = 'bi bi-house';
                        b.title = 'Nije u štali — kliknite da označite';
                    }
                }
            } else {
                const cell = row.querySelector(`.editable-cell[data-field="${field}"]`);
                if (cell) {
                    cell.dataset.value = value;
                    const display = cell.querySelector('.cell-display');
                    if (field === 'status') {
                        display.innerHTML = `<span class="badge bg-secondary small">${label}</span>`;
                    } else {
                        display.textContent = label;
                    }
                }
                if (field === 'stala') {
                    const torCell = row.querySelector('.editable-cell[data-field="tor"]');
                    if (torCell) {
                        torCell.dataset.value = '';
                        torCell.querySelector('.cell-display').textContent = '—';
                    }
                }
            }
        });
    }

    document.getElementById('bulk-apply-btn').addEventListener('click', async function () {
        const cips = getChecked();
        if (!cips.length) return;

        const toApply = bulkFields
            .map(f => ({ ...f, value: document.getElementById(f.srcId).value }))
            .filter(f => f.value !== '');

        if (!toApply.length) { alert('Odaberite barem jednu vrijednost za primjenu.'); return; }

        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        try {
            for (const f of toApply) {
                const sel = document.getElementById(f.srcId);
                const label = sel.options[sel.selectedIndex].textContent;
                await applyBulkField(f.field, f.value, label, cips);
            }
            bulkToolbar.style.background = 'rgba(25,135,84,0.12)';
            setTimeout(() => bulkToolbar.style.background = '', 600);
        } catch (e) {
            alert('Greška pri snimanju polja: ' + e.message);
        } finally {
            this.disabled = false;
            this.innerHTML = '<i class="bi bi-check2 me-1"></i>Primijeni';
        }
    });

    // ── Bulk parenje ──────────────────────────────────────────────────────
    document.getElementById('bulk-parenje-btn').addEventListener('click', async function () {
        const cips = getChecked();
        if (!cips.length) return;

        const datum = document.getElementById('bulk-datum-parenja').value;
        if (!datum) {
            alert('Unesite datum parenja.');
            document.getElementById('bulk-datum-parenja').focus();
            return;
        }

        if (!confirm(`Dodati parenje (${datum}) za ${cips.length} odabranih ovaca?`)) return;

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

            // Ako je status ažuriran, ažuriraj ćelije u tabeli
            if (data.status_id && data.status_naziv) {
                cips.forEach(c => {
                    const cell = document.querySelector(`tr[data-cips="${c}"] .editable-cell[data-field="status"]`);
                    if (cell) {
                        cell.dataset.value = data.status_id;
                        cell.querySelector('.cell-display').innerHTML =
                            `<span class="badge bg-secondary small">${data.status_naziv}</span>`;
                    }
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
        const cips = getChecked();
        if (!cips.length) return;

        const datum = document.getElementById('bulk-datum-potvrde').value;
        if (!datum) {
            alert('Unesite datum potvrde gravidnosti.');
            document.getElementById('bulk-datum-potvrde').focus();
            return;
        }

        if (!confirm(`Potvrditi naparenu (${datum}) za ${cips.length} odabranih ovaca?`)) return;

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

            // Ažuriraj status badge u tabeli
            if (data.status_id && data.status_naziv) {
                cips.forEach(c => {
                    const cell = document.querySelector(`tr[data-cips="${c}"] .editable-cell[data-field="status"]`);
                    if (cell) {
                        cell.dataset.value = data.status_id;
                        cell.querySelector('.cell-display').innerHTML =
                            `<span class="badge bg-secondary small">${data.status_naziv}</span>`;
                    }
                });
            }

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

    // ── Filter: Štala → Tor relacija ──────────────────────────────────────
    (function () {
        const filterStala = document.getElementById('filter-stala');
        const filterTor   = document.getElementById('filter-tor');
        const selectedTor = filterTor.value; // preserve GET param value on load

        function rebuildFilterTor(stalaVal) {
            const filtered = stalaVal
                ? selectOptions.tor.filter(t => String(t.stala) === String(stalaVal))
                : selectOptions.tor;

            filterTor.innerHTML = '<option value="">Svi torovi</option>';
            filtered.forEach(t => {
                const o = document.createElement('option');
                o.value = t.id;
                o.textContent = t.naziv;
                if (String(t.id) === String(selectedTor) && (!stalaVal || String(t.stala) === String(stalaVal))) {
                    o.selected = true;
                }
                filterTor.appendChild(o);
            });
        }

        filterStala.addEventListener('change', function () {
            rebuildFilterTor(this.value);
        });

        // Apply on page load
        rebuildFilterTor(filterStala.value);
    })();

})();
</script>
@endsection
