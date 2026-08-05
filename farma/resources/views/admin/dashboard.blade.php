@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="container mt-4 mb-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="bi bi-bar-chart-line me-2 text-success"></i>Admin Dashboard</h2>
        <a href="{{ route('admin.ovce') }}" class="btn btn-success">
            <i class="bi bi-list-ul me-1"></i>Sve ovce
        </a>
    </div>


    {{-- Ukupni stats --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-farma stat-card h-100">
                <div class="card-body text-center py-4">
                    <div class="display-5 fw-bold text-success">{{ $ukupno }}</div>
                    <div class="text-muted mt-1"><i class="bi bi-collection me-1"></i>Ukupno ovaca</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-farma h-100" style="border-left: 4px solid #198754;">
                <div class="card-body text-center py-4">
                    <div class="display-5 fw-bold text-success">{{ $zive }}</div>
                    <div class="text-muted mt-1"><i class="bi bi-check-circle me-1"></i>Žive ovce</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-farma h-100" style="border-left: 4px solid #dc3545;">
                <div class="card-body text-center py-4">
                    <div class="display-5 fw-bold text-danger">{{ $uginule }}</div>
                    <div class="text-muted mt-1"><i class="bi bi-x-circle me-1"></i>Uginule ovce</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Kombinirani pregled: Štala → Spol → Status --}}
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card card-farma">
                <div class="card-header">
                    <i class="bi bi-diagram-3 me-2"></i>Kombinirani pregled: Štala → Spol → Status
                </div>
                <div class="card-body">
                    @forelse($poStaliSpolStatusu as $stalaNaziv => $spolovi)
                    @php 
                        $stalaTotal = $spolovi->flatten()->sum('broj'); 
                        $stalaId = $spolovi->flatten()->first()->id_stala ?? null;
                    @endphp
                    <h6 class="fw-bold mt-2 mb-2 d-flex align-items-center gap-2">
                        <span>
                            <i class="bi bi-house me-1 text-warning"></i>
                            @if($stalaId)
                                <a href="{{ route('admin.ovce', ['stala' => $stalaId]) }}" class="text-decoration-none text-dark">{{ $stalaNaziv }}</a>
                            @else
                                {{ $stalaNaziv }}
                            @endif
                        </span>
                        <span class="badge bg-warning text-dark">{{ $stalaTotal }}</span>
                    </h6>
                    <div class="row g-3 mb-3">
                        @foreach($spolovi as $spolNaziv => $statusi)
                        @php 
                            $spolTotal = $statusi->sum('broj'); 
                            $spolId = $statusi->first()->id_spol ?? null;
                        @endphp
                        <div class="col-md-auto">
                            <div class="card border">
                                <div class="card-header py-1 px-3 bg-light small fw-semibold d-flex justify-content-between align-items-center gap-3">
                                    <span>
                                        <i class="bi bi-gender-ambiguous me-1"></i>
                                        @if($spolId && $stalaId)
                                            <a href="{{ route('admin.ovce', ['stala' => $stalaId, 'spol' => $spolId]) }}" class="text-decoration-none text-dark">{{ $spolNaziv }}</a>
                                        @else
                                            {{ $spolNaziv }}
                                        @endif
                                    </span>
                                    <span class="badge bg-secondary">{{ $spolTotal }}</span>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-sm mb-0">
                                        <tbody>
                                            @foreach($statusi as $row)
                                            <tr>
                                                <td class="px-3">
                                                    @if($stalaId && $spolId && $row->id_status)
                                                        <a href="{{ route('admin.ovce', ['stala' => $stalaId, 'spol' => $spolId, 'status' => $row->id_status]) }}" class="text-decoration-none text-dark">{{ $row->status_naziv }}</a>
                                                    @else
                                                        {{ $row->status_naziv }}
                                                    @endif
                                                </td>
                                                <td class="text-end px-3"><span class="badge bg-dark">{{ $row->broj }}</span></td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @if(!$loop->last)<hr class="my-2">@endif
                    @empty
                    <p class="text-muted text-center py-3">Nema podataka</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Kombinirani pregled: Štala → Tor → Spol → Status --}}
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card card-farma">
                <div class="card-header">
                    <i class="bi bi-diagram-3-fill me-2"></i>Kombinirani pregled: Štala → Tor → Spol → Status
                </div>
                <div class="card-body">
                    @forelse($poStaliToruSpolStatusu as $stalaNaziv => $torovi)
                    @php 
                        $stalaTotal = $torovi->flatten(2)->sum('broj'); 
                        $stalaId = $torovi->flatten(2)->first()->id_stala ?? null;
                    @endphp
                    <h6 class="fw-bold mt-2 mb-2 d-flex align-items-center gap-2">
                        <span>
                            <i class="bi bi-house-fill me-1 text-warning"></i>
                            @if($stalaId)
                                <a href="{{ route('admin.ovce', ['stala' => $stalaId]) }}" class="text-decoration-none text-dark">{{ $stalaNaziv }}</a>
                            @else
                                {{ $stalaNaziv }}
                            @endif
                        </span>
                        <span class="badge bg-warning text-dark">{{ $stalaTotal }}</span>
                    </h6>
                    @foreach($torovi as $torNaziv => $spolovi)
                    @php 
                        $torTotal = $spolovi->flatten()->sum('broj'); 
                        $torId = $spolovi->flatten()->first()->id_tor ?? null;
                    @endphp
                    <div class="ms-3 mb-3">
                        <h6 class="fw-semibold small text-muted mb-2 d-flex align-items-center gap-2">
                            <span>
                                <i class="bi bi-box me-1"></i>
                                @if($stalaId && $torId)
                                    <a href="{{ route('admin.ovce', ['stala' => $stalaId, 'tor' => $torId]) }}" class="text-decoration-none text-muted">{{ $torNaziv }}</a>
                                @else
                                    {{ $torNaziv }}
                                @endif
                            </span>
                            <span class="badge bg-secondary">{{ $torTotal }}</span>
                        </h6>
                        <div class="row g-3 ms-2">
                            @foreach($spolovi as $spolNaziv => $statusi)
                            @php 
                                $spolTotal = $statusi->sum('broj'); 
                                $spolId = $statusi->first()->id_spol ?? null;
                            @endphp
                            <div class="col-md-auto">
                                <div class="card border">
                                    <div class="card-header py-1 px-3 bg-light small fw-semibold d-flex justify-content-between align-items-center gap-3">
                                        <span>
                                            <i class="bi bi-gender-ambiguous me-1"></i>
                                            @if($stalaId && $torId && $spolId)
                                                <a href="{{ route('admin.ovce', ['stala' => $stalaId, 'tor' => $torId, 'spol' => $spolId]) }}" class="text-decoration-none text-dark">{{ $spolNaziv }}</a>
                                            @else
                                                {{ $spolNaziv }}
                                            @endif
                                        </span>
                                        <span class="badge bg-secondary">{{ $spolTotal }}</span>
                                    </div>
                                    <div class="card-body p-0">
                                        <table class="table table-sm mb-0">
                                            <tbody>
                                                @foreach($statusi as $row)
                                                <tr>
                                                    <td class="px-3">
                                                        @if($stalaId && $torId && $spolId && $row->id_status)
                                                            <a href="{{ route('admin.ovce', ['stala' => $stalaId, 'tor' => $torId, 'spol' => $spolId, 'status' => $row->id_status]) }}" class="text-decoration-none text-dark">{{ $row->status_naziv }}</a>
                                                        @else
                                                            {{ $row->status_naziv }}
                                                        @endif
                                                    </td>
                                                    <td class="text-end px-3"><span class="badge bg-dark">{{ $row->broj }}</span></td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                    @if(!$loop->last)<hr class="my-3">@endif
                    @empty
                    <p class="text-muted text-center py-3">Nema podataka</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>


    <div class="row g-4">

        {{-- Po spolu --}}
        <div class="col-md-6">
            <div class="card card-farma h-100">
                <div class="card-header">
                    <i class="bi bi-gender-ambiguous me-2"></i>Po spolu
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Spol</th><th class="text-end">Broj (živih)</th></tr>
                        </thead>
                        <tbody>
                            @forelse($poSpolu as $s)
                            <tr>
                                <td>{{ $s->naziv }}</td>
                                <td class="text-end"><span class="badge bg-success">{{ $s->broj }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">Nema podataka</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Po vrsti --}}
        <div class="col-md-6">
            <div class="card card-farma h-100">
                <div class="card-header">
                    <i class="bi bi-tags me-2"></i>Po vrsti
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Vrsta</th><th class="text-end">Broj (živih)</th></tr>
                        </thead>
                        <tbody>
                            @forelse($poVrsti as $v)
                            <tr>
                                <td>{{ $v->naziv ?? 'Nepoznato' }}</td>
                                <td class="text-end"><span class="badge bg-primary">{{ $v->broj }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">Nema podataka</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Po štali --}}
        <div class="col-md-6">
            <div class="card card-farma h-100">
                <div class="card-header">
                    <i class="bi bi-house me-2"></i>Po štali
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Štala</th><th class="text-end">Broj (živih)</th></tr>
                        </thead>
                        <tbody>
                            @forelse($poStali as $st)
                            <tr>
                                <td>{{ $st->naziv }}</td>
                                <td class="text-end"><span class="badge bg-warning text-dark">{{ $st->broj }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">Nema podataka</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
<!-- 
        {{-- Po toru --}}
        <div class="col-md-6">
            <div class="card card-farma h-100">
                <div class="card-header">
                    <i class="bi bi-grid me-2"></i>Po toru
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Tor</th><th>Štala</th><th class="text-end">Broj (živih)</th></tr>
                        </thead>
                        <tbody>
                            @forelse($poToru as $t)
                            <tr>
                                <td>{{ $t->naziv }}</td>
                                <td class="text-muted small">{{ $t->stala->naziv ?? '—' }}</td>
                                <td class="text-end"><span class="badge bg-info text-dark">{{ $t->broj }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Nema podataka</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
 -->
        {{-- Po klasifikaciji --}}
        <div class="col-md-6">
            <div class="card card-farma h-100">
                <div class="card-header">
                    <i class="bi bi-bookmark me-2"></i>Po klasifikaciji
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Klasifikacija</th><th class="text-end">Broj (živih)</th></tr>
                        </thead>
                        <tbody>
                            @forelse($poKlasifikaciji as $k)
                            <tr>
                                <td>{{ $k->naziv ?? 'Nepoznato' }}</td>
                                <td class="text-end"><span class="badge bg-secondary">{{ $k->broj }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">Nema podataka</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Po statusu --}}
        <div class="col-md-6">
            <div class="card card-farma h-100">
                <div class="card-header">
                    <i class="bi bi-activity me-2"></i>Po statusu
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Status</th><th class="text-end">Ukupno</th></tr>
                        </thead>
                        <tbody>
                            @forelse($poStatusu as $st)
                            <tr>
                                <td>{{ $st->naziv ?? 'Nepoznato' }}</td>
                                <td class="text-end"><span class="badge bg-dark">{{ $st->broj }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">Nema podataka</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
