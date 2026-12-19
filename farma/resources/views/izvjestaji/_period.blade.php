{{-- Polja za period (od–do) sa brzim izborom; uključiti unutar <form method="GET"> --}}
<div class="col-6 col-md-3">
    <label class="form-label fw-semibold small mb-1">Od</label>
    <input type="date" name="od" class="form-control form-control-sm" value="{{ $od->format('Y-m-d') }}">
</div>
<div class="col-6 col-md-3">
    <label class="form-label fw-semibold small mb-1">Do</label>
    <input type="date" name="do" class="form-control form-control-sm" value="{{ $do->format('Y-m-d') }}">
</div>
<div class="col-12 col-md-auto d-flex gap-1 flex-wrap align-items-end">
    @php
        $brzi = [
            'Ova godina'     => [today()->startOfYear(), today()],
            'Prošla godina'  => [today()->subYear()->startOfYear(), today()->subYear()->endOfYear()],
            'Zadnjih 90 dana'=> [today()->subDays(90), today()],
            'Zadnjih 30 dana'=> [today()->subDays(30), today()],
        ];
    @endphp
    @foreach($brzi as $natpis => [$bOd, $bDo])
        <a class="btn btn-sm btn-outline-secondary"
           href="{{ request()->fullUrlWithQuery(['od' => $bOd->format('Y-m-d'), 'do' => $bDo->format('Y-m-d')]) }}">{{ $natpis }}</a>
    @endforeach
</div>
