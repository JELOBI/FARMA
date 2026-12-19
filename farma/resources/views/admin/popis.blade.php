@extends('layouts.app')
@section('title', 'Popis ovaca — inventura')
@section('content')
<div class="container-fluid mt-4 mb-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="bi bi-clipboard-check me-2 text-success"></i>Popis ovaca</h2>
        <form method="POST" action="{{ route('admin.popis.reset') }}"
              onsubmit="return confirm('Resetovati sve statuse na \'nije provjerena\'?')">
            @csrf
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Resetuj sve
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Sumarni kartici --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #6c757d !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-secondary">{{ $brojNije }}</div>
                    <div class="text-muted small"><i class="bi bi-question-circle me-1"></i>Nije provjerena</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #198754 !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-success">{{ $brojUStali }}</div>
                    <div class="text-muted small"><i class="bi bi-check-circle me-1"></i>U štali — prebrojana</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #dc3545 !important;">
                <div class="card-body text-center py-3">
                    <div class="fs-2 fw-bold text-danger">{{ $brojNemaUStali }}</div>
                    <div class="text-muted small"><i class="bi bi-x-circle me-1"></i>Nije u štali</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter --}}
    <div class="card card-farma mb-3">
        <div class="card-header"><i class="bi bi-funnel me-2"></i>Filter</div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.popis') }}" id="filterForm">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Štala</label>
                        <select name="stala" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Sve štale</option>
                            @foreach($stale as $s)
                                <option value="{{ $s->id_stala }}"
                                    {{ request('stala') == $s->id_stala ? 'selected' : '' }}>
                                    {{ $s->naziv }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Tor</label>
                        <select name="tor" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Svi torovi</option>
                            @foreach($torovi as $t)
                                <option value="{{ $t->id_tor }}"
                                    {{ request('tor') == $t->id_tor ? 'selected' : '' }}>
                                    {{ $t->naziv }} ({{ $t->stala->naziv ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="chekiraj" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Svi statusi</option>
                            <option value="0" {{ request('chekiraj') === '0' ? 'selected' : '' }}>Nije provjerena</option>
                            <option value="1" {{ request('chekiraj') === '1' ? 'selected' : '' }}>U štali</option>
                            <option value="2" {{ request('chekiraj') === '2' ? 'selected' : '' }}>Nije u štali</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <a href="{{ route('admin.popis') }}" class="btn btn-sm btn-outline-secondary w-100">
                            <i class="bi bi-x me-1"></i>Poništi filter
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabela ovaca --}}
    <div class="card card-farma">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-table me-2"></i>Ovce</span>
            <span class="badge bg-light text-dark">{{ $ovce->count() }} ovaca</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>CIPS</th>
                            <th>Spol</th>
                            <th>Štala / Tor</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" style="min-width:200px;">Označi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyOvce">
                        @foreach($ovce as $o)
                        <tr id="row-{{ $o->cips }}" class="
                            @if($o->chekiraj == 1) table-success
                            @elseif($o->chekiraj == 2) table-danger
                            @endif">
                            <td>
                                <a href="{{ route('ovca.detalji', $o->cips) }}"
                                   class="fw-bold text-success text-decoration-none">
                                    {{ $o->cips }}
                                </a>
                            </td>
                            <td class="text-muted small">{{ $o->spolRel->naziv ?? '—' }}</td>
                            <td class="text-muted small">
                                {{ $o->stalaRel->naziv ?? '—' }}
                                @if($o->torRel) / {{ $o->torRel->naziv }} @endif
                            </td>
                            <td class="text-center">
                                <span class="badge chekiraj-badge-{{ $o->cips }}
                                    @if($o->chekiraj == 1) bg-success
                                    @elseif($o->chekiraj == 2) bg-danger
                                    @else bg-secondary
                                    @endif">
                                    @if($o->chekiraj == 1) U štali
                                    @elseif($o->chekiraj == 2) Nije u štali
                                    @else Nije provjerena
                                    @endif
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button"
                                            class="btn btn-outline-success btn-chekiraj {{ $o->chekiraj == 1 ? 'active' : '' }}"
                                            data-cips="{{ $o->cips }}" data-status="1"
                                            title="U štali">
                                        <i class="bi bi-check-lg"></i> U štali
                                    </button>
                                    <button type="button"
                                            class="btn btn-outline-danger btn-chekiraj {{ $o->chekiraj == 2 ? 'active' : '' }}"
                                            data-cips="{{ $o->cips }}" data-status="2"
                                            title="Nije u štali">
                                        <i class="bi bi-x-lg"></i> Nema je
                                    </button>
                                    <button type="button"
                                            class="btn btn-outline-secondary btn-chekiraj {{ $o->chekiraj == 0 ? 'active' : '' }}"
                                            data-cips="{{ $o->cips }}" data-status="0"
                                            title="Poništi">
                                        <i class="bi bi-dash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
document.querySelectorAll('.btn-chekiraj').forEach(btn => {
    btn.addEventListener('click', function () {
        const cips   = this.dataset.cips;
        const status = this.dataset.status

        fetch(@json(url('/ovca')) + '/' + encodeURIComponent(cips) + '/chekiraj', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ status }),
        })
        .then(r => r.json())
        .then(data => {
            if (!data.ok) return;

            const row   = document.getElementById('row-' + cips);
            const badge = document.querySelector('.chekiraj-badge-' + cips);

            // Badge tekst + klasa
            badge.className = 'badge chekiraj-badge-' + cips + ' ';
            if (data.chekiraj == 1) {
                badge.className += 'bg-success';
                badge.textContent = 'U štali';
                row.className = 'table-success';
            } else if (data.chekiraj == 2) {
                badge.className += 'bg-danger';
                badge.textContent = 'Nije u štali';
                row.className = 'table-danger';
            } else {
                badge.className += 'bg-secondary';
                badge.textContent = 'Nije provjerena';
                row.className = '';
            }

            // Active dugme
            row.querySelectorAll('.btn-chekiraj').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
        })
        .catch(() => alert('Greška pri ažuriranju statusa.'));
    });
});
</script>
@endpush

@endsection
