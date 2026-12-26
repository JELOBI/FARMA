@extends('layouts.app')

@section('title', 'Janjad')

@push('styles')
<style>
    .tabela-pregled th { font-size: .82rem; color: #5b6660; font-weight: 600; white-space: nowrap; }
    .privremeni { background: #fff7dc; color: #5a4300; border-radius: 6px; padding: 1px 6px; font-size: .85rem; font-weight: 600; white-space: nowrap; }
</style>
@endpush

@section('content')
<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <a href="{{ route('pregled.index', request()->only(['period', 'od', 'do', 'stala'])) }}" class="small text-decoration-none no-print"><i class="bi bi-arrow-left me-1"></i>Pregled</a>
            <h1 class="h2 fw-bold mb-0">Janjad</h1>
            <div class="text-muted">
                {{ $p->natpis }}{{ $stala ? ' · ' . ($stale->firstWhere('id_stala', $stala)->naziv ?? '') : '' }}
                · {{ $janjad->count() }} živo rođeno · {{ $mrtvo }} mrtvo rođeno
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @include('pregled._filter')
            <a href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}" class="btn btn-outline-success no-print"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
        </div>
    </div>

    @if($spol)
        <div class="mb-3 no-print">
            <a href="{{ request()->fullUrlWithQuery(['spol' => null]) }}" class="btn btn-sm btn-dark">{{ $spol === 'M' ? 'Samo muška' : 'Samo ženska' }} <i class="bi bi-x-lg ms-1" aria-hidden="true"></i><span class="visually-hidden">Ukloni filter</span></a>
        </div>
    @endif

    <div class="card card-farma">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle tabela-pregled">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Rođeno</th>
                            <th scope="col">Broj</th>
                            <th scope="col">Markica</th>
                            <th scope="col">Spol</th>
                            <th scope="col">Majka</th>
                            <th scope="col">Otac</th>
                            <th scope="col">Štala / tor</th>
                            <th scope="col">Unio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($janjad as $o)
                            @include('pregled._red-janje', ['o' => $o])
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Nema janjadi rođene u ovom periodu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
